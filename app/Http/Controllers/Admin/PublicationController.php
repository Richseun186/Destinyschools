<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InvalidResultTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\UnlockResultRequest;
use App\Models\ResultSheet;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Services\PublishingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicationController extends Controller
{
    public function __construct(
        protected PublishingService $publishing,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', ResultSheet::class);

        $sheets = ResultSheet::query()
            ->with(['schoolClass', 'subject', 'term', 'teacher'])
            ->when($request->integer('school_class_id'), fn ($query, $classId) => $query->where('school_class_id', $classId))
            ->when($request->integer('term_id'), fn ($query, $termId) => $query->where('term_id', $termId))
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->orderBy('school_class_id')
            ->orderBy('subject_id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.publication.index', [
            'sheets' => $sheets,
            'classes' => SchoolClass::query()->orderBy('name')->get(),
            'terms' => Term::query()->with('academicSession')->get(),
            'statuses' => [
                ResultSheet::STATUS_DRAFT,
                ResultSheet::STATUS_SUBMITTED,
                ResultSheet::STATUS_APPROVED,
                ResultSheet::STATUS_PUBLISHED,
            ],
        ]);
    }

    public function approve(ResultSheet $resultSheet): RedirectResponse
    {
        $this->authorize('approve', $resultSheet);

        $this->publishing->approve($resultSheet, request()->user());

        return back()->with('status', 'Result sheet approved.');
    }

    public function publish(ResultSheet $resultSheet): RedirectResponse
    {
        $this->authorize('publish', $resultSheet);

        $this->publishing->publishSheet($resultSheet, request()->user());

        return back()->with('status', 'Result sheet published.');
    }

    public function unlock(UnlockResultRequest $request, ResultSheet $resultSheet): RedirectResponse
    {
        $this->authorize('unlock', $resultSheet);

        try {
            $this->publishing->unlock($resultSheet, $request->user(), $request->validated()['reason']);
        } catch (InvalidResultTransitionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', 'Result sheet unlocked for editing.');
    }

    public function publishTerm(Request $request): RedirectResponse
    {
        $this->authorize('publish-results');

        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'term_id' => ['required', 'exists:terms,id'],
        ]);

        try {
            $count = $this->publishing->publishTerm(
                $data['school_class_id'],
                $data['academic_session_id'],
                $data['term_id'],
                $request->user(),
            );
        } catch (InvalidResultTransitionException $exception) {
            return back()->with('error', 'Cannot publish: '.$exception->getMessage());
        }

        return back()->with('status', "{$count} result sheet(s) published for the term.");
    }
}
