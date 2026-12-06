<?php

use App\Models\AcademicSession;
use App\Models\ClassSubject;
use App\Models\ResultSheet;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\TermResult;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Gate;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->admin()->create();
    $this->teacher = User::factory()->teacher()->create();
    $this->otherTeacher = User::factory()->teacher()->create();

    $this->session = AcademicSession::factory()->current()->create();
    $this->term = Term::factory()->current()->create([
        'academic_session_id' => $this->session->id,
        'name' => 'First Term',
        'sequence' => 1,
    ]);
    $this->class = SchoolClass::factory()->create(['name' => 'AUTH 1', 'section' => 'A']);
    $this->subject = Subject::factory()->create();

    $this->classSubject = ClassSubject::factory()->create([
        'school_class_id' => $this->class->id,
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
    ]);

    $this->studentUser = User::factory()->student()->create();
    $this->student = Student::factory()->create([
        'school_class_id' => $this->class->id,
        'user_id' => $this->studentUser->id,
        'status' => Student::STATUS_ACTIVE,
    ]);
    $this->otherStudent = Student::factory()->create([
        'school_class_id' => $this->class->id,
        'status' => Student::STATUS_ACTIVE,
    ]);

    $this->parent = User::factory()->parent()->create();
    $this->parent->wards()->attach($this->student->id, ['relationship' => 'father']);

    $this->sheet = ResultSheet::factory()->create([
        'school_class_id' => $this->class->id,
        'subject_id' => $this->subject->id,
        'academic_session_id' => $this->session->id,
        'term_id' => $this->term->id,
        'teacher_id' => $this->teacher->id,
        'status' => ResultSheet::STATUS_DRAFT,
    ]);
});

it('enforces the role middleware on protected route groups', function () {
    $this->actingAs($this->teacher)->get('/admin/students')->assertForbidden();
    $this->actingAs($this->studentUser)->get('/admin/students')->assertForbidden();
    $this->actingAs($this->admin)->get('/teacher/sheets')->assertForbidden();

    $this->actingAs($this->admin)->get('/admin/students')->assertOk();
});

it('redirects guests away from authenticated areas', function () {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/admin/students')->assertRedirect('/login');
});

it('lets only the assigned teacher edit and submit a result sheet', function () {
    expect(Gate::forUser($this->teacher)->allows('update', $this->sheet))->toBeTrue()
        ->and(Gate::forUser($this->teacher)->allows('submit', $this->sheet))->toBeTrue()
        ->and(Gate::forUser($this->otherTeacher)->allows('update', $this->sheet))->toBeFalse()
        ->and(Gate::forUser($this->otherTeacher)->allows('submit', $this->sheet))->toBeFalse();

    // Admins may edit any unlocked sheet but teachers may not approve.
    expect(Gate::forUser($this->admin)->allows('update', $this->sheet))->toBeTrue()
        ->and(Gate::forUser($this->teacher)->allows('approve', $this->sheet))->toBeFalse();
});

it('forbids editing a published (locked) sheet but allows an admin to unlock it', function () {
    $this->sheet->update(['status' => ResultSheet::STATUS_PUBLISHED]);
    $locked = $this->sheet->refresh();

    expect(Gate::forUser($this->teacher)->allows('update', $locked))->toBeFalse()
        ->and(Gate::forUser($this->admin)->allows('update', $locked))->toBeFalse()
        ->and(Gate::forUser($this->admin)->allows('unlock', $locked))->toBeTrue()
        ->and(Gate::forUser($this->teacher)->allows('unlock', $locked))->toBeFalse();
});

it('allows an admin to approve a submitted sheet', function () {
    $this->sheet->update(['status' => ResultSheet::STATUS_SUBMITTED]);

    expect(Gate::forUser($this->admin)->allows('approve', $this->sheet))->toBeTrue()
        ->and(Gate::forUser($this->teacher)->allows('approve', $this->sheet->refresh()))->toBeFalse();
});

it('limits score entry to users with permission to enter scores', function () {
    expect(Gate::forUser($this->teacher)->allows('create', Score::class))->toBeTrue()
        ->and(Gate::forUser($this->admin)->allows('create', Score::class))->toBeTrue()
        ->and(Gate::forUser($this->studentUser)->allows('create', Score::class))->toBeFalse();
});

it('restricts result visibility to the owners of published results', function () {
    $secondTerm = Term::factory()->current()->create([
        'academic_session_id' => $this->session->id,
        'name' => 'Second Term',
        'sequence' => 2,
    ]);

    $published = TermResult::factory()->published()->create([
        'student_id' => $this->student->id,
        'school_class_id' => $this->class->id,
        'academic_session_id' => $this->session->id,
        'term_id' => $this->term->id,
    ]);
    $draft = TermResult::factory()->create([
        'student_id' => $this->student->id,
        'school_class_id' => $this->class->id,
        'academic_session_id' => $this->session->id,
        'term_id' => $secondTerm->id,
        'status' => TermResult::STATUS_DRAFT,
    ]);
    $otherPublished = TermResult::factory()->published()->create([
        'student_id' => $this->otherStudent->id,
        'school_class_id' => $this->class->id,
        'academic_session_id' => $this->session->id,
        'term_id' => $this->term->id,
    ]);

    expect(Gate::forUser($this->studentUser)->allows('view', $published))->toBeTrue()
        ->and(Gate::forUser($this->studentUser)->allows('view', $draft))->toBeFalse()
        ->and(Gate::forUser($this->studentUser)->allows('view', $otherPublished))->toBeFalse()
        ->and(Gate::forUser($this->parent)->allows('view', $published))->toBeTrue()
        ->and(Gate::forUser($this->parent)->allows('view', $otherPublished))->toBeFalse()
        ->and(Gate::forUser($this->admin)->allows('view', $draft))->toBeTrue()
        ->and(Gate::forUser($this->teacher)->allows('view', $published))->toBeTrue();
});

it('allows a student to view only their own student record', function () {
    expect(Gate::forUser($this->studentUser)->allows('view', $this->student))->toBeTrue()
        ->and(Gate::forUser($this->studentUser)->allows('view', $this->otherStudent))->toBeFalse()
        ->and(Gate::forUser($this->teacher)->allows('viewAny', Student::class))->toBeTrue();
});
