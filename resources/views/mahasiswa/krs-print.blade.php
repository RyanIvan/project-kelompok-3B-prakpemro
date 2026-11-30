@extends('layouts.print')
@section('title', 'Cetak KRS')
@section('back_url', route('mahasiswa.krs'))
@section('doc_title', 'Kartu Rencana Studi (KRS)')
@section('doc_subtitle', $student->faculty_name ? ($student->faculty_name . ' — ' . ($student->department_name ?? '')) : 'Dokumen Rencana Studi Mahasiswa')

@section('toolbar_filters')
    @if ($academicYears->isNotEmpty())
        <form method="GET" action="{{ route('mahasiswa.krs.cetak') }}" class="flex items-center gap-2">
            <select name="tahun" onchange="this.form.submit()"
                    class="text-sm border border-gray-300 rounded-lg px-3 py-2 bg-white focus:ring-2 focus:ring-blue-600 focus:outline-none">
                <option value="">Semua Tahun Akademik</option>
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
            <span class="text-gray-500">Tahun Akademik</span>
            <span class="font-medium text-right">{{ $selectedYear ?: 'Semua Tahun Akademik' }}</span>
        </div>
    </section>

    <!-- Tabel Mata Kuliah KRS -->
    <table class="w-full text-xs sm:text-sm border-collapse border border-gray-300 mb-6">
        <thead>
            <tr class="bg-gray-100 text-left text-xs uppercase text-gray-700">
                <th class="border border-gray-300 px-3 py-2 text-center w-10">No</th>
                <th class="border border-gray-300 px-3 py-2">Kode</th>
                <th class="border border-gray-300 px-3 py-2">Mata Kuliah</th>
                <th class="border border-gray-300 px-3 py-2 text-center">Kelas</th>
                <th class="border border-gray-300 px-3 py-2 text-center">SKS</th>
                <th class="border border-gray-300 px-3 py-2">Dosen Pengampu</th>
                <th class="border border-gray-300 px-3 py-2">Tahun Akademik</th>
                <th class="border border-gray-300 px-3 py-2 text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($enrollments as $item)
                @php
                    $statusLabel = match (strtolower((string) $item->status)) {
                        'approved', 'active', 'aktif', 'validated', 'disetujui' => 'Disetujui',
                        'rejected', 'ditolak' => 'Ditolak',
                        'pending' => 'Menunggu',
                        default => $item->status,
                    };
                @endphp
                <tr>
                    <td class="border border-gray-300 px-3 py-2 text-center">{{ $loop->iteration }}</td>
                    <td class="border border-gray-300 px-3 py-2 font-mono">{{ $item->course_code }}</td>
                    <td class="border border-gray-300 px-3 py-2 font-medium">{{ $item->course_name }}</td>
                    <td class="border border-gray-300 px-3 py-2 text-center">{{ $item->class_name ?? '-' }}</td>
                    <td class="border border-gray-300 px-3 py-2 text-center">{{ $item->sks }}</td>
                    <td class="border border-gray-300 px-3 py-2">{{ $item->lecturer_name ?? '-' }}</td>
                    <td class="border border-gray-300 px-3 py-2">{{ $item->academic_year }}</td>
                    <td class="border border-gray-300 px-3 py-2 text-center font-medium">{{ $statusLabel }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="border border-gray-300 px-4 py-8 text-center text-gray-400">
                        Belum ada mata kuliah pada KRS.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="bg-gray-50 font-semibold">
                <td colspan="4" class="border border-gray-300 px-3 py-2 text-right">Total SKS Diajukan / Disetujui</td>
                <td class="border border-gray-300 px-3 py-2 text-center">{{ $totalSksSubmitted }} / {{ $totalSksApproved }}</td>
                <td colspan="3" class="border border-gray-300 px-3 py-2 text-xs text-gray-500">
                    {{ $enrollments->count() }} Mata Kuliah
                </td>
            </tr>
        </tfoot>
    </table>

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
