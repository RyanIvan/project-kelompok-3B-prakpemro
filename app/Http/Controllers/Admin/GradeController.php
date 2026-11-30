<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\StudyProgram;
use Illuminate\Http\Request;

/**
 * Monitoring Nilai untuk admin (read-only).
 * Input dan perubahan nilai hanya dilakukan oleh dosen pengampu kelas.
 */
class GradeController extends Controller
{
    public function index(Request $request)
    {
        $enrollments = Enrollment::with([
            'student.user',
            'student.studyProgram',
            'courseClass.course',
            'courseClass.lecturer.user',
            'grade',
        ])
            ->where('status', 'Approved')
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = '%'.$request->string('q').'%';
                $query->where(function ($sub) use ($keyword) {
                    $sub->whereHas('student', function ($s) use ($keyword) {
                        $s->where('nim', 'like', $keyword)
                            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $keyword));
                    })->orWhereHas('courseClass.course', function ($c) use ($keyword) {
                        $c->where('name', 'like', $keyword)->orWhere('code', 'like', $keyword);
                    });
                });
            })
            ->when($request->filled('academic_year'), fn ($q) => $q->where('academic_year', $request->input('academic_year')))
            ->when($request->filled('study_program_id'), function ($q) use ($request) {
                $q->whereHas('student', fn ($s) => $s->where('study_program_id', $request->integer('study_program_id')));
            })
            ->when($request->filled('grade_status'), function ($q) use ($request) {
                if ($request->input('grade_status') === 'graded') {
                    $q->whereHas('grade', fn ($g) => $g->whereNotNull('final_grade'));
                } elseif ($request->input('grade_status') === 'ungraded') {
                    $q->whereDoesntHave('grade', fn ($g) => $g->whereNotNull('final_grade'));
                }
            })
            ->when($request->filled('grade_letter'), function ($q) use ($request) {
                $q->whereHas('grade', fn ($g) => $g->where('grade_letter', $request->input('grade_letter')));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $totalApproved = Enrollment::where('status', 'Approved')->count();
        $gradedCount = Enrollment::where('status', 'Approved')
            ->whereHas('grade', fn ($g) => $g->whereNotNull('final_grade'))
            ->count();
        $averageScore = Grade::whereHas('enrollment', fn ($q) => $q->where('status', 'Approved'))
            ->whereNotNull('final_grade')
            ->avg('final_grade');

        return view('admin.grades.index', [
            'enrollments' => $enrollments,
            'stats' => [
                'total' => $totalApproved,
                'graded' => $gradedCount,
                'ungraded' => max(0, $totalApproved - $gradedCount),
                'average' => $averageScore !== null ? round((float) $averageScore, 2) : null,
            ],
            'academicYears' => CourseClass::select('academic_year')->distinct()->orderByDesc('academic_year')->pluck('academic_year'),
            'programs' => StudyProgram::orderBy('name')->get(),
            'gradeLetters' => ['A', 'A-', 'B+', 'B', 'C+', 'C', 'D', 'E'],
        ]);
    }
}
