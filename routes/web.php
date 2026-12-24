<?php

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExtracurricularController;
use App\Models\Extracurricular;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\MembershipController;
use App\Http\Controllers\EkskulSessionController;
use App\Models\EkskulSession;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Admin\StudentImportController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\SessionPhotoController;
use App\Http\Controllers\StudentSearchController;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Pencarian siswa mengikuti cakupan akses setiap role.
    Route::middleware('role:admin,pembina,pengurus')->get('/student-search', [StudentSearchController::class, 'index'])
        ->name('students.search');
    Route::middleware('role:pembina,pengurus')->get('/students/{student}', [StudentSearchController::class, 'show'])
        ->name('students.show');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        Route::resource('academic-years', AcademicYearController::class)->except('show');
        Route::post('academic-years/{academic_year}/activate', [AcademicYearController::class, 'activate'])
            ->name('academic-years.activate');
        Route::post('academic-years/{academic_year}/lock', [AcademicYearController::class, 'lock'])
            ->name('academic-years.lock');
        Route::post('academic-years/{academic_year}/unlock', [AcademicYearController::class, 'unlock'])
            ->name('academic-years.unlock');

        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::get('students/import', [StudentImportController::class, 'form'])->name('students.import.form');
        Route::get('students/import/template', [StudentImportController::class, 'template'])->name('students.import.template');
        Route::post('students/import/preview', [StudentImportController::class, 'preview'])->name('students.import.preview');
        Route::post('students/import', [StudentImportController::class, 'store'])->name('students.import.store');
        Route::resource('students', \App\Http\Controllers\Admin\StudentController::class)
            ->except(['show', 'destroy']);

        Route::get('extracurriculars/{extracurricular}/members/create', [MembershipController::class, 'create'])
            ->name('memberships.create');
        Route::post('extracurriculars/{extracurricular}/members', [MembershipController::class, 'store'])
            ->name('memberships.store');
        Route::post('memberships/{membership}/leave', [MembershipController::class, 'leave'])
            ->name('memberships.leave');
        Route::post('memberships/{membership}/reactivate', [MembershipController::class, 'reactivate'])
            ->name('memberships.reactivate');
    });

    Route::middleware('role:pembina')->prefix('pembina')->name('pembina.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'pembina'])->name('dashboard');
    });

    Route::middleware('role:pengurus')->prefix('pengurus')->name('pengurus.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'pengurus'])->name('dashboard');
    });


    Route::middleware('role:admin,pembina,pengurus')->group(function () {
        $c = ExtracurricularController::class;

        Route::get('extracurriculars', [$c, 'index'])->name('extracurriculars.index')
            ->can('viewAny', Extracurricular::class);

        Route::get('sessions/{ekskulSession}/attendance', [AttendanceController::class, 'edit'])
            ->name('attendance.edit')->can('kelolaAbsensi', 'ekskulSession');
        Route::put('sessions/{ekskulSession}/attendance', [AttendanceController::class, 'update'])
            ->name('attendance.update')->can('kelolaAbsensi', 'ekskulSession');


        Route::get('extracurriculars/create', [$c, 'create'])->name('extracurriculars.create')
            ->can('create', Extracurricular::class);
        Route::post('extracurriculars', [$c, 'store'])->name('extracurriculars.store')
            ->can('create', Extracurricular::class);

        Route::get('extracurriculars/{extracurricular}', [$c, 'show'])->name('extracurriculars.show')
            ->can('view', 'extracurricular');
        Route::get('extracurriculars/{extracurricular}/edit', [$c, 'edit'])->name('extracurriculars.edit')
            ->can('update', 'extracurricular');
        Route::put('extracurriculars/{extracurricular}', [$c, 'update'])->name('extracurriculars.update')
            ->can('update', 'extracurricular');
        Route::delete('extracurriculars/{extracurricular}', [$c, 'destroy'])->name('extracurriculars.destroy')
            ->can('delete', 'extracurricular');

        $s = EkskulSessionController::class;

        Route::get('extracurriculars/{extracurricular}/sessions', [$s, 'index'])->name('sessions.index')
            ->can('viewAny', [EkskulSession::class, 'extracurricular']);
        // Detail jurnal kegiatan (read-only)
        Route::get('sessions/{ekskulSession}', [$s, 'show'])
            ->name('sessions.show')
            ->can('view', 'ekskulSession');
        Route::get('extracurriculars/{extracurricular}/sessions/create', [$s, 'create'])->name('sessions.create')
            ->can('create', [EkskulSession::class, 'extracurricular']);
        Route::post('extracurriculars/{extracurricular}/sessions', [$s, 'store'])->name('sessions.store')
            ->can('create', [EkskulSession::class, 'extracurricular']);

        Route::get('sessions/{ekskulSession}/edit', [$s, 'edit'])->name('sessions.edit')
            ->can('update', 'ekskulSession');
        Route::put('sessions/{ekskulSession}', [$s, 'update'])->name('sessions.update')
            ->can('update', 'ekskulSession');
        Route::delete('sessions/{ekskulSession}', [$s, 'destroy'])->name('sessions.destroy')
            ->can('delete', 'ekskulSession');

        Route::get('extracurriculars/{extracurricular}/grades', [GradeController::class, 'edit'])
            ->name('grades.edit')->can('kelolaNilai', 'extracurricular');
        Route::put('extracurriculars/{extracurricular}/grades', [GradeController::class, 'update'])
            ->name('grades.update')->can('kelolaNilai', 'extracurricular');

        Route::get('extracurriculars/{extracurricular}/reports', [ReportController::class, 'index'])
            ->name('reports.index')->can('unduhLaporan', 'extracurricular');
        Route::get('extracurriculars/{extracurricular}/reports/download', [ReportController::class, 'download'])
            ->name('reports.download')->can('unduhLaporan', 'extracurricular');

        Route::get('password', [PasswordController::class, 'edit'])->name('password.edit');
        Route::put('password', [PasswordController::class, 'update'])
            ->middleware('throttle:6,1')->name('password.update');


        $f = SessionPhotoController::class;

        // Melihat daftar foto: semua role yang berhak melihat jurnal
        Route::get('sessions/{ekskulSession}/photos', [$f, 'index'])
            ->name('photos.index')
            ->can('view', 'ekskulSession');

        // Mengunggah foto: admin dan pengurus
        Route::post('sessions/{ekskulSession}/photos', [$f, 'store'])
            ->name('photos.store')
            ->can('kelolaAbsensi', 'ekskulSession');

        // Melihat foto: semua role yang berhak melihat jurnal
        Route::get('sessions/{ekskulSession}/photos/{photo}', [$f, 'show'])
            ->name('photos.show')
            ->can('view', 'ekskulSession');

        // Menghapus foto: admin dan pengurus
        Route::delete('sessions/{ekskulSession}/photos/{photo}', [$f, 'destroy'])
            ->name('photos.destroy')
            ->can('update', 'ekskulSession');
    });
});
