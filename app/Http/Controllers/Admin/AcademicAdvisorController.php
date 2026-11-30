<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lecturer;
use App\Models\Student;
use App\Models\StudyProgram;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AcademicAdvisorController extends Controller
{
    public function index(Request $request)
    {
        $students = Student::with(['user', 'studyProgram', 'academicAdvisor.user'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = '%'.$request->string('q').'%';
                $query->where(function ($q) use ($keyword) {
                    $q->where('nim', 'like', $keyword)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $keyword)->orWhere('email', 'like', $keyword));
                });
            })
            ->when($request->filled('study_program_id'), fn ($q) => $q->where('study_program_id', $request->integer('study_program_id')))
            ->when($request->filled('batch'), fn ($q) => $q->where('batch', $request->integer('batch')))
            ->when($request->filled('advisor_id'), function ($query) use ($request) {
                $advisor = $request->input('advisor_id');
                if ($advisor === 'unassigned') {
                    $query->whereNull('academic_advisor_id');
                } elseif ($advisor === 'assigned') {
                    $query->whereNotNull('academic_advisor_id');
                } else {
                    $query->where('academic_advisor_id', (int) $advisor);
                }
            })
            ->orderBy('nim')
            ->paginate(15)
            ->withQueryString();

        $lecturers = Lecturer::with('user')
            ->withCount('advisedStudents')
            ->get()
            ->sortBy(fn ($l) => $l->user?->name ?? '')
            ->values();

        $lecturerOptions = $lecturers->mapWithKeys(fn ($l) => [
            $l->id => ($l->user?->name ?? '-').' ('.$l->nip.')',
        ]);

        $advisorFilterOptions = collect([
            'unassigned' => '— Belum Punya Dosen PA —',
            'assigned' => '— Sudah Punya Dosen PA —',
        ])->union($lecturerOptions);

        $batches = Student::select('batch')->distinct()->orderByDesc('batch')->pluck('batch');

        return view('admin.advisors.index', [
            'students' => $students,
            'lecturers' => $lecturers,
            'lecturerOptions' => $lecturerOptions,
            'advisorFilterOptions' => $advisorFilterOptions,
            'programs' => StudyProgram::orderBy('name')->get(),
            'batches' => $batches,
            'stats' => [
                'total' => Student::count(),
                'assigned' => Student::whereNotNull('academic_advisor_id')->count(),
                'unassigned' => Student::whereNull('academic_advisor_id')->count(),
            ],
        ]);
    }

    public function updateStudent(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'academic_advisor_id' => ['nullable', 'integer', 'exists:lecturers,id'],
        ]);

        $advisorId = ($data['academic_advisor_id'] ?? null) ?: null;
        $student->update(['academic_advisor_id' => $advisorId]);

        $advisorName = $advisorId ? Lecturer::with('user')->find($advisorId)?->user?->name : null;
        $message = $advisorName
            ? "Dosen Pembimbing Akademik {$student->user->name} ditetapkan ke {$advisorName}."
            : "Dosen Pembimbing Akademik {$student->user->name} dikosongkan.";

        return back()->with('success', $message);
    }

    public function bulkAssign(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
            'academic_advisor_id' => ['nullable', 'integer', 'exists:lecturers,id'],
        ], [
            'student_ids.required' => 'Pilih minimal satu mahasiswa terlebih dahulu.',
            'student_ids.min' => 'Pilih minimal satu mahasiswa terlebih dahulu.',
        ]);

        $advisorId = ($data['academic_advisor_id'] ?? null) ?: null;
        $updated = Student::whereIn('id', $data['student_ids'])->update([
            'academic_advisor_id' => $advisorId,
        ]);

        $advisorName = $advisorId ? Lecturer::with('user')->find($advisorId)?->user?->name : null;
        $message = $advisorName
            ? "{$updated} mahasiswa berhasil ditetapkan ke Dosen PA {$advisorName}."
            : "Dosen PA untuk {$updated} mahasiswa berhasil dikosongkan.";

        return back()->with('success', $message);
    }
}
