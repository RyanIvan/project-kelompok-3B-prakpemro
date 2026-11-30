<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\Enrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    private function lecturerId(Request $request): int
    {
        $lecturer = $request->user()->lecturer;
        abort_unless($lecturer, 403, 'Profil dosen tidak ditemukan.');
        return (int) $lecturer->id;
    }

    public function index(Request $request): View
    {
        $lecturerId = $this->lecturerId($request);
        $classes = CourseClass::with(['course', 'studyProgram'])
            ->where('lecturer_id', $lecturerId)
            ->withCount(['enrollments as approved_count' => fn ($q) => $q->where('status', 'Approved')])
            ->latest()
            ->get();

        return view('dosen.attendance.index', compact('classes'));
    }

    public function show(Request $request, CourseClass $courseClass): View
    {
        $this->authorizeClass($request, $courseClass);
        $courseClass->load(['course', 'studyProgram']);

        $enrollments = $courseClass->enrollments()
            ->where('status', 'Approved')
            ->with(['student.user', 'student.studyProgram'])
            ->orderBy('student_id')
            ->get();

        $meetingNumber = (int) $request->query('pertemuan', 1);
        abort_unless($meetingNumber >= 1 && $meetingNumber <= 16, 404);

        $attendanceByEnrollment = DB::table('attendances')
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->where('meeting_number', $meetingNumber)
            ->get()
            ->keyBy('enrollment_id');

        $meetings = DB::table('attendances')
            ->join('enrollments', 'enrollments.id', '=', 'attendances.enrollment_id')
            ->where('enrollments.class_id', $courseClass->id)
            ->where('enrollments.status', 'Approved')
            ->select('attendances.meeting_number', 'attendances.meeting_date')
            ->groupBy('attendances.meeting_number', 'attendances.meeting_date')
            ->orderBy('attendances.meeting_number')
            ->get();

        return view('dosen.attendance.show', compact(
            'courseClass', 'enrollments', 'meetingNumber', 'attendanceByEnrollment', 'meetings'
        ));
    }

    public function store(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $this->authorizeClass($request, $courseClass);

        $data = $request->validate([
            'meeting_number' => ['required', 'integer', 'min:1', 'max:16'],
            'meeting_date' => ['required', 'date'],
            'attendances' => ['required', 'array'],
            'attendances.*' => ['required', 'in:Hadir,Izin,Sakit,Alfa'],
        ]);

        $approvedIds = $courseClass->enrollments()
            ->where('status', 'Approved')
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();

        $submittedIds = array_map('strval', array_keys($data['attendances']));
        abort_unless(count(array_diff($submittedIds, $approvedIds)) === 0, 403, 'Data mahasiswa tidak sesuai dengan kelas ini.');

        DB::transaction(function () use ($data, $courseClass) {
            foreach ($data['attendances'] as $enrollmentId => $status) {
                DB::table('attendances')->updateOrInsert(
                    ['enrollment_id' => $enrollmentId, 'meeting_number' => $data['meeting_number']],
                    [
                        'meeting_date' => $data['meeting_date'],
                        'status' => $status,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        });

        return redirect()
            ->route('dosen.attendance.show', [$courseClass, 'pertemuan' => $data['meeting_number']])
            ->with('success', 'Presensi pertemuan '.$data['meeting_number'].' berhasil disimpan.');
    }

    private function authorizeClass(Request $request, CourseClass $courseClass): void
    {
        abort_unless($courseClass->lecturer_id === $this->lecturerId($request), 403, 'Anda tidak memiliki akses ke kelas ini.');
    }
}
