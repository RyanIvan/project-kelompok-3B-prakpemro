@extends('layouts.app')
@section('title', 'Presensi Saya')
@section('content')
<div class="mb-6">
    <h2 class="text-xl font-bold text-gray-900">Rekap Presensi Saya</h2>
    <p class="text-sm text-gray-500 mt-1">Pilih mata kuliah untuk melihat jumlah kehadiran secara terpisah.</p>
</div>

@if(!$presensiAvailable)
    <div class="mb-5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 text-sm">
        <i class="fa-solid fa-circle-info mr-1"></i> Data presensi belum tersedia. Silakan cek kembali setelah dosen mengisi presensi.
    </div>
@endif

<div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 sm:p-5 mb-6">
    <form method="GET" action="{{ route('mahasiswa.presensi') }}" class="flex flex-col sm:flex-row sm:items-end gap-3">
        <div class="flex-1">
            <label for="mata_kuliah" class="block text-sm font-semibold text-gray-700 mb-2">Filter Mata Kuliah</label>
            <select id="mata_kuliah" name="mata_kuliah" onchange="this.form.submit()" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                @forelse($courses as $course)
                    <option value="{{ $course->id }}" @selected((string) $selectedCourseId === (string) $course->id)>
                        {{ $course->code }} — {{ $course->name }} ({{ $course->academic_year }})
                    </option>
                @empty
                    <option value="">Belum ada mata kuliah disetujui</option>
                @endforelse
            </select>
        </div>
        @if($courses->isNotEmpty())
            <button type="submit" class="rounded-lg bg-blue-700 hover:bg-blue-800 text-white px-5 py-2.5 text-sm font-semibold">Tampilkan</button>
        @endif
    </form>
</div>

@if($selectedCourse)
    <div class="mb-4">
        <p class="text-xs uppercase tracking-wide text-gray-400 font-semibold">Mata kuliah terpilih</p>
        <h3 class="text-lg font-bold text-gray-900 mt-1">{{ $selectedCourse->name }}</h3>
        <p class="text-sm text-gray-500">{{ $selectedCourse->code }} · {{ $selectedCourse->academic_year }}</p>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-6">
        @php
            $cards = [
                ['label' => 'Total Presensi', 'value' => $summary['total'], 'icon' => 'fa-calendar-days', 'tone' => 'blue'],
                ['label' => 'Hadir', 'value' => $summary['Hadir'], 'icon' => 'fa-circle-check', 'tone' => 'emerald'],
                ['label' => 'Sakit', 'value' => $summary['Sakit'], 'icon' => 'fa-heart-pulse', 'tone' => 'amber'],
                ['label' => 'Izin', 'value' => $summary['Izin'], 'icon' => 'fa-envelope', 'tone' => 'sky'],
                ['label' => 'Alfa', 'value' => $summary['Alfa'], 'icon' => 'fa-circle-xmark', 'tone' => 'rose'],
            ];
        @endphp
        @foreach($cards as $card)
            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs text-gray-500">{{ $card['label'] }}</p>
                    <i class="fa-solid {{ $card['icon'] }} text-{{ $card['tone'] }}-600"></i>
                </div>
                <p class="text-2xl font-bold text-gray-900 mt-2">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
        <div class="flex items-center justify-between gap-3 mb-3">
            <div>
                <h4 class="font-semibold text-gray-800">Persentase Kehadiran</h4>
                <p class="text-xs text-gray-500 mt-1">Khusus mata kuliah yang dipilih</p>
            </div>
            <span class="text-2xl font-bold text-blue-700">{{ $percentage }}%</span>
        </div>
        <div class="w-full h-3 bg-gray-100 rounded-full overflow-hidden">
            <div class="h-full bg-blue-600 rounded-full transition-all" style="width: {{ min(100, $percentage) }}%"></div>
        </div>
        <p class="text-xs text-gray-400 mt-3">Mahasiswa hanya dapat melihat rekap dan tidak dapat mengubah status presensi.</p>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 mt-6">
        <div class="flex items-center justify-between gap-3 mb-4">
            <div>
                <h4 class="font-semibold text-gray-800">Detail Presensi Tiap Pertemuan</h4>
                <p class="text-xs text-gray-500 mt-1">Status kehadiran Anda dari pertemuan pertama sampai pertemuan ke-16.</p>
            </div>
            <i class="fa-solid fa-list-check text-xl text-blue-600"></i>
        </div>

        <div class="space-y-3">
            @foreach($meetingDetails as $meeting)
                @php
                    $statusStyle = match($meeting->status) {
                        'Hadir' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'Sakit' => 'bg-amber-50 text-amber-700 border-amber-200',
                        'Izin' => 'bg-sky-50 text-sky-700 border-sky-200',
                        'Alfa' => 'bg-rose-50 text-rose-700 border-rose-200',
                        default => 'bg-gray-100 text-gray-500 border-gray-200',
                    };
                    $statusIcon = match($meeting->status) {
                        'Hadir' => 'fa-circle-check',
                        'Sakit' => 'fa-heart-pulse',
                        'Izin' => 'fa-envelope',
                        'Alfa' => 'fa-circle-xmark',
                        default => 'fa-clock',
                    };
                @endphp
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-lg border border-gray-200 px-4 py-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-sm">
                            {{ $meeting->meeting_number }}
                        </div>
                        <div>
                            <p class="font-semibold text-gray-800">Pertemuan {{ $meeting->meeting_number }}</p>
                            <p class="text-xs text-gray-500">
                                {{ $meeting->meeting_date ? \Carbon\Carbon::parse($meeting->meeting_date)->translatedFormat('d F Y') : 'Tanggal belum tersedia' }}
                            </p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-2 self-start sm:self-auto rounded-full border px-3 py-1.5 text-xs font-semibold {{ $statusStyle }}">
                        <i class="fa-solid {{ $statusIcon }}"></i>
                        {{ $meeting->status }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>
@else
    <div class="bg-white border border-gray-200 rounded-xl p-10 text-center text-gray-500">
        <i class="fa-solid fa-book-open text-3xl text-gray-300 mb-3"></i>
        <p class="font-semibold">Belum ada mata kuliah yang disetujui</p>
        <p class="text-sm mt-1">Rekap presensi akan muncul setelah KRS disetujui dan dosen mengisi presensi.</p>
    </div>
@endif
@endsection
