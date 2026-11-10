<?php

namespace Mornrain\ErpPremium\Http\Controllers;

use Mornrain\ErpPremium\Models\Survey;
use Mornrain\ErpPremium\Models\SurveyQuestion;
use Mornrain\ErpPremium\Services\Survey\SurveyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * 问卷（survey.view）
 *
 * 问卷创建 / 编辑 / 发布 / 结束 / 删除，填写页与结果统计。
 */
class SurveyController extends Controller
{
    public function __construct(private SurveyService $service) {}

    // ---------------- 列表 ----------------
    public function index()
    {
        $surveys = Survey::with('creator')
            ->withCount('submissions')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $total = Survey::count();
        $published = Survey::where('status', Survey::STATUS_PUBLISHED)->count();
        $totalSubmissions = Survey::withCount('submissions')->get()->sum('submissions_count');

        return view('survey.index', compact('surveys', 'total', 'published', 'totalSubmissions'));
    }

    // ---------------- 创建 / 编辑 ----------------
    public function create()
    {
        $questionTypes = SurveyQuestion::types();

        return view('survey.create', compact('questionTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $survey = $this->service->createSurvey($request->user(), $data);

        return redirect()->route('survey.show', $survey)->with('success', '问卷已创建，可继续编辑或发布');
    }

    public function edit(Survey $survey)
    {
        $questionTypes = SurveyQuestion::types();
        $editable = $survey->status === Survey::STATUS_DRAFT && ! $survey->submissions()->exists();

        return view('survey.create', compact('survey', 'questionTypes', 'editable'));
    }

    public function update(Request $request, Survey $survey): RedirectResponse
    {
        $data = $this->validated($request);

        $this->service->updateSurvey($request->user(), $survey, $data);

        return redirect()->route('survey.show', $survey)->with('success', '问卷已更新');
    }

    // ---------------- 详情 / 结果 ----------------
    public function show(Survey $survey)
    {
        $survey->load(['questions.options', 'creator']);

        return view('survey.show', compact('survey'));
    }

    public function results(Survey $survey)
    {
        $survey->load('questions.options');
        $stats = $this->service->results($survey);

        return view('survey.results', compact('survey', 'stats'));
    }

    // ---------------- 生命周期 ----------------
    public function publish(Request $request, Survey $survey): RedirectResponse
    {
        try {
            $this->service->publish($request->user(), $survey);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', '问卷已发布');
    }

    public function close(Request $request, Survey $survey): RedirectResponse
    {
        try {
            $this->service->close($request->user(), $survey);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', '问卷已结束');
    }

    public function destroy(Request $request, Survey $survey): RedirectResponse
    {
        try {
            $this->service->deleteSurvey($request->user(), $survey);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('survey.index')->with('success', '问卷已删除');
    }

    // ---------------- 填写 ----------------
    public function respond(Survey $survey)
    {
        if (! $survey->isOpen()) {
            abort(403, '问卷未开放或已结束');
        }

        if ($survey->hasSubmissionBy(request()->user()?->id)) {
            abort(403, '您已参与过该问卷');
        }

        $survey->load('questions.options');

        return view('survey.respond', compact('survey'));
    }

    public function submit(Request $request, Survey $survey): RedirectResponse
    {
        $answers = $request->input('answers', []);

        try {
            $this->service->submit($request->user(), $survey, $answers);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('survey.index')->with('success', '问卷提交成功，感谢参与');
    }

    // ---------------- 校验 ----------------
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.type' => ['required', 'string', 'in:single,multi,text,score'],
            'questions.*.title' => ['required', 'string', 'max:255'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
