<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssessmentComponentRequest;
use App\Models\AssessmentComponent;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AssessmentComponentController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(AssessmentComponent::class, 'assessment_component');
    }

    public function index(): View
    {
        $components = AssessmentComponent::query()->ordered()->paginate(20);

        return view('admin.assessment-components.index', compact('components'));
    }

    public function create(): View
    {
        return view('admin.assessment-components.create');
    }

    public function store(AssessmentComponentRequest $request): RedirectResponse
    {
        AssessmentComponent::query()->create($request->validated());

        return redirect()->route('admin.assessment-components.index')->with('status', 'Assessment component created.');
    }

    public function show(AssessmentComponent $assessmentComponent): View
    {
        return view('admin.assessment-components.show', ['assessmentComponent' => $assessmentComponent]);
    }

    public function edit(AssessmentComponent $assessmentComponent): View
    {
        return view('admin.assessment-components.edit', ['assessmentComponent' => $assessmentComponent]);
    }

    public function update(AssessmentComponentRequest $request, AssessmentComponent $assessmentComponent): RedirectResponse
    {
        $assessmentComponent->update($request->validated());

        return redirect()->route('admin.assessment-components.index')->with('status', 'Assessment component updated.');
    }

    public function destroy(AssessmentComponent $assessmentComponent): RedirectResponse
    {
        $assessmentComponent->delete();

        return redirect()->route('admin.assessment-components.index')->with('status', 'Assessment component deleted.');
    }
}
