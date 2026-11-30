@extends('layouts.admin')
@section('title', 'Monitoring Nilai')

@section('content')
    <x-admin.page-header title="Monitoring Nilai Mahasiswa"
                         subtitle="Pantau progres dan hasil penilaian seluruh mahasiswa (hanya baca). Input dan ubah nilai dilakukan oleh dosen pengampu.">
        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-gray-100 text-gray-700 text-xs font-semibold">
            <i class="fa-solid fa-eye"></i> Mode Read-Only
        </span>
    </x-admin.page-header>

    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        <div class="bg-white border border-gray-100 rounded-xl p-4 shadow-sm">
            <p class="text-xs uppercase text-gray-500 font-semibold">Total Peserta KRS Disetujui</p>
            <p class="text-2xl font-bold text-gray-900">{{ $stats['total'] }}</p>
        </div>
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4">
            <p class="text-xs uppercase text-emerald-700 font-semibold">Sudah Dinilai</p>
            <p class="text-2xl font-bold text-emerald-800">{{ $stats['graded'] }}</p>
        </div>
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
            <p class="text-xs uppercase text-amber-700 font-semibold">Belum Dinilai</p>
            <p class="text-2xl font-bold text-amber-800">{{ $stats['ungraded'] }}</p>
        </div>
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">
            <p class="text-xs uppercase text-blue-700 font-semibold">Rata-rata Nilai Akhir</p>
            <p class="text-2xl font-bold text-blue-900">{{ $stats['average'] !== null ? number_format($stats['average'], 2) : '-' }}</p>
        </div>
    </div>

    <x-admin.filter-bar :action="route('admin.grades.index')">
        <div class="w-56">
            <x-admin.input name="q" label="Cari Mahasiswa / MK" :value="request('q')" placeholder="Nama / NIM / Kode MK" />
        </div>
        <div class="w-48">
            <x-admin.select name="study_program_id" label="Program Studi" :options="$programs->pluck('full_name', 'id')"
                            :value="request('study_program_id')" placeholder="Semua" />
        </div>
        <div class="w-44">
            <x-admin.select name="academic_year" label="Tahun Ajaran" :options="$academicYears->combine($academicYears)"
                            :value="request('academic_year')" placeholder="Semua" />
        </div>
        <div class="w-40">
            <x-admin.select name="grade_status" label="Status Nilai" :options="['graded' => 'Sudah Dinilai', 'ungraded' => 'Belum Dinilai']"
                            :value="request('grade_status')" placeholder="Semua" />
        </div>
        <div class="w-32">
            <x-admin.select name="grade_letter" label="Huruf Mutu" :options="array_combine($gradeLetters, $gradeLetters)"
                            :value="request('grade_letter')" placeholder="Semua" />
        </div>
    </x-admin.filter-bar>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs text-gray-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Mahasiswa</th>
                    <th>Mata Kuliah</th>
                    <th>Kelas & Tahun</th>
                    <th>Dosen Pengampu</th>
                    <th class="text-center">Tugas</th>
                    <th class="text-center">UTS</th>
                    <th class="text-center">UAS</th>
                    <th class="text-center">Nilai Akhir</th>
                    <th class="px-4 text-center">Huruf</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($enrollments as $enrollment)
                    @php
                        $grade = $enrollment->grade;
                        $letter = $grade?->grade_letter;
                        $letterClass = match (true) {
                            in_array($letter, ['A', 'A-'], true) => 'bg-emerald-100 text-emerald-700',
                            in_array($letter, ['B+', 'B'], true) => 'bg-blue-100 text-blue-700',
                            in_array($letter, ['C+', 'C'], true) => 'bg-amber-100 text-amber-700',
                            in_array($letter, ['D', 'E'], true) => 'bg-red-100 text-red-700',
                            default => 'bg-gray-100 text-gray-500',
                        };
                    @endphp
                    <tr class="border-t hover:bg-gray-50/70">
                        <td class="px-4 py-3">
                            <p class="font-medium text-gray-900">{{ $enrollment->student?->user?->name ?? '-' }}</p>
                            <p class="text-xs font-mono text-gray-500">{{ $enrollment->student?->nim ?? '-' }}</p>
                        </td>
                        <td>
                            <p class="font-medium text-gray-800">{{ $enrollment->courseClass?->course?->name ?? '-' }}</p>
                            <p class="text-xs font-mono text-gray-400">
                                {{ $enrollment->courseClass?->course?->code ?? '-' }} &bull; {{ $enrollment->courseClass?->course?->sks ?? 0 }} SKS
                            </p>
                        </td>
                        <td class="text-xs text-gray-600">
                            <span class="font-semibold text-gray-800">Kelas {{ $enrollment->courseClass?->name ?? '-' }}</span><br>
                            {{ $enrollment->academic_year }}
                        </td>
                        <td class="text-gray-700">{{ $enrollment->courseClass?->lecturer?->user?->name ?? '-' }}</td>
                        <td class="text-center">{{ $grade?->assignment_score !== null ? number_format((float) $grade->assignment_score, 2) : '-' }}</td>
                        <td class="text-center">{{ $grade?->mid_score !== null ? number_format((float) $grade->mid_score, 2) : '-' }}</td>
                        <td class="text-center">{{ $grade?->final_score !== null ? number_format((float) $grade->final_score, 2) : '-' }}</td>
                        <td class="text-center font-semibold text-gray-900">
                            {{ $grade?->final_grade !== null ? number_format((float) $grade->final_grade, 2) : '-' }}
                        </td>
                        <td class="px-4 text-center">
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $letterClass }}">
                                {{ $letter ?? 'Belum Dinilai' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-8 text-center text-gray-400">Belum ada data nilai mahasiswa.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $enrollments->links() }}</div>
    <p class="text-xs text-gray-500 mt-3">Bobot penilaian: Tugas 30% + UTS 35% + UAS 35%. Halaman ini bersifat read-only bagi admin.</p>
@endsection
