<?php

use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function featureSetup(): array
{
    $department = Department::create(['code' => 'TI', 'name' => 'Teknik Informatika']);
    $program = StudyProgram::create([
        'department_id' => $department->id,
        'code' => 'TI-S1',
        'name' => 'Informatika',
        'degree' => 'S1',
    ]);

    $admin = User::create([
        'name' => 'Admin Fitur',
        'email' => 'admin-fitur@siakad.test',
        'password' => 'password',
        'role' => User::ROLE_ADMIN,
    ]);

    $lecturerUser = User::create([
        'name' => 'Dr. Siti Pembimbing, M.T.',
        'email' => 'siti-pa@siakad.test',
        'password' => 'password',
        'role' => User::ROLE_LECTURER,
    ]);
    $lecturer = $lecturerUser->lecturer()->create([
        'nip' => '198501012010012001',
        'nidn' => '0001018501',
    ]);

    $studentUser = User::create([
        'name' => 'Raka Pratama',
        'email' => 'raka@siakad.test',
        'password' => 'password',
        'role' => User::ROLE_STUDENT,
    ]);
    $student = $studentUser->student()->create([
        'nim' => '2310000010',
        'batch' => 2023,
        'study_program_id' => $program->id,
        'study_program' => $program->full_name,
        'status' => 'Aktif',
    ]);

    return compact('department', 'program', 'admin', 'lecturerUser', 'lecturer', 'studentUser', 'student');
}

test('admin can assign academic advisor individually, in bulk, and via student form', function () {
    ['admin' => $admin, 'lecturer' => $lecturer, 'lecturerUser' => $lecturerUser, 'student' => $student, 'studentUser' => $studentUser, 'program' => $program] = featureSetup();

    // Non-admin ditolak
    $this->actingAs($studentUser)->get(route('admin.advisors.index'))->assertForbidden();
    $this->actingAs($lecturerUser)->get(route('admin.advisors.index'))->assertForbidden();

    // Admin bisa melihat dashboard & halaman pengaturan PA
    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Atur Dosen PA');

    $this->actingAs($admin)->get(route('admin.advisors.index'))
        ->assertOk()
        ->assertSee('Raka Pratama')
        ->assertSee('Belum ditetapkan');

    // Penetapan individu
    $this->actingAs($admin)
        ->patch(route('admin.advisors.update-student', $student), [
            'academic_advisor_id' => $lecturer->id,
        ])
        ->assertRedirect();

    expect($student->fresh()->academic_advisor_id)->toBe($lecturer->id);

    // Tambah mahasiswa kedua tanpa PA, lalu bulk assign
    $student2User = User::create([
        'name' => 'Dewi Lestari',
        'email' => 'dewi@siakad.test',
        'password' => 'password',
        'role' => User::ROLE_STUDENT,
    ]);
    $student2 = $student2User->student()->create([
        'nim' => '2310000011',
        'batch' => 2023,
        'study_program_id' => $program->id,
        'study_program' => $program->full_name,
        'status' => 'Aktif',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.advisors.bulk'), [
            'student_ids' => [$student->id, $student2->id],
            'academic_advisor_id' => $lecturer->id,
        ])
        ->assertRedirect();

    expect($student2->fresh()->academic_advisor_id)->toBe($lecturer->id);

    // Tambah mahasiswa lewat StudentController langsung memilih Dosen PA
    $this->actingAs($admin)->post(route('admin.students.store'), [
        'name' => 'Bagus Putra',
        'email' => 'bagus@siakad.test',
        'nim' => '2310000012',
        'batch' => 2023,
        'study_program_id' => $program->id,
        'academic_advisor_id' => $lecturer->id,
        'status' => 'Aktif',
        'password' => '',
    ])->assertRedirect(route('admin.students.index'));

    $bagus = Student::where('nim', '2310000012')->firstOrFail();
    expect($bagus->academic_advisor_id)->toBe($lecturer->id);
});

