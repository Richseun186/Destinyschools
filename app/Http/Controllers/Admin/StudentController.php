<?php

namespace App\Http\Controllers\Admin;

use App\Exports\StudentsExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\PromoteStudentsRequest;
use App\Http\Requests\StudentRequest;
use App\Imports\StudentsImport;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\StudentPromotionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Student::class, 'student');
    }

    public function index(Request $request): View
    {
        $students = Student::query()
            ->with('schoolClass')
            ->when($request->integer('school_class_id'), fn ($query, $classId) => $query->where('school_class_id', $classId))
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->when($request->string('search')->toString(), function ($query, $search) {
                $query->where(fn ($inner) => $inner
                    ->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('admission_number', 'like', "%{$search}%"));
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.students.index', [
            'students' => $students,
            'classes' => SchoolClass::query()->orderBy('name')->get(),
            'statuses' => [
                Student::STATUS_ACTIVE,
                Student::STATUS_GRADUATED,
                Student::STATUS_WITHDRAWN,
                Student::STATUS_SUSPENDED,
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.students.create', [
            'classes' => SchoolClass::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StudentRequest $request): RedirectResponse
    {
        Student::query()->create($request->validated() + ['status' => Student::STATUS_ACTIVE]);

        return redirect()->route('admin.students.index')->with('status', 'Student created.');
    }

    public function show(Student $student): View
    {
        $student->load(['schoolClass', 'guardians', 'termResults.term', 'promotions.toClass']);

        return view('admin.students.show', compact('student'));
    }

    public function edit(Student $student): View
    {
        return view('admin.students.edit', [
            'student' => $student,
            'classes' => SchoolClass::query()->orderBy('name')->get(),
        ]);
    }

    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        $student->update($request->validated());

        return redirect()->route('admin.students.index')->with('status', 'Student updated.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return redirect()->route('admin.students.index')->with('status', 'Student archived.');
    }

    public function import(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('manage-students'), 403);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls'],
        ]);

        try {
            $import = new StudentsImport;
            Excel::import($import, $request->file('file'));
        } catch (ExcelValidationException $exception) {
            return back()->withErrors(
                collect($exception->failures())
                    ->mapWithKeys(fn ($failure) => ['file' => $failure->errors()[0] ?? 'Invalid row.'])
                    ->all()
            );
        }

        return redirect()->route('admin.students.index')
            ->with('status', 'Students imported successfully.');
    }

    public function export(): BinaryFileResponse
    {
        $this->authorize('viewAny', Student::class);

        return Excel::download(new StudentsExport, 'students.xlsx');
    }

    public function promote(PromoteStudentsRequest $request, StudentPromotionService $promotion): RedirectResponse
    {
        abort_unless($request->user()->can('manage-students'), 403);

        $data = $request->validated();

        $count = $promotion->promote(
            $data['student_ids'],
            $data['to_class_id'] ?? null,
            $data['academic_session_id'] ?? null,
            $request->user(),
            $data['remarks'] ?? null,
        );

        return back()->with('status', "{$count} student(s) promoted.");
    }
}
