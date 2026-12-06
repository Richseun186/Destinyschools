<?php

namespace App\Http\Controllers\Teacher;

use App\Exceptions\ResultsLockedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ScoreGridRequest;
use App\Models\AcademicSession;
use App\Models\AssessmentComponent;
use App\Models\ClassSubject;
use App\Models\ResultSheet;
use App\Models\Score;
use App\Models\Student;
use App\Models\Term;
use App\Services\PublishingService;
use App\Services\ScoreEntryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScoreEntryController extends Controller
{
    public function __construct(
        protected ScoreEntryService $scores,
        protected PublishingService $publishing,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', ResultSheet::class);

        $user = $request->user();
        [$session, $term] = $this->currentContext();

        $assignments = ClassSubject::query()
            ->where('teacher_id', $user->id)
            ->with(['schoolClass', 'subject'])
            ->get();

        $sheets = ResultSheet::query()
            ->where('teacher_id', $user->id)
            ->when($request->integer('term_id'), fn ($query, $termId) => $query->where('term_id', $termId))
            ->get()
            ->keyBy(fn (ResultSheet $sheet) => $sheet->school_class_id.'-'.$sheet->subject_id);

        return view('teacher.sheets.index', compact('assignments', 'sheets', 'session', 'term'));
    }

    public function open(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'term_id' => ['required', 'exists:terms,id'],
        ]);

        $teaches = ClassSubject::query()
            ->where('teacher_id', $request->user()->id)
            ->where('school_class_id', $data['school_class_id'])
            ->where('subject_id', $data['subject_id'])
            ->exists();

        abort_unless($teaches, 403, 'You are not assigned to this class and subject.');

        $sheet = $this->scores->ensureSheet(
            $data['school_class_id'],
            $data['subject_id'],
            $data['academic_session_id'],
            $data['term_id'],
            $request->user()->id,
        );

        return redirect()->route('teacher.sheets.show', $sheet);
    }

    public function show(ResultSheet $resultSheet): View
    {
        $this->authorize('view', $resultSheet);

        $resultSheet->load(['schoolClass', 'subject', 'term', 'academicSession']);

        $components = AssessmentComponent::query()->ordered()->get();

        $students = Student::query()
            ->where('school_class_id', $resultSheet->school_class_id)
            ->where('status', Student::STATUS_ACTIVE)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $scores = Score::query()
            ->where('school_class_id', $resultSheet->school_class_id)
            ->where('subject_id', $resultSheet->subject_id)
            ->where('term_id', $resultSheet->term_id)
            ->get()
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->pluck('score', 'assessment_component_id'));

        return view('teacher.sheets.show', compact('resultSheet', 'components', 'students', 'scores'));
    }

    public function store(ScoreGridRequest $request, ResultSheet $resultSheet): RedirectResponse
    {
        $this->authorize('enterScores', $resultSheet);

        if ($resultSheet->isLocked()) {
            return back()->with('error', 'This result sheet is published and locked. Ask an administrator to unlock it.');
        }

        try {
            $count = $this->scores->store($resultSheet, $request->validated()['grid'], $request->user());
        } catch (ResultsLockedException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', "{$count} score(s) saved.");
    }

    public function submit(ResultSheet $resultSheet): RedirectResponse
    {
        $this->authorize('submit', $resultSheet);

        $this->publishing->submit($resultSheet, request()->user());

        return back()->with('status', 'Result sheet submitted for approval.');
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
