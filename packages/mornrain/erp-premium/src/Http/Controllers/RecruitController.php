<?php

namespace Mornrain\ErpPremium\Http\Controllers;

use Mornrain\ErpPremium\Models\RecruitCandidate;
use Mornrain\ErpPremium\Models\RecruitInterview;
use Mornrain\ErpPremium\Models\RecruitJob;
use App\Services\Audit\AuditService;
use Mornrain\ErpPremium\Services\Recruit\RecruitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * 招聘（hr.recruit.view）
 *
 * 职位发布 / 候选人管理 / 面试安排 / 入职联动（员工档案）。
 * 候选人状态机由 RecruitService 统一推进，面试结果 pass/fail 自动流转。
 */
class RecruitController extends Controller
{
    public function __construct(private RecruitService $service) {}

    // ---------------- 看板 ----------------
    public function index(Request $request)
    {
        $openJobs = RecruitJob::where('status', RecruitJob::STATUS_OPEN)->count();
        $candidates = RecruitCandidate::count();
        $interviewing = RecruitCandidate::where('status', RecruitCandidate::STATUS_INTERVIEWING)->count();
        $hired = RecruitCandidate::where('status', RecruitCandidate::STATUS_HIRED)->count();
        $offered = RecruitCandidate::where('status', RecruitCandidate::STATUS_OFFERED)->count();
        $upcoming = RecruitInterview::where('result', RecruitInterview::RESULT_PENDING)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '>=', now())
            ->with('candidate.job')
            ->orderBy('scheduled_at')
            ->limit(8)
            ->get();

