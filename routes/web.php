<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Dosen;
use App\Http\Controllers\Dosen\AttendanceController;
use Illuminate\Support\Facades\Route;

// Halaman Utama Publik (Sebelum Login)
Route::get('/', function () {
    return view('landing');
})->name('home');

// Autentikasi
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->name('login.store')->middleware('guest');
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register')->middleware('guest');
Route::post('/register', [AuthController::class, 'register'])->name('register.store')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Ganti kata sandi sendiri (semua peran)
Route::middleware('auth')->group(function () {
    Route::get('/akun/password', [AccountController::class, 'editPassword'])->name('account.password');
    Route::put('/akun/password', [AccountController::class, 'updatePassword'])->name('account.password.update');
});

// =====================================================================
// ADMIN  (hanya user dengan role "admin")
// =====================================================================
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        // Struktur akademik: fakultas (opsional) > jurusan > program studi
        Route::resource('faculties', Admin\FacultyController::class)->except('show');
        Route::resource('departments', Admin\DepartmentController::class)->except('show');
        Route::resource('study-programs', Admin\StudyProgramController::class)->except('show');

        // Data master
        Route::patch('students/{student}/toggle-status', [Admin\StudentController::class, 'toggleStatus'])->name('students.toggle-status');
        Route::resource('students', Admin\StudentController::class)->except('show');
        Route::resource('lecturers', Admin\LecturerController::class)->except('show');
        Route::resource('courses', Admin\CourseController::class)->except('show');
        Route::resource('rooms', Admin\RoomController::class)->except('show');

        // Pengaturan Dosen Pembimbing Akademik (PA)
        Route::get('advisors', [Admin\AcademicAdvisorController::class, 'index'])->name('advisors.index');
        Route::patch('advisors/students/{student}', [Admin\AcademicAdvisorController::class, 'updateStudent'])->name('advisors.update-student');
        Route::post('advisors/bulk-assign', [Admin\AcademicAdvisorController::class, 'bulkAssign'])->name('advisors.bulk');

        // Kelas & jadwal
        Route::resource('classes', Admin\ClassController::class)
            ->parameters(['classes' => 'courseClass'])
            ->except('show');
        Route::resource('schedules', Admin\ScheduleController::class)->except('show');

        // Monitoring KRS & Nilai (read-only)
        Route::get('enrollments', [Admin\EnrollmentController::class, 'index'])->name('enrollments.index');
        Route::get('grades', [Admin\GradeController::class, 'index'])->name('grades.index');

        // Pemantauan akun & kata sandi pengguna
        Route::get('accounts', [Admin\UserAccountController::class, 'index'])->name('accounts.index');
        Route::patch('accounts/{user}/toggle-active', [Admin\UserAccountController::class, 'toggleActive'])->name('accounts.toggle-active');
        Route::post('accounts/{user}/reset-password', [Admin\UserAccountController::class, 'resetPassword'])->name('accounts.reset-password');
    });

// =====================================================================
// DOSEN (hanya user dengan role "dosen")
// =====================================================================
Route::middleware(['auth', 'role:dosen'])
    ->prefix('dosen')
    ->name('dosen.')
    ->group(function () {
        Route::get('/', [Dosen\DashboardController::class, 'index'])->name('dashboard');

        // Jadwal Mengajar
        Route::get('schedules', [Dosen\ScheduleController::class, 'index'])->name('schedules.index');

        // Presensi Perkuliahan
        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('attendance/{courseClass}', [AttendanceController::class, 'show'])->name('attendance.show');
        Route::post('attendance/{courseClass}', [AttendanceController::class, 'store'])->name('attendance.store');

        // Kelas yang Diampu & Validasi KRS
        Route::get('classes', [Dosen\CourseClassController::class, 'index'])->name('classes.index');
        Route::get('classes/{courseClass}', [Dosen\CourseClassController::class, 'show'])->name('classes.show');
        Route::patch('enrollments/{enrollment}/status', [Dosen\CourseClassController::class, 'updateEnrollmentStatus'])
            ->name('enrollments.update-status');

        // Penilaian Mahasiswa
        Route::get('grades', [Dosen\GradeController::class, 'index'])->name('grades.index');
        Route::get('grades/classes/{courseClass}', [Dosen\GradeController::class, 'edit'])->name('grades.edit');
        Route::post('grades/classes/{courseClass}', [Dosen\GradeController::class, 'update'])->name('grades.update');
    });

// =====================================================================
// MAHASISWA: dikerjakan anggota tim lain.
// Beri nama route 'mahasiswa.dashboard' agar
// AuthController otomatis mengarahkan user ke sana setelah login.
// =====================================================================

require __DIR__ . '/mahasiswa.php';