<?php

namespace Mornrain\ErpPremium\Services\Survey;

use Mornrain\ErpPremium\Models\Survey;
use Mornrain\ErpPremium\Models\SurveyAnswer;
use Mornrain\ErpPremium\Models\SurveyOption;
use Mornrain\ErpPremium\Models\SurveyQuestion;
use Mornrain\ErpPremium\Models\SurveySubmission;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 问卷服务
 *
 *  - 创建 / 更新问卷（题目与选项一并维护）
 *  - 发布 / 关闭 / 删除（生命周期管理）
 *  - 提交答卷（开放期校验 + 每人限答一次）
 *  - 结果统计（选项计数 / 平均分 / 文本回答）
 */
class SurveyService
{
    public function __construct(private AuditService $audit) {}

    public function createSurvey(User $user, array $data): Survey
    {
        return DB::transaction(function () use ($user, $data) {
            $survey = Survey::create([
                'title' => $data['title'],
                'description' => $data['description'] ?? '',
                'status' => Survey::STATUS_DRAFT,
                'created_by' => $user->id,
            ]);

            $this->syncQuestions($survey, $data['questions'] ?? []);

            $this->audit->log('survey.created', "创建问卷「{$survey->title}」", $survey, $user->id);

            return $survey;
        });
    }

    public function updateSurvey(User $user, Survey $survey, array $data): Survey
    {
        return DB::transaction(function () use ($user, $survey, $data) {
            $survey->update([
                'title' => $data['title'],
                'description' => $data['description'] ?? '',
            ]);

            // 仅草稿状态允许调整题目结构；已有答卷的问卷不允许改动题目
            if ($survey->status === Survey::STATUS_DRAFT && ! $survey->submissions()->exists()) {
                $this->syncQuestions($survey, $data['questions'] ?? []);
            }

            $this->audit->log('survey.updated', "编辑问卷「{$survey->title}」", $survey, $user->id);

            return $survey;
        });
    }

    public function publish(User $user, Survey $survey): Survey
    {
        if ($survey->isPublished()) {
            throw new RuntimeException('问卷已发布，请勿重复操作');
        }

        return DB::transaction(function () use ($user, $survey) {
            $survey->update([
                'status' => Survey::STATUS_PUBLISHED,
                'starts_at' => $survey->starts_at ?? now(),
            ]);
            $this->audit->log('survey.published', "发布问卷「{$survey->title}」", $survey, $user->id);

            return $survey;
        });
    }

    public function close(User $user, Survey $survey): Survey
    {
        if (! $survey->isPublished()) {
            throw new RuntimeException('仅进行中的问卷可结束');
        }

        return DB::transaction(function () use ($user, $survey) {
            $survey->update(['status' => Survey::STATUS_CLOSED]);
            $this->audit->log('survey.closed', "结束问卷「{$survey->title}」", $survey, $user->id);

            return $survey;
        });
    }

    public function deleteSurvey(User $user, Survey $survey): void
    {
        if ($survey->isPublished()) {
            throw new RuntimeException('进行中的问卷不可删除，请先结束');
        }

        DB::transaction(function () use ($user, $survey) {
            $title = $survey->title;
            $survey->delete();
            $this->audit->log('survey.deleted', "删除问卷「{$title}」", null, $user->id);
        });
    }

    public function submit(User $user, Survey $survey, array $answers): SurveySubmission
    {
        if (! $survey->isOpen()) {
            throw new RuntimeException('问卷未开放或已结束，无法提交');
        }

        if ($survey->hasSubmissionBy($user->id)) {
            throw new RuntimeException('您已参与过该问卷，每人限答一次');
        }

        return DB::transaction(function () use ($user, $survey, $answers) {
            $submission = SurveySubmission::create([
                'survey_id' => $survey->id,
                'user_id' => $user->id,
                'submitted_at' => now(),
            ]);

            foreach ($survey->questions as $question) {
                $value = $answers[$question->id] ?? null;
                if ($question->required && $value === null) {
                    throw new RuntimeException("题目「{$question->title}」为必答题");
                }
                if (is_array($value)) {
                    $value = implode('|', $value);
                }
                SurveyAnswer::create([
                    'submission_id' => $submission->id,
                    'question_id' => $question->id,
                    'value' => $value !== null ? (string) $value : null,
                ]);
            }

            $this->audit->log('survey.submitted', "参与问卷「{$survey->title}」", $survey, $user->id);

            return $submission;
        });
    }

    /**
     * 问卷统计：总提交数 + 每题分布
     */
    public function results(Survey $survey): array
    {
        $submissions = $survey->submissions()->count();

        $questions = [];
        foreach ($survey->questions as $question) {
            $rows = $survey->submissions()
                ->join('survey_answers', 'survey_answers.submission_id', '=', 'survey_submissions.id')
                ->where('survey_answers.question_id', $question->id)
                ->whereNotNull('survey_answers.value')
                ->pluck('survey_answers.value');

            if ($question->type === SurveyQuestion::TYPE_SCORE) {
                $scores = $rows->map(fn ($v) => (int) $v)->filter(fn ($v) => $v >= 1 && $v <= 5);
                $questions[] = [
                    'question' => $question,
                    'type' => 'score',
                    'count' => $scores->count(),
                    'average' => $scores->count() > 0 ? round($scores->avg(), 2) : null,
                    'scores' => $scores,
                ];
                continue;
            }

            if ($question->type === SurveyQuestion::TYPE_TEXT) {
                $questions[] = [
                    'question' => $question,
                    'type' => 'text',
                    'count' => $rows->count(),
                    'answers' => $rows->take(50),
                ];
                continue;
            }

            // single / multi：按选项统计
            $tallies = [];
            foreach ($rows as $value) {
                foreach (explode('|', $value) as $optId) {
                    $tallies[$optId] = ($tallies[$optId] ?? 0) + 1;
                }
            }
            $options = [];
            foreach ($question->options as $option) {
                $options[] = [
                    'option' => $option,
                    'count' => $tallies[$option->id] ?? 0,
                    'percent' => $rows->count() > 0 ? round(($tallies[$option->id] ?? 0) * 100 / $rows->count(), 1) : 0,
                ];
            }
            $questions[] = [
                'question' => $question,
                'type' => 'choice',
                'count' => $rows->count(),
                'options' => $options,
            ];
        }

        return ['total' => $submissions, 'questions' => $questions];
    }

    private function syncQuestions(Survey $survey, array $questions): void
    {
        // 重建题目（级联删除旧选项；若存在答案会一并清理，因此仅草稿允许）
        $survey->questions()->delete();

        foreach (array_values($questions) as $sort => $q) {
            $type = $q['type'] ?? SurveyQuestion::TYPE_TEXT;
            if (! array_key_exists($type, SurveyQuestion::types())) {
                $type = SurveyQuestion::TYPE_TEXT;
            }

            $question = SurveyQuestion::create([
                'survey_id' => $survey->id,
                'type' => $type,
                'title' => $q['title'] ?? '未命名题目',
                'required' => isset($q['required']) && $q['required'] === '1',
                'sort' => $sort,
            ]);

            if ($question->hasOptions()) {
                $labels = array_values(array_filter((array) ($q['options'] ?? []), fn ($v) => trim((string) $v) !== ''));
                foreach ($labels as $optSort => $label) {
                    SurveyOption::create([
                        'question_id' => $question->id,
                        'label' => trim((string) $label),
                        'sort' => $optSort,
                    ]);
                }
            }
        }
    }
}
