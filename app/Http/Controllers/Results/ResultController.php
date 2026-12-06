<?php

namespace App\Http\Controllers\Results;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\SubjectResult;
use App\Models\TermResult;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ResultController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', TermResult::class);

        $students = $this->accessibleStudents($request->user());

        $selected = $students->firstWhere('id', $request->integer('student_id')) ?? $students->first();

        $results = $selected
            ? TermResult::query()
                ->where('student_id', $selected->id)
                ->where('status', TermResult::STATUS_PUBLISHED)
                ->with(['term.academicSession'])
                ->get()
                ->sortByDesc(fn (TermResult $result) => $result->term?->sequence)
            : collect();

        return view('results.index', compact('students', 'selected', 'results'));
    }

    public function show(TermResult $termResult): View
    {
        $this->authorize('view', $termResult);

        $termResult->load(['student.schoolClass', 'schoolClass', 'term.academicSession']);

        $subjectResults = SubjectResult::query()
            ->where('student_id', $termResult->student_id)
            ->where('term_id', $termResult->term_id)
            ->with('subject')
            ->get();

        return view('results.show', ['result' => $termResult, 'subjectResults' => $subjectResults]);
    }

    /**
     * @return Collection<int, Student>
     */
    protected function accessibleStudents(User $user): Collection
    {
        if ($user->can('view-results')) {
            return Student::query()->orderBy('last_name')->get();
        }

        return collect([$user->student ?? $user->wards()->first()])->filter()->values();
    }
}
