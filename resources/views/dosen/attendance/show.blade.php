@extends('layouts.app')
@section('title', 'Kelola Presensi')
@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
    <div>
        <a href="{{ route('dosen.attendance.index') }}" class="text-xs text-blue-700 hover:underline"><i class="fa-solid fa-arrow-left mr-1"></i>Daftar Kelas</a>
        <h2 class="text-xl font-bold text-gray-900 mt-2">{{ $courseClass->course->name ?? '-' }} — Kelas {{ $courseClass->name ?? '-' }}</h2>
        <p class="text-sm text-gray-500">{{ $courseClass->course->code ?? '-' }} · {{ $courseClass->academic_year }}</p>
    </div>
    <div class="text-sm text-gray-500">{{ $enrollments->count() }} mahasiswa terdaftar</div>
</div>

<div class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 mb-5">
    <form method="GET" action="{{ route('dosen.attendance.show', $courseClass) }}" class="flex flex-wrap items-end gap-3">
        <div>
            <label for="pertemuan" class="block text-xs font-semibold text-gray-600 mb-1">Pilih Pertemuan</label>
            <select id="pertemuan" name="pertemuan" class="border border-gray-300 rounded-lg px-3 py-2 text-sm min-w-48">
                @for($i=1; $i<=16; $i++)
                    <option value="{{ $i }}" @selected($meetingNumber === $i)>Pertemuan {{ $i }}</option>
                @endfor
            </select>
        </div>
        <button class="bg-gray-800 hover:bg-gray-900 text-white text-sm font-semibold rounded-lg px-4 py-2">Tampilkan</button>
        @if($meetings->isNotEmpty())
            <span class="text-xs text-gray-500">Pertemuan tersimpan:
                @foreach($meetings as $meeting)
                    <a class="text-blue-700 hover:underline mr-1" href="{{ route('dosen.attendance.show', [$courseClass, 'pertemuan' => $meeting->meeting_number]) }}">{{ $meeting->meeting_number }}</a>
                @endforeach
            </span>
        @endif
    </form>
</div>

<form method="POST" action="{{ route('dosen.attendance.store', $courseClass) }}" class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    @csrf
    <input type="hidden" name="meeting_number" value="{{ $meetingNumber }}">
    <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h3 class="font-bold text-gray-900">Input Kehadiran — Pertemuan {{ $meetingNumber }}</h3>
            <p class="text-xs text-gray-500 mt-1">Aktifkan satu toggle untuk menentukan status kehadiran mahasiswa.</p>
        </div>
        <div>
            <label for="meeting_date" class="block text-xs font-semibold text-gray-600 mb-1">Tanggal Pertemuan</label>
            <input id="meeting_date" type="date" name="meeting_date" required value="{{ old('meeting_date', optional($attendanceByEnrollment->first())->meeting_date ?? now()->toDateString()) }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
    </div>

    @if($enrollments->isEmpty())
        <div class="p-10 text-center text-gray-500 text-sm">Belum ada mahasiswa dengan status KRS disetujui pada kelas ini.</div>
    @else
        <div class="px-4 sm:px-5 py-3 bg-blue-50 border-b border-blue-100 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-blue-800">Status aktif ditandai toggle <strong>biru</strong>; status tidak aktif berwarna <strong>abu-abu</strong>.</p>
            <button type="button" id="mark-all-present" class="text-xs font-semibold text-blue-700 hover:text-blue-900 underline">Tandai semua Hadir</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr><th class="px-4 sm:px-5 py-3 text-center">No</th><th class="px-4 sm:px-5 py-3">Mahasiswa</th><th class="px-4 sm:px-5 py-3">NIM</th><th class="px-4 sm:px-5 py-3 min-w-[470px]">Status Kehadiran</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($enrollments as $index => $enrollment)
                        @php $saved = $attendanceByEnrollment->get($enrollment->id); $current = old('attendances.'.$enrollment->id, $saved->status ?? 'Hadir'); @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 sm:px-5 py-3 text-center text-gray-400">{{ $index + 1 }}</td>
                            <td class="px-4 sm:px-5 py-3 font-semibold text-gray-800">{{ $enrollment->student->user->name ?? '-' }}</td>
                            <td class="px-4 sm:px-5 py-3 font-mono text-xs text-gray-500">{{ $enrollment->student->nim ?? '-' }}</td>
                            <td class="px-4 sm:px-5 py-3">
                                <input type="hidden" class="attendance-value" name="attendances[{{ $enrollment->id }}]" value="{{ $current }}">
                                <div class="flex flex-wrap items-center gap-x-5 gap-y-3 attendance-control" data-status="{{ $current }}">
                                    @foreach(['Hadir', 'Sakit', 'Izin', 'Alfa'] as $status)
                                        <button type="button" class="status-toggle inline-flex items-center gap-2 cursor-pointer select-none" data-value="{{ $status }}" aria-pressed="{{ $current === $status ? 'true' : 'false' }}" aria-label="Pilih status {{ $status }}">
                                            <span class="toggle-track relative inline-block h-6 w-11 rounded-full transition-colors {{ $current === $status ? 'bg-blue-600' : 'bg-gray-300' }}">
                                                <span class="toggle-knob absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $current === $status ? 'left-[22px]' : 'left-0.5' }}"></span>
                                            </span>
                                            <span class="status-label text-xs font-bold {{ $current === $status ? 'text-blue-700' : 'text-gray-500' }}">{{ $status }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <p class="text-xs text-gray-500">Pilih satu status untuk setiap mahasiswa. Simpan untuk merekam seluruh kelas.</p>
            <button type="submit" class="bg-blue-700 hover:bg-blue-800 text-white rounded-lg px-5 py-2.5 text-sm font-semibold"><i class="fa-solid fa-floppy-disk mr-2"></i>Simpan Presensi</button>
        </div>
    @endif
</form>

<script>
(function () {
    function setStatus(control, status) {
        const value = control.parentElement.querySelector('.attendance-value');
        value.value = status;
        control.querySelectorAll('.status-toggle').forEach(function (button) {
            const selected = button.dataset.value === status;
            button.setAttribute('aria-pressed', selected ? 'true' : 'false');
            const track = button.querySelector('.toggle-track');
            const knob = button.querySelector('.toggle-knob');
            const label = button.querySelector('.status-label');
            track.classList.toggle('bg-blue-600', selected);
            track.classList.toggle('bg-gray-300', !selected);
            knob.classList.toggle('left-[22px]', selected);
            knob.classList.toggle('left-0.5', !selected);
            label.classList.toggle('text-blue-700', selected);
            label.classList.toggle('text-gray-500', !selected);
        });
    }

    document.querySelectorAll('.attendance-control').forEach(function (control) {
        control.querySelectorAll('.status-toggle').forEach(function (button) {
            button.addEventListener('click', function () {
                setStatus(control, button.dataset.value);
            });
        });
    });

    document.getElementById('mark-all-present')?.addEventListener('click', function () {
        document.querySelectorAll('.attendance-control').forEach(function (control) {
            setStatus(control, 'Hadir');
        });
    });
})();
</script>
@endsection
