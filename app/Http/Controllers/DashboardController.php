<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\ClassSubject;
use App\Models\ResultSheet;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\TermResult;
use App\Models\User;
use App\Services\ResultComputationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    public function __construct(
        protected ResultComputationService $computation,
    ) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return match (true) {
            $user->isAdmin() => $this->admin(),
            $user->isTeacher() => $this->teacher($user),
            default => $this->student($user),
        };
    }

    protected function admin(): View
    {
        [$session, $term] = $this->currentContext();

        $stats = [
            'students' => Student::query()->active()->count(),
            'classes' => SchoolClass::query()->count(),
            'subjects' => Subject::query()->count(),
            'teachers' => User::query()->role('teacher')->count(),
        ];

        $sheetsByStatus = ResultSheet::query()
            ->when($session, fn ($query) => $query->where('academic_session_id', $session->id))
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $recentActivity = Activity::query()->with('causer')->latest()->limit(10)->get();

        return view('dashboard.admin', compact('stats', 'sheetsByStatus', 'recentActivity', 'session', 'term'));
    }

    protected function teacher(User $user): View
    {
        [$session, $term] = $this->currentContext();

        $assignments = ClassSubject::query()
            ->where('teacher_id', $user->id)
            ->with(['schoolClass', 'subject'])
            ->get();

        $sheets = ResultSheet::query()
            ->where('teacher_id', $user->id)
            ->when($session, fn ($query) => $query->where('academic_session_id', $session->id))
            ->when($term, fn ($query) => $query->where('term_id', $term->id))
            ->get()
            ->keyBy(fn (ResultSheet $sheet) => $sheet->school_class_id.'-'.$sheet->subject_id);

        $pending = $sheets->whereIn('status', [ResultSheet::STATUS_DRAFT, ResultSheet::STATUS_SUBMITTED])->count();

        return view('dashboard.teacher', compact('assignments', 'sheets', 'pending', 'session', 'term'));
    }

    protected function student(User $user): View
    {
        $student = $user->student ?? $user->wards()->first();

        $results = collect();
        $annual = null;

        if ($student) {
            $results = TermResult::query()
                ->where('student_id', $student->id)
                ->where('status', TermResult::STATUS_PUBLISHED)
                ->with(['term.academicSession'])
                ->get()
                ->sortBy(fn (TermResult $result) => $result->term?->sequence);

            [$session] = $this->currentContext();

            if ($session) {
                $annual = $this->computation->annualSummary($student, $session);
            }
        }

        return view('dashboard.student', compact('student', 'results', 'annual'));
    }

    /**
     * @return array{0: ?AcademicSession, 1: ?Term}
     */
    protected function currentContext(): array
    {
        $session = AcademicSession::query()->current()->first();

        $term = $session
            ? Term::query()->where('academic_session_id', $session->id)->current()->first()
            : null;

        return [$session, $term];
    }
}
