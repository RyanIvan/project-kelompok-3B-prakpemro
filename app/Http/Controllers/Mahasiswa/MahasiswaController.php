<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class MahasiswaController extends Controller
{
    private const APPROVED_STATUSES = [
        'approved', 'active', 'aktif', 'validated', 'disetujui'
    ];

    private const HISTORY_STATUSES = [
        'approved', 'active', 'aktif', 'validated',
        'disetujui', 'inactive', 'nonaktif', 'non-aktif'
    ];

    // Mengambil identitas mahasiswa yang sedang login
    private function student(): object
    {
        abort_unless(
            Auth::user()?->role === 'mahasiswa',
            403,
            'Halaman ini hanya untuk mahasiswa.'
        );

        $student = DB::table('students as s')
            ->leftJoin('lecturers as pa', 'pa.id', '=', 's.academic_advisor_id')
            ->leftJoin('users as pa_user', 'pa_user.id', '=', 'pa.user_id')
            ->leftJoin('study_programs as sp', 'sp.id', '=', 's.study_program_id')
            ->leftJoin('departments as dept', 'dept.id', '=', 'sp.department_id')
            ->leftJoin('faculties as fac', 'fac.id', '=', 'dept.faculty_id')
            ->where('s.user_id', Auth::id())
            ->select(
                's.*',
                'pa_user.name as advisor_name',
                'pa.nip as advisor_nip',
                'sp.name as program_name',
                'sp.degree as program_degree',
                'dept.name as department_name',
                'fac.name as faculty_name'
            )
            ->first();

        abort_unless(
            $student,
            403,
            'Akun ini tidak terdaftar sebagai mahasiswa.'
        );

        return $student;
    }

    // Mengambil riwayat KRS mahasiswa
    private function myEnrollments(int $studentId)
    {
        return DB::table('enrollments as e')
            ->join('classes as c', 'c.id', '=', 'e.class_id')
            ->join('courses as co', 'co.id', '=', 'c.course_id')
            ->leftJoin('lecturers as l', 'l.id', '=', 'c.lecturer_id')
            ->leftJoin('users as u', 'u.id', '=', 'l.user_id')
            ->where('e.student_id', $studentId)
            ->select(
                'e.id as enrollment_id',
                'e.status',
                'e.created_at as enrolled_at',
                'c.id as class_id',
                'c.name as class_name',
                'c.academic_year',
                'c.capacity',
                'co.id as course_id',
                'co.code as course_code',
                'co.name as course_name',
                'co.sks',
                'co.semester',
                'u.name as lecturer_name'
            );
    }

    // 1. DASHBOARD
    public function dashboard(): View
    {
        $student = $this->student();

        $enrollments = $this->myEnrollments($student->id)
            ->orderByDesc('e.created_at')
            ->get();

        $approved = $enrollments->filter(
            fn ($item) => in_array(
                strtolower((string) $item->status),
                self::APPROVED_STATUSES,
                true
            )
        );

        return view('mahasiswa.dashboard', [
            'student' => $student,
            'recent' => $enrollments->take(5),
            'totalApplied' => $enrollments->count(),
            'totalApproved' => $approved->count(),
            'totalPending' => $enrollments->filter(
                fn ($item) => strtolower((string) $item->status) === 'pending'
            )->count(),
            'totalSks' => $approved->sum('sks'),
        ]);
    }

    // 2. DAFTAR MATA KULIAH
    public function katalog(): View
    {
        $student = $this->student();

        $classes = DB::table('classes as c')
            ->join('courses as co', 'co.id', '=', 'c.course_id')
            ->leftJoin('lecturers as l', 'l.id', '=', 'c.lecturer_id')
            ->leftJoin('users as u', 'u.id', '=', 'l.user_id')
            ->leftJoin('enrollments as e', function ($join) use ($student) {
                $join->on('e.class_id', '=', 'c.id')
                     ->where('e.student_id', '=', $student->id);
            })
            ->select(
                'c.id as class_id',
                'c.academic_year',
                'c.capacity',
                'co.code as course_code',
                'co.name as course_name',
                'co.sks',
                'co.semester',
                'u.name as lecturer_name',
                'e.id as my_enrollment_id',
                'e.status as my_status',
                DB::raw("(select count(*) from enrollments x where x.class_id = c.id and x.status != 'Rejected') as filled")
            )
            ->orderByDesc('c.academic_year')
            ->orderBy('co.name')
            ->get();

        return view('mahasiswa.katalog', compact('student', 'classes'));
    }

    // 3. MENGAMBIL MATA KULIAH
    public function ambil(Request $request): RedirectResponse
    {
        $student = $this->student();

        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
        ]);

        // Mahasiswa nonaktif tidak dapat mengajukan KRS
        if (strtolower((string) ($student->status ?? '')) !== 'aktif') {
            throw ValidationException::withMessages([
                'class_id' => 'Status mahasiswa tidak aktif. Hubungi admin.',
            ]);
        }

        DB::transaction(function () use ($student, $validated): void {

            $class = DB::table('classes')
                ->where('id', $validated['class_id'])
                ->first();

            if (!$class) {
                throw ValidationException::withMessages([
                    'class_id' => 'Kelas tidak ditemukan.',
                ]);
            }

            // Mencegah kelas yang sama diambil dua kali
            $sameClass = DB::table('enrollments')
                ->where('student_id', $student->id)
                ->where('class_id', $class->id)
                ->exists();

            if ($sameClass) {
                throw ValidationException::withMessages([
                    'class_id' => 'Kelas ini sudah pernah kamu ajukan.',
                ]);
            }

            // Mencegah dua kelas untuk mata kuliah dan tahun yang sama
            $sameCourse = DB::table('enrollments as e')
                ->join('classes as c', 'c.id', '=', 'e.class_id')
                ->where('e.student_id', $student->id)
                ->where('c.course_id', $class->course_id)
                ->where('c.academic_year', $class->academic_year)
                ->exists();

            if ($sameCourse) {
                throw ValidationException::withMessages([
                    'class_id' => 'Mata kuliah ini sudah diajukan pada tahun akademik yang sama.',
                ]);
            }

            // Validasi tahun akademik
            if (blank($class->academic_year)) {
                throw ValidationException::withMessages([
                    'class_id' => 'Tahun akademik kelas belum ditentukan.',
                ]);
            }

            // Kelas yang sudah penuh tidak bisa diambil (pengajuan ditolak tidak dihitung)
            $terisi = DB::table('enrollments')
                ->where('class_id', $class->id)
                ->where('status', '!=', 'Rejected')
                ->count();

            if ($class->capacity !== null && $terisi >= $class->capacity) {
                throw ValidationException::withMessages([
                    'class_id' => 'Kelas ini sudah penuh.',
                ]);
            }

            // Simpan pengajuan ke database
            DB::table('enrollments')->insert([
                'student_id' => $student->id,
                'class_id' => $class->id,
                'academic_year' => $class->academic_year,
                'status' => 'Pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()
            ->route('mahasiswa.krs')
            ->with(
                'success',
                'Mata kuliah berhasil diajukan. Menunggu validasi dosen.'
            );
    }

    // 4. KRS MAHASISWA
    public function krs(): View
    {
        $student = $this->student();

        $enrollments = $this->myEnrollments($student->id)
            ->orderByDesc('e.created_at')
            ->get();

        return view('mahasiswa.krs', compact('student', 'enrollments'));
    }

    // 4b. CETAK KRS MAHASISWA
    public function cetakKrs(Request $request): View
    {
        $student = $this->student();
        $selectedYear = $request->query('tahun');

        $allEnrollments = $this->myEnrollments($student->id)
            ->orderByDesc('c.academic_year')
            ->orderBy('co.semester')
            ->orderBy('co.code')
            ->get();

        $academicYears = $allEnrollments->pluck('academic_year')->filter()->unique()->values();

        $enrollments = $selectedYear
            ? $allEnrollments->where('academic_year', $selectedYear)->values()
            : $allEnrollments;

        $approved = $enrollments->filter(
            fn ($item) => in_array(strtolower((string) $item->status), self::APPROVED_STATUSES, true)
        );

        return view('mahasiswa.krs-print', [
            'student' => $student,
            'enrollments' => $enrollments,
            'academicYears' => $academicYears,
            'selectedYear' => $selectedYear,
            'totalSksSubmitted' => $enrollments->sum('sks'),
            'totalSksApproved' => $approved->sum('sks'),
            'printedAt' => now(),
        ]);
    }

    // 5. JADWAL KULIAH
    public function jadwal(): View
    {
        $student = $this->student();

        $schedules = DB::table('enrollments as e')
            ->join('classes as c', 'c.id', '=', 'e.class_id')
            ->join('courses as co', 'co.id', '=', 'c.course_id')
            ->join('schedules as s', 's.class_id', '=', 'c.id')
            ->leftJoin('rooms as r', 'r.id', '=', 's.room_id')
            ->where('e.student_id', $student->id)
            ->where('e.status', 'Approved')
            ->select(
                'co.code as course_code',
                'co.name as course_name',
                'c.academic_year',
                's.day',
                's.start_time',
                's.end_time',
                'r.code as room_code',
                'r.name as room_name'
            )
            ->orderByRaw("CASE s.day WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 ELSE 7 END")
            ->orderBy('s.start_time')
            ->get();

        return view('mahasiswa.jadwal', compact('student', 'schedules'));
    }

    // 6. NILAI MAHASISWA
    public function nilai(): View
    {
        $student = $this->student();
        $summary = $this->gradeSummary($student->id);

        return view('mahasiswa.nilai', [
            'student' => $student,
            'grades' => $summary['grades'],
            'ipk' => $summary['ipk'],
            'totalSks' => $summary['totalSks'],
        ]);
    }

    // 6b. CETAK NILAI / KHS MAHASISWA
    public function cetakNilai(Request $request): View
    {
        $student = $this->student();
        $selectedYear = $request->query('tahun');
        $allSummary = $this->gradeSummary($student->id);
        $academicYears = $allSummary['grades']->pluck('academic_year')->filter()->unique()->values();

        $summary = $selectedYear
            ? $this->gradeSummary($student->id, $selectedYear)
            : $allSummary;

        return view('mahasiswa.nilai-print', [
            'student' => $student,
            'grades' => $summary['grades'],
            'ipk' => $summary['ipk'],
            'totalSks' => $summary['totalSks'],
            'totalCourseSks' => $summary['totalCourseSks'],
            'totalMutu' => $summary['totalMutu'],
            'academicYears' => $academicYears,
            'selectedYear' => $selectedYear,
            'printedAt' => now(),
        ]);
    }

    /**
     * Ambil daftar nilai dan hitung IPK/total SKS mahasiswa (opsional filter tahun akademik).
     */
    private function gradeSummary(int $studentId, ?string $academicYear = null): array
    {
        $points = ['A' => 4.0, 'A-' => 3.75, 'B+' => 3.5, 'B' => 3.0, 'C+' => 2.5, 'C' => 2.0, 'D' => 1.0, 'E' => 0.0];

        $grades = DB::table('enrollments as e')
            ->join('classes as c', 'c.id', '=', 'e.class_id')
            ->join('courses as co', 'co.id', '=', 'c.course_id')
            ->leftJoin('lecturers as l', 'l.id', '=', 'c.lecturer_id')
            ->leftJoin('users as u', 'u.id', '=', 'l.user_id')
            ->leftJoin('grades as g', 'g.enrollment_id', '=', 'e.id')
            ->where('e.student_id', $studentId)
            ->where('e.status', 'Approved')
            ->when($academicYear, fn ($q) => $q->where('c.academic_year', $academicYear))
            ->select(
                'co.code as course_code',
                'co.name as course_name',
                'co.semester',
                'c.name as class_name',
                'c.academic_year',
                'co.sks',
                'u.name as lecturer_name',
                'g.assignment_score',
                'g.mid_score',
                'g.final_score',
                'g.final_grade',
                'g.grade_letter'
            )
            ->orderByDesc('c.academic_year')
            ->orderBy('co.semester')
            ->orderBy('co.name')
            ->get()
            ->map(function ($row) use ($points) {
                $bobot = $row->grade_letter !== null && isset($points[$row->grade_letter])
                    ? $points[$row->grade_letter]
                    : null;
                $row->grade_point = $bobot;
                $row->quality_points = $bobot !== null ? round($bobot * $row->sks, 2) : null;

                return $row;
            });

        $graded = $grades->filter(fn ($g) => $g->grade_point !== null);
        $totalSks = $graded->sum('sks');
        $totalMutu = round($graded->sum('quality_points'), 2);
        $ipk = $totalSks > 0 ? round($totalMutu / $totalSks, 2) : null;

        return [
            'grades' => $grades,
            'totalSks' => $totalSks,
            'totalCourseSks' => $grades->sum('sks'),
            'totalMutu' => $totalMutu,
            'ipk' => $ipk,
        ];
    }

    // 7. PRESENSI MAHASISWA - filter rekap berdasarkan mata kuliah
    public function presensi(Request $request): View
    {
        $student = $this->student();
        $presensiAvailable = Schema::hasTable('attendances');

        // Daftar mata kuliah yang KRS-nya telah disetujui mahasiswa.
        $courses = DB::table('enrollments as e')
            ->join('classes as c', 'c.id', '=', 'e.class_id')
            ->join('courses as co', 'co.id', '=', 'c.course_id')
            ->where('e.student_id', $student->id)
            ->where('e.status', 'Approved')
            ->select('co.id', 'co.code', 'co.name', 'c.academic_year')
            ->distinct()
            ->orderBy('co.name')
            ->get();

        $selectedCourseId = $request->query('mata_kuliah');
        if ($selectedCourseId !== null && !$courses->contains(fn ($course) => (int) $course->id === (int) $selectedCourseId)) {
            abort(404, 'Mata kuliah tidak ditemukan pada KRS Anda.');
        }

        // Default: tampilkan mata kuliah pertama agar rekap tidak tercampur.
        if ($selectedCourseId === null && $courses->isNotEmpty()) {
            $selectedCourseId = (string) $courses->first()->id;
        }

        $summary = ['total' => 0, 'Hadir' => 0, 'Sakit' => 0, 'Izin' => 0, 'Alfa' => 0];
        $selectedCourse = $courses->firstWhere('id', (int) $selectedCourseId);
        $presensiCount = 0;
        $percentage = 0;
        $meetingDetails = collect(range(1, 16))->map(fn ($meeting) => (object) [
            'meeting_number' => $meeting,
            'meeting_date' => null,
            'status' => 'Belum diisi',
        ]);

        if ($presensiAvailable && $selectedCourseId !== null) {
            $rows = DB::table('enrollments as e')
                ->join('classes as c', 'c.id', '=', 'e.class_id')
                ->join('attendances as a', 'a.enrollment_id', '=', 'e.id')
                ->where('e.student_id', $student->id)
                ->where('e.status', 'Approved')
                ->where('c.course_id', $selectedCourseId)
                ->select('a.meeting_number', 'a.meeting_date', 'a.status')
                ->get();

            $savedMeetings = $rows->keyBy('meeting_number');
            $meetingDetails = collect(range(1, 16))->map(function ($meeting) use ($savedMeetings) {
                $saved = $savedMeetings->get($meeting);

                return (object) [
                    'meeting_number' => $meeting,
                    'meeting_date' => $saved?->meeting_date,
                    'status' => $saved?->status ?? 'Belum diisi',
                ];
            });

            $summary['total'] = $rows->count();
            foreach (['Hadir', 'Sakit', 'Izin', 'Alfa'] as $status) {
                $summary[$status] = $rows->where('status', $status)->count();
            }
            $presensiCount = $summary['total'];
            $percentage = $presensiCount > 0
                ? round(($summary['Hadir'] / $presensiCount) * 100, 1)
                : 0;
        }

        return view('mahasiswa.presensi', compact(
            'student', 'courses', 'selectedCourseId', 'selectedCourse',
            'summary', 'presensiAvailable', 'presensiCount', 'percentage', 'meetingDetails'
        ));
    }

}
