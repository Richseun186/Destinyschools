<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\GradingScaleRequest;
use App\Models\GradingScale;
use App\Services\GradingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GradingScaleController extends Controller
{
    public function __construct(
        protected GradingService $grading,
    ) {
        $this->authorizeResource(GradingScale::class, 'grading_scale');
    }

    public function index(): View
    {
        $scales = GradingScale::query()->ordered()->paginate(20);

        return view('admin.grading-scales.index', compact('scales'));
    }

    public function create(): View
    {
        return view('admin.grading-scales.create');
    }

    public function store(GradingScaleRequest $request): RedirectResponse
    {
        GradingScale::query()->create($request->validated());

        $this->grading->flush();

        return redirect()->route('admin.grading-scales.index')->with('status', 'Grading scale created.');
    }

    public function show(GradingScale $gradingScale): View
    {
        return view('admin.grading-scales.show', ['scale' => $gradingScale]);
    }

    public function edit(GradingScale $gradingScale): View
    {
        return view('admin.grading-scales.edit', ['scale' => $gradingScale]);
    }

    public function update(GradingScaleRequest $request, GradingScale $gradingScale): RedirectResponse
    {
        $gradingScale->update($request->validated());

        $this->grading->flush();

        return redirect()->route('admin.grading-scales.index')->with('status', 'Grading scale updated.');
    }

    public function destroy(GradingScale $gradingScale): RedirectResponse
    {
        $gradingScale->delete();

        $this->grading->flush();

        return redirect()->route('admin.grading-scales.index')->with('status', 'Grading scale deleted.');
    }
}