        $recent = RecruitCandidate::with('job')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('recruit.index', compact(
            'openJobs', 'candidates', 'interviewing', 'hired', 'offered', 'upcoming', 'recent'
        ));
    }

    // ---------------- 职位 ----------------
    public function jobs(Request $request)
    {
        $status = (string) $request->query('status', 'all');

        $list = RecruitJob::withCount('candidates')
            ->when($status !== 'all', fn ($b) => $b->where('status', $status))
            ->orderByDesc('status')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('recruit.jobs', compact('list', 'status'));
    }

    public function jobCreate()
    {
        return view('recruit.job-form', ['job' => new RecruitJob(), 'editing' => false]);
    }

    public function jobStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'job_title' => ['required', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:60'],
            'position' => ['nullable', 'string', 'max:60'],
            'headcount' => ['nullable', 'integer', 'min:1', 'max:999'],
            'salary_range' => ['nullable', 'string', 'max:60'],
            'location' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:4000'],
            'status' => ['nullable', 'in:open,closed'],
        ]);

        $job = $this->service->createJob($request->user(), $data);

        app(AuditService::class)->log('recruit.job_created', "发布招聘职位 {$job->job_title}", $job);

        return redirect()->route('recruit.jobs')->with('ok', "职位「{$job->job_title}」已发布");
    }

    public function jobEdit(RecruitJob $job)
    {
        return view('recruit.job-form', ['job' => $job, 'editing' => true]);
    }

    public function jobUpdate(Request $request, RecruitJob $job): RedirectResponse
    {
        $data = $request->validate([
            'job_title' => ['required', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:60'],
            'position' => ['nullable', 'string', 'max:60'],
            'headcount' => ['nullable', 'integer', 'min:1', 'max:999'],
            'salary_range' => ['nullable', 'string', 'max:60'],
            'location' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:4000'],
            'status' => ['nullable', 'in:open,closed'],
        ]);

        $this->service->updateJob($job, $data);

        app(AuditService::class)->log('recruit.job_updated', "修改招聘职位 {$job->job_title}", $job);

        return redirect()->route('recruit.jobs')->with('ok', "职位「{$job->job_title}」已保存");
    }

    public function jobToggle(RecruitJob $job): RedirectResponse
    {
        $this->service->toggleJob($job);

        app(AuditService::class)->log('recruit.job_toggled', $job->isOpen() ? "开启职位 {$job->job_title}" : "关闭职位 {$job->job_title}", $job);

        return back()->with('ok', "职位「{$job->job_title}」已" . ($job->isOpen() ? '开启' : '关闭'));
    }

    public function jobDestroy(RecruitJob $job): RedirectResponse
    {
        $name = $job->job_title;
        try {
            $this->service->deleteJob($job);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('recruit.job_deleted', "删除招聘职位 {$name}");

        return redirect()->route('recruit.jobs')->with('ok', "职位「{$name}」已删除");
    }

    // ---------------- 候选人 ----------------
    public function candidates(Request $request)
    {
        $status = (string) $request->query('status', 'all');
        $jobId = (int) $request->query('job', 0);

        $list = RecruitCandidate::with('job')
            ->when($status !== 'all', fn ($b) => $b->where('status', $status))
            ->when($jobId > 0, fn ($b) => $b->where('job_id', $jobId))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $jobs = RecruitJob::where('status', RecruitJob::STATUS_OPEN)
            ->orderBy('job_title')
            ->get(['id', 'job_title']);

        return view('recruit.candidates', compact('list', 'status', 'jobId', 'jobs'));
    }

    public function candidateCreate()
    {
        $jobs = RecruitJob::where('status', RecruitJob::STATUS_OPEN)->orderBy('job_title')->get(['id', 'job_title']);

        return view('recruit.candidate-form', ['candidate' => new RecruitCandidate(), 'jobs' => $jobs, 'editing' => false]);
    }

    public function candidateStore(Request $request): RedirectResponse
    {
        $data = $request->validate($this->candidateRules());

        try {
            $candidate = $this->service->createCandidate($request->user(), $data);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('recruit.candidate_created', "登记候选人 {$candidate->name}", $candidate);

        return redirect()->route('recruit.candidates.show', $candidate)->with('ok', "候选人「{$candidate->name}」已登记");
    }

    public function candidateShow(RecruitCandidate $candidate)
    {
        $candidate->load(['job', 'interviews', 'employee']);

        return view('recruit.candidate-show', compact('candidate'));
    }

    public function candidateEdit(RecruitCandidate $candidate)
    {
        $jobs = RecruitJob::orderBy('job_title')->get(['id', 'job_title']);

        return view('recruit.candidate-form', ['candidate' => $candidate, 'jobs' => $jobs, 'editing' => true]);
    }

    public function candidateUpdate(Request $request, RecruitCandidate $candidate): RedirectResponse
    {
        $rules = $this->candidateRules();
        $rules['job_id'] = ['required', 'exists:hr_recruit_jobs,id'];
        $data = $request->validate($rules);

        $this->service->updateCandidate($candidate, $data);

        app(AuditService::class)->log('recruit.candidate_updated', "修改候选人 {$candidate->name}", $candidate);

        return redirect()->route('recruit.candidates.show', $candidate)->with('ok', "候选人「{$candidate->name}」已保存");
    }

    public function candidateDestroy(RecruitCandidate $candidate): RedirectResponse
    {
        $name = $candidate->name;
        try {
            $this->service->deleteCandidate($candidate);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('recruit.candidate_deleted', "删除候选人 {$name}");

        return redirect()->route('recruit.candidates')->with('ok', "候选人「{$name}」已删除");
    }

    public function candidateHire(RecruitCandidate $candidate): RedirectResponse
    {
        try {
            $employee = $this->service->hire($candidate);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('recruit.candidate_hired', "候选人 {$candidate->name} 入职，员工档案 {$employee->employee_no}", $employee);

        return redirect()->route('hr.employees.show', $employee)->with('ok', "候选人「{$candidate->name}」已入职，员工档案已生成");
    }

    // ---------------- 面试 ----------------
    public function interviewStore(Request $request, RecruitCandidate $candidate): RedirectResponse
    {
        $data = $request->validate([
            'interviewer' => ['nullable', 'string', 'max:60'],
            'scheduled_at' => ['nullable', 'date'],
            'mode' => ['nullable', 'in:onsite,video,phone'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $interview = $this->service->createInterview($request->user(), $candidate, $data);

        app(AuditService::class)->log('recruit.interview_created', "为 {$candidate->name} 安排第 {$interview->round} 轮面试", $interview);

        return back()->with('ok', "第 {$interview->round} 轮面试已安排");
    }

    public function interviewUpdate(Request $request, RecruitInterview $interview): RedirectResponse
    {
        $data = $request->validate([
            'interviewer' => ['nullable', 'string', 'max:60'],
            'scheduled_at' => ['nullable', 'date'],
            'mode' => ['nullable', 'in:onsite,video,phone'],
            'result' => ['required', 'in:pending,pass,fail'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->service->updateInterview($interview, $data);
        $this->service->applyInterviewResult($interview);

        app(AuditService::class)->log('recruit.interview_updated', "更新 {$interview->candidate->name} 第 {$interview->round} 轮面试结果", $interview);

        return back()->with('ok', '面试记录已更新');
    }

    public function interviewDestroy(RecruitInterview $interview): RedirectResponse
    {
        $this->service->deleteInterview($interview);

        app(AuditService::class)->log('recruit.interview_deleted', "删除面试记录（候选人 {$interview->candidate->name}）");

        return back()->with('ok', '面试记录已删除');
    }

    private function candidateRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'gender' => ['nullable', 'in:male,female'],
            'source' => ['nullable', 'in:internal,referral,website,other'],
            'resume_text' => ['nullable', 'string', 'max:4000'],
            'salary_expect' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
