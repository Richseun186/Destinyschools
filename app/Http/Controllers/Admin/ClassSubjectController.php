<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClassSubjectRequest;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClassSubjectController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Subject::class);

        $assignments = ClassSubject::query()
            ->with(['schoolClass', 'subject', 'teacher'])
            ->when($request->integer('school_class_id'), fn ($query, $classId) => $query->where('school_class_id', $classId))
            ->orderBy('school_class_id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.class-subjects.index', [
            'assignments' => $assignments,
            'classes' => SchoolClass::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Subject::class);

        return view('admin.class-subjects.create', $this->formData());
    }

    public function store(ClassSubjectRequest $request): RedirectResponse
    {
        $this->authorize('create', Subject::class);

        ClassSubject::query()->create($request->validated());

        return redirect()->route('admin.class-subjects.index')->with('status', 'Subject assigned to class.');
    }

    public function show(ClassSubject $classSubject): View
    {
        $this->authorize('viewAny', Subject::class);

        $classSubject->load(['schoolClass', 'subject', 'teacher']);

        return view('admin.class-subjects.show', ['assignment' => $classSubject]);
    }

    public function edit(ClassSubject $classSubject): View
    {
        $this->authorize('update', Subject::class);

        return view('admin.class-subjects.edit', ['assignment' => $classSubject] + $this->formData());
    }

    public function update(ClassSubjectRequest $request, ClassSubject $classSubject): RedirectResponse
    {
        $this->authorize('update', Subject::class);

        $classSubject->update($request->validated());

        return redirect()->route('admin.class-subjects.index')->with('status', 'Assignment updated.');
    }

    public function destroy(ClassSubject $classSubject): RedirectResponse
    {
        $this->authorize('delete', Subject::class);

        $classSubject->delete();

        return redirect()->route('admin.class-subjects.index')->with('status', 'Assignment removed.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'classes' => SchoolClass::query()->orderBy('name')->get(),
            'subjects' => Subject::query()->orderBy('name')->get(),
            'teachers' => User::query()->role('teacher')->orderBy('name')->get(),
        ];
    }
}