test('mahasiswa can print krs and grades including academic advisor info and year filter', function () {
    ['lecturer' => $lecturer, 'lecturerUser' => $lecturerUser, 'student' => $student, 'studentUser' => $studentUser, 'program' => $program] = featureSetup();

    $student->update(['academic_advisor_id' => $lecturer->id]);

    $course1 = Course::create(['code' => 'IF101', 'name' => 'Algoritma', 'sks' => 3, 'semester' => 1, 'study_program_id' => $program->id]);
    $course2 = Course::create(['code' => 'IF201', 'name' => 'Basis Data', 'sks' => 4, 'semester' => 2, 'study_program_id' => $program->id]);

    $class1 = CourseClass::create([
        'course_id' => $course1->id,
        'lecturer_id' => $lecturer->id,
        'study_program_id' => $program->id,
        'name' => 'A',
        'academic_year' => '2025/2026 Ganjil',
        'capacity' => 30,
    ]);
    $class2 = CourseClass::create([
        'course_id' => $course2->id,
        'lecturer_id' => $lecturer->id,
        'study_program_id' => $program->id,
        'name' => 'B',
        'academic_year' => '2025/2026 Genap',
        'capacity' => 30,
    ]);

    $enrollment1 = Enrollment::create([
        'student_id' => $student->id,
        'class_id' => $class1->id,
        'status' => 'Approved',
        'academic_year' => '2025/2026 Ganjil',
    ]);
    $enrollment2 = Enrollment::create([
        'student_id' => $student->id,
        'class_id' => $class2->id,
        'status' => 'Pending',
        'academic_year' => '2025/2026 Genap',
    ]);

    Grade::create([
        'enrollment_id' => $enrollment1->id,
        'course_id' => $course1->id,
        'assignment_score' => 90,
        'mid_score' => 85,
        'final_score' => 88,
        'final_grade' => 87.55,
        'grade_letter' => 'A',
    ]);

    // Non-mahasiswa tidak bisa mencetak halaman mahasiswa
    $this->actingAs($lecturerUser)->get(route('mahasiswa.krs.cetak'))->assertForbidden();
    $this->actingAs($lecturerUser)->get(route('mahasiswa.nilai.cetak'))->assertForbidden();

    // Tombol cetak tampil pada halaman KRS dan Nilai
    $this->actingAs($studentUser)->get(route('mahasiswa.krs'))
        ->assertOk()
        ->assertSee('Cetak KRS');

    $this->actingAs($studentUser)->get(route('mahasiswa.nilai'))
        ->assertOk()
        ->assertSee('Cetak Nilai');

    // Halaman Cetak KRS menampilkan identitas mahasiswa, Dosen PA, dan mata kuliah
    $this->actingAs($studentUser)->get(route('mahasiswa.krs.cetak'))
        ->assertOk()
        ->assertSee('Kartu Rencana Studi (KRS)')
        ->assertSee('Raka Pratama')
        ->assertSee('2310000010')
        ->assertSee('Dr. Siti Pembimbing, M.T.')
        ->assertSee('Algoritma')
        ->assertSee('Basis Data');

    // Filter tahun akademik pada Cetak KRS
    $this->actingAs($studentUser)->get(route('mahasiswa.krs.cetak', ['tahun' => '2025/2026 Ganjil']))
        ->assertOk()
        ->assertSee('Algoritma')
        ->assertDontSee('Basis Data');

    // Halaman Cetak Nilai menampilkan KHS, nilai, IPK, dan Dosen PA
    $this->actingAs($studentUser)->get(route('mahasiswa.nilai.cetak'))
        ->assertOk()
        ->assertSee('Kartu Hasil Studi (KHS)')
        ->assertSee('Algoritma')
        ->assertSee('87.55')
        ->assertSee('4.00')
        ->assertSee('Dr. Siti Pembimbing, M.T.');
});

test('admin can monitor student grades in read only mode', function () {
    ['admin' => $admin, 'lecturer' => $lecturer, 'student' => $student, 'studentUser' => $studentUser, 'program' => $program] = featureSetup();

    $course = Course::create(['code' => 'IF301', 'name' => 'Rekayasa Perangkat Lunak', 'sks' => 3, 'semester' => 5, 'study_program_id' => $program->id]);
    $class = CourseClass::create([
        'course_id' => $course->id,
        'lecturer_id' => $lecturer->id,
        'study_program_id' => $program->id,
        'name' => 'A',
        'academic_year' => '2025/2026 Genap',
        'capacity' => 30,
    ]);

    $approvedEnrollment = Enrollment::create([
        'student_id' => $student->id,
        'class_id' => $class->id,
        'status' => 'Approved',
        'academic_year' => '2025/2026 Genap',
    ]);

    Grade::create([
        'enrollment_id' => $approvedEnrollment->id,
        'course_id' => $course->id,
        'assignment_score' => 80,
        'mid_score' => 82,
        'final_score' => 84,
        'final_grade' => 82.10,
        'grade_letter' => 'A-',
    ]);

    // Non-admin ditolak
    $this->actingAs($studentUser)->get(route('admin.grades.index'))->assertForbidden();

    // Admin dapat memantau nilai secara read-only
    $this->actingAs($admin)->get(route('admin.grades.index'))
        ->assertOk()
        ->assertSee('Monitoring Nilai Mahasiswa')
        ->assertSee('Mode Read-Only')
        ->assertSee('Raka Pratama')
        ->assertSee('Rekayasa Perangkat Lunak')
        ->assertSee('82.10')
        ->assertSee('A-');

    // Filter huruf mutu yang tidak ada
    $this->actingAs($admin)->get(route('admin.grades.index', ['grade_letter' => 'E']))
        ->assertOk()
        ->assertDontSee('Rekayasa Perangkat Lunak');

    // Route write untuk admin grades tidak tersedia (read-only)
    $this->actingAs($admin)->post('/admin/grades', [])->assertMethodNotAllowed();
});
