<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcademicSessionRequest;
use App\Models\AcademicSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AcademicSessionController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(AcademicSession::class, 'academic_session');
    }

    public function index(): View
    {
        $sessions = AcademicSession::query()
            ->withCount('terms')
            ->orderByDesc('start_date')
            ->paginate(15);

        return view('admin.sessions.index', compact('sessions'));
    }

    public function create(): View
    {
        return view('admin.sessions.create');
    }

    public function store(AcademicSessionRequest $request): RedirectResponse
    {
        $session = AcademicSession::query()->create($request->validated() + [
            'created_by' => $request->user()->id,
        ]);

        $this->syncCurrent($session);

        return redirect()->route('admin.sessions.index')->with('status', 'Academic session created.');
    }

    public function show(AcademicSession $academicSession): View
    {
        $academicSession->load('terms');

        return view('admin.sessions.show', ['session' => $academicSession]);
    }

    public function edit(AcademicSession $academicSession): View
    {
        return view('admin.sessions.edit', ['session' => $academicSession]);
    }

    public function update(AcademicSessionRequest $request, AcademicSession $academicSession): RedirectResponse
    {
        $academicSession->update($request->validated());

        $this->syncCurrent($academicSession);

        return redirect()->route('admin.sessions.index')->with('status', 'Academic session updated.');
    }

    public function destroy(AcademicSession $academicSession): RedirectResponse
    {
        $academicSession->delete();

        return redirect()->route('admin.sessions.index')->with('status', 'Academic session deleted.');
    }

    /**
     * Ensure only one session is flagged current.
     */
    protected function syncCurrent(AcademicSession $session): void
    {
        if ($session->is_current) {
            AcademicSession::query()->whereKeyNot($session->getKey())->update(['is_current' => false]);
        }
    }
}
