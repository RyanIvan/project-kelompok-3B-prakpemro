@extends('layouts.print')
@section('title', 'Cetak Nilai')
@section('back_url', route('mahasiswa.nilai'))
@section('doc_title', 'Kartu Hasil Studi (KHS)')
@section('doc_subtitle', $student->faculty_name ? ($student->faculty_name . ' — ' . ($student->department_name ?? '')) : 'Laporan Hasil Studi Mahasiswa')

@section('toolbar_filters')
    @if ($academicYears->isNotEmpty())
        <form method="GET" action="{{ route('mahasiswa.nilai.cetak') }}" class="flex items-center gap-2">
            <select name="tahun" onchange="this.form.submit()"
                    class="text-sm border border-gray-300 rounded-lg px-3 py-2 bg-white focus:ring-2 focus:ring-blue-600 focus:outline-none">
                <option value="">Semua Tahun Akademik (Transkrip)</option>
                @foreach ($academicYears as $year)
                    <option value="{{ $year }}" @selected($selectedYear === $year)>{{ $year }}</option>
                @endforeach
            </select>
        </form>
    @endif
@endsection

@section('content')
    @php
        $prodiLabel = ($student->program_degree && $student->program_name)
            ? $student->program_degree.' '.$student->program_name
            : ($student->study_program ?? '-');
    @endphp

    <!-- Identitas Mahasiswa -->
    <section class="grid sm:grid-cols-2 gap-x-8 gap-y-2 text-sm mb-6 bg-gray-50 border border-gray-200 rounded-lg p-4">
        <div class="flex justify-between gap-4 border-b border-gray-200 pb-1.5">
            <span class="text-gray-500">Nama Mahasiswa</span>
            <span class="font-semibold text-right">{{ auth()->user()->name }}</span>
        </div>
        <div class="flex justify-between gap-4 border-b border-gray-200 pb-1.5">
            <span class="text-gray-500">NIM</span>
            <span class="font-mono font-semibold text-right">{{ $student->nim }}</span>
        </div>
        <div class="flex justify-between gap-4 border-b border-gray-200 pb-1.5">
            <span class="text-gray-500">Program Studi</span>
            <span class="font-medium text-right">{{ $prodiLabel }}</span>
        </div>
        <div class="flex justify-between gap-4 border-b border-gray-200 pb-1.5">
            <span class="text-gray-500">Angkatan</span>
            <span class="font-medium text-right">{{ $student->batch }}</span>
        </div>
        <div class="flex justify-between gap-4">
            <span class="text-gray-500">Dosen Pembimbing Akademik</span>
            <span class="font-medium text-right">{{ $student->advisor_name ?? 'Belum ditentukan' }}</span>
        </div>
        <div class="flex justify-between gap-4">
            <span class="text-gray-500">Periode</span>
            <span class="font-medium text-right">{{ $selectedYear ?: 'Kumulatif (Semua Semester)' }}</span>
        </div>
    </section>

    <!-- Tabel Nilai -->
    <table class="w-full text-xs sm:text-sm border-collapse border border-gray-300 mb-6">
        <thead>
            <tr class="bg-gray-100 text-left text-xs uppercase text-gray-700">
                <th class="border border-gray-300 px-2.5 py-2 text-center w-9">No</th>
                <th class="border border-gray-300 px-2.5 py-2">Kode</th>
                <th class="border border-gray-300 px-2.5 py-2">Mata Kuliah</th>
                <th class="border border-gray-300 px-2.5 py-2">Tahun Akademik</th>
                <th class="border border-gray-300 px-2.5 py-2 text-center">SKS</th>
                <th class="border border-gray-300 px-2.5 py-2 text-center">Tugas</th>
                <th class="border border-gray-300 px-2.5 py-2 text-center">UTS</th>
                <th class="border border-gray-300 px-2.5 py-2 text-center">UAS</th>
                <th class="border border-gray-300 px-2.5 py-2 text-center">Akhir</th>
                <th class="border border-gray-300 px-2.5 py-2 text-center">Huruf</th>
                <th class="border border-gray-300 px-2.5 py-2 text-center">Mutu</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($grades as $item)
                <tr>
                    <td class="border border-gray-300 px-2.5 py-2 text-center">{{ $loop->iteration }}</td>
                    <td class="border border-gray-300 px-2.5 py-2 font-mono">{{ $item->course_code }}</td>
                    <td class="border border-gray-300 px-2.5 py-2 font-medium">{{ $item->course_name }}</td>
                    <td class="border border-gray-300 px-2.5 py-2 text-xs">{{ $item->academic_year }}</td>
                    <td class="border border-gray-300 px-2.5 py-2 text-center">{{ $item->sks }}</td>
                    <td class="border border-gray-300 px-2.5 py-2 text-center">{{ $item->assignment_score !== null ? number_format((float) $item->assignment_score, 2) : '-' }}</td>
                    <td class="border border-gray-300 px-2.5 py-2 text-center">{{ $item->mid_score !== null ? number_format((float) $item->mid_score, 2) : '-' }}</td>
                    <td class="border border-gray-300 px-2.5 py-2 text-center">{{ $item->final_score !== null ? number_format((float) $item->final_score, 2) : '-' }}</td>
                    <td class="border border-gray-300 px-2.5 py-2 text-center font-semibold">{{ $item->final_grade !== null ? number_format((float) $item->final_grade, 2) : '-' }}</td>
                    <td class="border border-gray-300 px-2.5 py-2 text-center font-bold">{{ $item->grade_letter ?? '-' }}</td>
                    <td class="border border-gray-300 px-2.5 py-2 text-center">{{ $item->quality_points !== null ? number_format((float) $item->quality_points, 2) : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="border border-gray-300 px-4 py-8 text-center text-gray-400">
                        Belum ada data nilai yang tersedia.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="bg-gray-50 font-semibold">
                <td colspan="4" class="border border-gray-300 px-3 py-2 text-right">Total SKS Bernilai / Total Mutu</td>
                <td class="border border-gray-300 px-2.5 py-2 text-center">{{ $totalSks }}</td>
                <td colspan="5" class="border border-gray-300 px-3 py-2 text-right">Indeks Prestasi ({{ $selectedYear ? 'IPS' : 'IPK' }})</td>
                <td class="border border-gray-300 px-2.5 py-2 text-center text-blue-900">
                    {{ $ipk !== null ? number_format($ipk, 2) : '-' }}
                </td>
            </tr>
        </tfoot>
    </table>

    <!-- Ringkasan & Skala -->
    <div class="flex flex-wrap items-center justify-between gap-4 text-xs text-gray-600 bg-gray-50 border border-gray-200 rounded-lg p-3 mb-8">
        <p><strong>Bobot:</strong> Tugas 30% + UTS 35% + UAS 35%</p>
        <p><strong>Skala Huruf:</strong> A (4.00), A- (3.75), B+ (3.50), B (3.00), C+ (2.50), C (2.00), D (1.00), E (0.00)</p>
    </div>

    <!-- Pengesahan -->
    <section class="grid grid-cols-2 gap-8 mt-10 text-sm">
        <div class="text-center">
            <p class="text-gray-600 mb-16">Mengetahui,<br>Dosen Pembimbing Akademik</p>
            <p class="font-semibold underline">{{ $student->advisor_name ?? '........................................' }}</p>
            <p class="text-xs text-gray-500 font-mono">NIP. {{ $student->advisor_nip ?? '........................' }}</p>
        </div>
        <div class="text-center">
            <p class="text-gray-600 mb-16">Mahasiswa Yang Bersangkutan,</p>
            <p class="font-semibold underline">{{ auth()->user()->name }}</p>
            <p class="text-xs text-gray-500 font-mono">NIM. {{ $student->nim }}</p>
        </div>
    </section>
@endsection
