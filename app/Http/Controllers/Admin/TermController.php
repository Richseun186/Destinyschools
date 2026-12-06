<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TermRequest;
use App\Models\AcademicSession;
use App\Models\Term;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TermController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Term::class, 'term');
    }

    public function index(): View
    {
        $terms = Term::query()
            ->with('academicSession')
            ->orderByDesc('academic_session_id')
            ->orderBy('sequence')
            ->paginate(15);

        return view('admin.terms.index', compact('terms'));
    }

    public function create(): View
    {
        return view('admin.terms.create', [
            'sessions' => AcademicSession::query()->orderByDesc('start_date')->get(),
        ]);
    }

    public function store(TermRequest $request): RedirectResponse
    {
        $term = Term::query()->create($request->validated());

        $this->syncCurrent($term);

        return redirect()->route('admin.terms.index')->with('status', 'Term created.');
    }

    public function show(Term $term): View
    {
        $term->load('academicSession', 'resultSheets');

        return view('admin.terms.show', compact('term'));
    }

    public function edit(Term $term): View
    {
        return view('admin.terms.edit', [
            'term' => $term,
            'sessions' => AcademicSession::query()->orderByDesc('start_date')->get(),
        ]);
    }

    public function update(TermRequest $request, Term $term): RedirectResponse
    {
        $term->update($request->validated());

        $this->syncCurrent($term);

        return redirect()->route('admin.terms.index')->with('status', 'Term updated.');
    }

    public function destroy(Term $term): RedirectResponse
    {
        $term->delete();

        return redirect()->route('admin.terms.index')->with('status', 'Term deleted.');
    }

    protected function syncCurrent(Term $term): void
    {
        if ($term->is_current) {
            Term::query()
                ->where('academic_session_id', $term->academic_session_id)
                ->whereKeyNot($term->getKey())
                ->update(['is_current' => false]);
        }
    }
}
