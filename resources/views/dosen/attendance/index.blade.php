@extends('layouts.app')
@section('title', 'Presensi Kelas')
@section('content')
<div class="mb-6">
    <h2 class="text-xl font-bold text-gray-900">Presensi Perkuliahan</h2>
    <p class="text-sm text-gray-500 mt-1">Pilih kelas yang Anda ampu untuk mengisi dan melihat rekap kehadiran.</p>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
    @forelse($classes as $class)
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold text-blue-700">{{ $class->course->code ?? '-' }}</p>
                    <h3 class="font-bold text-gray-900 mt-1">{{ $class->course->name ?? 'Mata kuliah' }}</h3>
                </div>
                <span class="rounded-lg bg-blue-50 text-blue-700 text-xs font-bold px-3 py-1">Kelas {{ $class->name ?? '-' }}</span>
            </div>
            <p class="text-sm text-gray-500 mt-3">{{ $class->academic_year }}</p>
            <p class="text-sm text-gray-600 mt-2"><i class="fa-solid fa-users mr-2 text-gray-400"></i>{{ $class->approved_count }} mahasiswa disetujui</p>
            <a href="{{ route('dosen.attendance.show', $class) }}" class="mt-5 inline-flex items-center justify-center w-full rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold px-4 py-2.5">
                Kelola Presensi <i class="fa-solid fa-arrow-right ml-2"></i>
            </a>
        </div>
    @empty
        <div class="col-span-full bg-white border rounded-xl p-10 text-center text-gray-500">Belum ada kelas yang Anda ampu.</div>
    @endforelse
</div>
@endsection
