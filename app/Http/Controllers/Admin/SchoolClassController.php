<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolClassRequest;
use App\Models\SchoolClass;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(SchoolClass::class, 'school_class');
    }

    public function index(): View
    {
        $classes = SchoolClass::query()
            ->withCount(['students', 'classSubjects'])
            ->orderBy('level')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.classes.index', compact('classes'));
    }

    public function create(): View
    {
        return view('admin.classes.create');
    }

    public function store(SchoolClassRequest $request): RedirectResponse
    {
        SchoolClass::query()->create($request->validated());

        return redirect()->route('admin.classes.index')->with('status', 'Class created.');
    }

    public function show(SchoolClass $schoolClass): View
    {
        $schoolClass->load(['classSubjects.subject', 'classSubjects.teacher']);

        return view('admin.classes.show', ['class' => $schoolClass]);
    }

    public function edit(SchoolClass $schoolClass): View
    {
        return view('admin.classes.edit', ['class' => $schoolClass]);
    }

    public function update(SchoolClassRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->update($request->validated());

        return redirect()->route('admin.classes.index')->with('status', 'Class updated.');
    }

    public function destroy(SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->delete();

        return redirect()->route('admin.classes.index')->with('status', 'Class deleted.');
    }
}
