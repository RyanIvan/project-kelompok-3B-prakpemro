@extends('layouts.admin')
@section('title', 'Pembimbing Akademik')

@section('content')
    <x-admin.page-header title="Pengaturan Dosen Pembimbing Akademik"
                         subtitle="Tetapkan dosen pembimbing akademik (PA) untuk mahasiswa secara individu maupun massal." />

    @if ($errors->has('student_ids') || $errors->has('academic_advisor_id'))
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm">
            <i class="fa-solid fa-circle-exclamation mr-1"></i>
            {{ $errors->first('student_ids') ?: $errors->first('academic_advisor_id') }}
        </div>
    @endif

    <div class="grid sm:grid-cols-3 gap-4 mb-4">
        <div class="bg-white border border-gray-100 rounded-xl p-4 shadow-sm">
            <p class="text-xs uppercase text-gray-500 font-semibold">Total Mahasiswa</p>
            <p class="text-2xl font-bold text-gray-900">{{ $stats['total'] }}</p>
        </div>
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4">
            <p class="text-xs uppercase text-emerald-700 font-semibold">Sudah Punya Dosen PA</p>
            <p class="text-2xl font-bold text-emerald-800">{{ $stats['assigned'] }}</p>
        </div>
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
            <p class="text-xs uppercase text-amber-700 font-semibold">Belum Punya Dosen PA</p>
            <p class="text-2xl font-bold text-amber-800">{{ $stats['unassigned'] }}</p>
        </div>
    </div>

    <x-admin.filter-bar :action="route('admin.advisors.index')">
        <div class="w-56">
            <x-admin.input name="q" label="Cari Mahasiswa" :value="request('q')" placeholder="Nama / NIM / email" />
        </div>
        <div class="w-52">
            <x-admin.select name="study_program_id" label="Program Studi" :options="$programs->pluck('full_name', 'id')"
                            :value="request('study_program_id')" placeholder="Semua" />
        </div>
        <div class="w-32">
            <x-admin.select name="batch" label="Angkatan" :options="$batches->combine($batches)"
                            :value="request('batch')" placeholder="Semua" />
        </div>
        <div class="w-60">
            <x-admin.select name="advisor_id" label="Filter Dosen PA" :options="$advisorFilterOptions"
                            :value="request('advisor_id')" placeholder="Semua" />
        </div>
    </x-admin.filter-bar>

    <!-- Penetapan Massal -->
    <form id="bulk-advisor-form" method="POST" action="{{ route('admin.advisors.bulk') }}"
          class="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-4 flex flex-wrap items-end gap-3">
        @csrf
        <div class="flex-1 min-w-[240px]">
            <label for="bulk_academic_advisor_id" class="block text-xs font-semibold text-blue-900 uppercase mb-1">
                Tetapkan Dosen PA untuk Mahasiswa Terpilih
            </label>
            <select id="bulk_academic_advisor_id" name="academic_advisor_id"
                    class="w-full px-3 py-2 border border-blue-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-600 focus:outline-none">
                <option value="">— Kosongkan Dosen PA —</option>
                @foreach ($lecturerOptions as $lecturerId => $lecturerLabel)
                    <option value="{{ $lecturerId }}">{{ $lecturerLabel }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="bg-blue-900 hover:bg-blue-800 text-white text-sm font-semibold px-4 py-2 rounded-lg shadow transition">
            <i class="fa-solid fa-user-check mr-1"></i> Terapkan ke Terpilih (<span id="selected-count">0</span>)
        </button>
    </form>

    <div class="grid xl:grid-cols-4 gap-6">
        <div class="xl:col-span-3 bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-3 w-10">
                            <input type="checkbox" id="check-all-students" class="rounded border-gray-300 text-blue-600 focus:ring-blue-600" title="Pilih semua">
                        </th>
                        <th class="py-3">Mahasiswa</th>
                        <th>Program Studi</th>
                        <th>Angkatan</th>
                        <th>Dosen PA Saat Ini</th>
                        <th class="px-4 text-right">Atur Dosen PA</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr class="border-t">
                            <td class="px-4 py-3">
                                <input type="checkbox" name="student_ids[]" value="{{ $student->id }}" form="bulk-advisor-form"
                                       class="student-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-600">
                            </td>
                            <td class="py-3">
                                <p class="font-medium text-gray-900">{{ $student->user->name }}</p>
                                <p class="text-xs font-mono text-gray-500">{{ $student->nim }}</p>
                            </td>
                            <td class="text-gray-700">{{ $student->studyProgram?->full_name ?? $student->study_program }}</td>
                            <td>{{ $student->batch }}</td>
                            <td>
                                @if ($student->academicAdvisor)
                                    <p class="font-medium text-emerald-700">{{ $student->academicAdvisor->user?->name ?? '-' }}</p>
                                    <p class="text-xs font-mono text-gray-400">NIP: {{ $student->academicAdvisor->nip }}</p>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">Belum ditetapkan</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <form method="POST" action="{{ route('admin.advisors.update-student', $student) }}" class="flex items-center justify-end gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="academic_advisor_id" aria-label="Dosen PA untuk {{ $student->user->name }}"
                                            class="w-52 px-2.5 py-1.5 border border-gray-300 rounded-lg text-xs bg-white focus:ring-2 focus:ring-blue-600 focus:outline-none">
                                        <option value="">— Belum ditentukan —</option>
                                        @foreach ($lecturerOptions as $lecturerId => $lecturerLabel)
                                            <option value="{{ $lecturerId }}" @selected((int) $student->academic_advisor_id === (int) $lecturerId)>
                                                {{ $lecturerLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="bg-gray-800 hover:bg-gray-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">Tidak ada data mahasiswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4 border-t border-gray-100">{{ $students->links() }}</div>
        </div>

        <!-- Rekap Beban Bimbingan Dosen PA -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 h-fit">
            <h3 class="font-bold text-gray-900 text-sm mb-3">
                <i class="fa-solid fa-users-line text-blue-600 mr-1"></i> Rekap Bimbingan Dosen PA
            </h3>
            <div class="divide-y divide-gray-100 text-sm">
                @forelse ($lecturers as $lecturer)
                    <a href="{{ route('admin.advisors.index', ['advisor_id' => $lecturer->id]) }}"
                       class="py-2.5 flex items-center justify-between gap-2 hover:bg-gray-50 rounded px-1.5 transition">
                        <div class="min-w-0">
                            <p class="font-medium text-gray-800 truncate">{{ $lecturer->user?->name ?? '-' }}</p>
                            <p class="text-[11px] font-mono text-gray-400">{{ $lecturer->nip }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-700 shrink-0">
                            {{ $lecturer->advised_students_count }} mhs
                        </span>
                    </a>
                @empty
                    <p class="text-xs text-gray-400 py-4 text-center">Belum ada data dosen.</p>
                @endforelse
            </div>
        </div>
    </div>

    <script>
        const checkAll = document.getElementById('check-all-students');
        const checkboxes = Array.from(document.querySelectorAll('.student-checkbox'));
        const countEl = document.getElementById('selected-count');

        function syncSelectedCount() {
            countEl.textContent = checkboxes.filter(cb => cb.checked).length;
        }

        if (checkAll) {
            checkAll.addEventListener('change', () => {
                checkboxes.forEach(cb => cb.checked = checkAll.checked);
                syncSelectedCount();
            });
        }
        checkboxes.forEach(cb => cb.addEventListener('change', syncSelectedCount));
    </script>
@endsection
