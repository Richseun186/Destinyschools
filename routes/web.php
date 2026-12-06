<?php

use App\Http\Controllers\Admin\AcademicSessionController;
use App\Http\Controllers\Admin\AssessmentComponentController;
use App\Http\Controllers\Admin\ClassSubjectController;
use App\Http\Controllers\Admin\GradingScaleController;
use App\Http\Controllers\Admin\PublicationController;
use App\Http\Controllers\Admin\SchoolClassController;
use App\Http\Controllers\Admin\SchoolSettingController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\TermController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Results\ReportCardController;
use App\Http\Controllers\Results\ResultController;
use App\Http\Controllers\Teacher\ScoreEntryController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Administrator
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('sessions', AcademicSessionController::class)
            ->parameters(['sessions' => 'academic_session']);
        Route::resource('terms', TermController::class);
        Route::resource('classes', SchoolClassController::class)
            ->parameters(['classes' => 'school_class']);
        Route::resource('subjects', SubjectController::class);
        Route::resource('class-subjects', ClassSubjectController::class);
        Route::resource('grading-scales', GradingScaleController::class);
        Route::resource('assessment-components', AssessmentComponentController::class);
        Route::resource('users', UserController::class);

        // Student bulk actions must be declared before the resource route.
        Route::get('students/export', [StudentController::class, 'export'])->name('students.export');
        Route::post('students/import', [StudentController::class, 'import'])->name('students.import');
        Route::post('students/promote', [StudentController::class, 'promote'])->name('students.promote');
        Route::resource('students', StudentController::class);

        Route::get('settings', [SchoolSettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SchoolSettingController::class, 'update'])->name('settings.update');

        Route::post('publication/publish-term', [PublicationController::class, 'publishTerm'])->name('publication.publishTerm');
        Route::get('publication', [PublicationController::class, 'index'])->name('publication.index');
        Route::post('publication/{result_sheet}/approve', [PublicationController::class, 'approve'])->name('publication.approve');
        Route::post('publication/{result_sheet}/publish', [PublicationController::class, 'publish'])->name('publication.publish');
        Route::post('publication/{result_sheet}/unlock', [PublicationController::class, 'unlock'])->name('publication.unlock');
    });

/*
|--------------------------------------------------------------------------
| Teacher
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'role:teacher'])
    ->prefix('teacher')
    ->name('teacher.')
    ->group(function () {
        Route::get('sheets', [ScoreEntryController::class, 'index'])->name('sheets.index');
        Route::get('sheets/open', [ScoreEntryController::class, 'open'])->name('sheets.open');
        Route::get('sheets/{result_sheet}', [ScoreEntryController::class, 'show'])->name('sheets.show');
        Route::post('sheets/{result_sheet}', [ScoreEntryController::class, 'store'])->name('sheets.store');
        Route::post('sheets/{result_sheet}/submit', [ScoreEntryController::class, 'submit'])->name('sheets.submit');
    });

/*
|--------------------------------------------------------------------------
| Results (admin, teacher, student, parent)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'permission:view-results|view-own-results'])
    ->group(function () {
        Route::get('results', [ResultController::class, 'index'])->name('results.index');
        Route::get('results/{term_result}', [ResultController::class, 'show'])->name('results.show');
        Route::get('results/{term_result}/report-card', [ReportCardController::class, 'download'])->name('results.report-card');
    });

require __DIR__.'/auth.php';
