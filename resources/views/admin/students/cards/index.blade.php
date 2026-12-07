@extends('layouts.admin')

@section('title', 'Studio Cetak Kartu Siswa & QR Code')
@section('page-title', 'Studio Cetak Kartu Siswa & QR Code')

@section('content')
@php
    $presetLabels = [
        'modern_landscape' => 'Landscape Modern',
        'lanyard_portrait' => 'Portrait Lanyard',
        'minimalist' => 'Minimalis Hemat Tinta',
    ];
    $activePresetLabel = $presetLabels[$setting->resolved_card_template] ?? 'Landscape Modern';
@endphp

<div class="space-y-5 pb-28">
    <!-- Header Studio -->
    <div class="bg-white border-2 border-black p-5 rounded-xl shadow-[4px_4px_0px_0px_#000] flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">
                <a href="{{ route('admin.students.index') }}" class="hover:text-black hover:underline">Data Siswa</a>
                <span>/</span>
                <span class="text-black">Studio Kartu Pelajar &amp; QR</span>
            </div>
            <h1 class="font-heading font-black text-2xl text-black flex flex-wrap items-center gap-2">
                <span>🪪</span>
                <span>Studio Kartu Pelajar &amp; QR Code</span>
                <span class="px-2 py-0.5 text-[11px] font-black bg-[#E7F5FF] border border-black rounded-md">
                    {{ $activePresetLabel }} · CR80
                </span>
            </h1>
            <p class="text-xs text-slate-600 mt-1 max-w-2xl leading-relaxed">
                Pratinjau presisi standar CR80 ({{ $setting->card_width_cm }} × {{ $setting->card_height_cm }} cm), cek kelengkapan foto sebelum cetak, dan cetak lembar A4 lipat atau duplex mirror.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('admin.students.cards.settings') }}" class="neo-btn bg-[#FFD43B] hover:bg-[#fcc419] text-black px-3.5 py-2 text-xs font-black flex items-center gap-1.5 shadow-[2px_2px_0px_0px_#000]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                <span>Pengaturan &amp; Desain Kartu</span>
            </a>
            <a href="{{ route('admin.students.index') }}" class="neo-btn bg-white hover:bg-slate-100 text-black px-3.5 py-2 text-xs font-black flex items-center gap-1.5 shadow-[2px_2px_0px_0px_#000]">
                <span>←</span>
                <span>Kembali ke Data Siswa</span>
            </a>
        </div>
    </div>

    <!-- 4 Kartu KPI Kesiapan Cetak -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <a href="{{ route('admin.students.cards', ['class_id' => $selectedClassId, 'search' => $search, 'photo_status' => 'all']) }}"
           class="bg-white border-2 border-black rounded-xl p-4 shadow-[3px_3px_0px_0px_#000] hover:bg-slate-50 transition-colors">
            <div class="text-[11px] font-black uppercase tracking-wider text-slate-500">Total Siswa (Filter)</div>
            <div class="text-2xl font-heading font-black text-black mt-1 tabular-nums">{{ $totalStudents }}</div>
            <div class="text-[11px] font-semibold text-slate-500 mt-0.5">Klik untuk tampilkan semua</div>
        </a>

        <a href="{{ route('admin.students.cards', ['class_id' => $selectedClassId, 'search' => $search, 'photo_status' => 'with_photo']) }}"
           class="border-2 border-black rounded-xl p-4 shadow-[3px_3px_0px_0px_#000] transition-colors {{ $photoStatus === 'with_photo' ? 'bg-emerald-100' : 'bg-[#D3F9D8]/60 hover:bg-[#D3F9D8]' }}">
            <div class="text-[11px] font-black uppercase tracking-wider text-emerald-900">Siap Cetak (Ada Foto)</div>
            <div class="text-2xl font-heading font-black text-emerald-800 mt-1 tabular-nums">{{ $withPhotoCount }}</div>
            <div class="text-[11px] font-semibold text-emerald-800 mt-0.5">Filter siswa berfoto lengkap</div>
        </a>

        <a href="{{ route('admin.students.cards', ['class_id' => $selectedClassId, 'search' => $search, 'photo_status' => 'without_photo']) }}"
           class="border-2 border-black rounded-xl p-4 shadow-[3px_3px_0px_0px_#000] transition-colors {{ $photoStatus === 'without_photo' ? 'bg-amber-200' : 'bg-[#FFF3BF] hover:bg-amber-200' }}">
            <div class="text-[11px] font-black uppercase tracking-wider text-amber-950">Belum Ada Foto</div>
            <div class="text-2xl font-heading font-black text-amber-900 mt-1 tabular-nums">{{ $withoutPhotoCount }}</div>
            <div class="text-[11px] font-bold text-amber-900 mt-0.5">Klik untuk lengkapi foto →</div>
        </a>

        <div class="bg-[#E7F5FF] border-2 border-black rounded-xl p-4 shadow-[3px_3px_0px_0px_#000]">
            <div class="text-[11px] font-black uppercase tracking-wider text-blue-950">Dipilih untuk Cetak</div>
            <div id="selectedCountKpi" class="text-2xl font-heading font-black text-blue-700 mt-1 tabular-nums">0</div>
            <div class="text-[11px] font-semibold text-blue-900 mt-0.5">Klik kartu atau centang kotak</div>
        </div>
    </div>

    <!-- Filter & Global View Toolbar -->
    <div class="bg-white border-2 border-black p-4 rounded-xl shadow-[3px_3px_0px_0px_#000] space-y-3">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <!-- Filter Form -->
            <form method="GET" action="{{ route('admin.students.cards') }}" class="flex flex-wrap items-center gap-2.5">
                <select name="class_id" onchange="this.form.submit()" class="neo-input px-3 py-1.5 text-xs bg-slate-50 font-bold focus:bg-white cursor-pointer" aria-label="Filter Kelas">
                    <option value="all">Semua Kelas</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ $selectedClassId == $c->id ? 'selected' : '' }}>
                            {{ $c->name }} (Tingkat {{ $c->level }})
                        </option>
                    @endforeach
                </select>

                <select name="photo_status" onchange="this.form.submit()" class="neo-input px-3 py-1.5 text-xs bg-slate-50 font-bold focus:bg-white cursor-pointer" aria-label="Filter Status Foto">
                    <option value="all" @selected($photoStatus === 'all')>Semua Status Foto</option>
                    <option value="with_photo" @selected($photoStatus === 'with_photo')>Ada Foto ({{ $withPhotoCount }})</option>
                    <option value="without_photo" @selected($photoStatus === 'without_photo')>Belum Ada Foto ({{ $withoutPhotoCount }})</option>
                </select>

                <div class="relative w-48 sm:w-64">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Cari nama, NIS, atau NISN..."
                           autocomplete="off"
                           class="w-full pl-8 pr-3 py-1.5 text-xs font-semibold text-black bg-slate-50 border-2 border-black rounded-lg shadow-[2px_2px_0px_0px_#000] focus:outline-none focus:bg-white placeholder:text-slate-400 placeholder:font-normal">
                </div>

                <button type="submit" class="neo-btn bg-black text-white hover:bg-slate-800 px-3 py-1.5 text-xs font-bold cursor-pointer">
                    Filter
                </button>
                @if($search || ($selectedClassId && $selectedClassId !== 'all') || $photoStatus !== 'all')
                    <a href="{{ route('admin.students.cards') }}" class="text-xs font-bold text-rose-600 hover:underline px-1">
                        Reset
                    </a>
                @endif
            </form>

            <!-- Global Flip Segmented Toggle & Select All -->
            <div class="flex flex-wrap items-center justify-between xl:justify-end gap-3 border-t xl:border-t-0 pt-3 xl:pt-0 border-slate-200">
                <div class="inline-flex p-0.5 bg-slate-100 border-2 border-black rounded-lg shadow-[2px_2px_0px_#000]" role="group" aria-label="Tampilan sisi kartu global">
                    <button type="button" data-global-side="front" onclick="setGlobalCardSide('front')"
                            class="px-2.5 py-1 text-[11px] font-black rounded transition-all bg-white text-black shadow-xs cursor-pointer">
                        Depan
                    </button>
                    <button type="button" data-global-side="back" onclick="setGlobalCardSide('back')"
                            class="px-2.5 py-1 text-[11px] font-black rounded transition-all text-slate-600 hover:text-black cursor-pointer">
                        Belakang
                    </button>
                    <button type="button" data-global-side="both" onclick="setGlobalCardSide('both')"
                            class="px-2.5 py-1 text-[11px] font-black rounded transition-all text-slate-600 hover:text-black cursor-pointer">
                        Depan &amp; Belakang
                    </button>
                </div>

                <label class="flex items-center gap-2 text-xs font-black text-black cursor-pointer select-none">
                    <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll(this)" class="w-4 h-4 text-black border-2 border-black rounded cursor-pointer accent-black">
                    <span>Pilih Semua ({{ count($students) }})</span>
                </label>
            </div>
        </div>
    </div>

    <!-- Form Kontainer untuk Cetak Massal (POST target _blank) -->
    <form id="batchPrintForm" action="{{ route('admin.students.cards.print') }}" method="POST" target="_blank">
        @csrf
        <input type="hidden" name="print_mode" id="batchPrintModeInput" value="both">

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @forelse($students as $student)
                @php
                    $tileId = 'tile_' . $student->id;
                    $hasPhoto = ! empty($student->photo_url);
                @endphp
                <div id="{{ $tileId }}_card_wrapper"
                     data-card-tile="{{ $tileId }}"
                     onclick="handleTileClick(event, '{{ $tileId }}')"
                     class="card-tile bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-4 space-y-3 relative transition-all duration-150 cursor-pointer flex flex-col justify-between">
                    <!-- Header Wrapper -->
                    <div class="flex items-start justify-between border-b border-slate-200 pb-2.5 gap-2">
                        <label class="flex items-start gap-2 cursor-pointer select-none min-w-0" onclick="event.stopPropagation()">
                            <input type="checkbox"
                                   name="student_ids[]"
                                   value="{{ $student->id }}"
                                   id="checkbox_{{ $tileId }}"
                                   class="student-checkbox mt-0.5 w-4 h-4 text-black border-2 border-black rounded cursor-pointer accent-black"
                                   onchange="updateSelectedCount()">
                            <div class="min-w-0 leading-tight">
                                <div class="text-xs font-black text-black truncate max-w-[165px]" title="{{ $student->user?->name }}">
                                    {{ $student->user?->name ?? 'Siswa' }}
                                </div>
                                <div class="text-[10px] font-bold text-slate-500 mt-0.5 flex flex-wrap items-center gap-1.5">
                                    <span class="px-1.5 py-0.2 bg-slate-100 border border-slate-300 rounded text-slate-800">{{ $student->schoolClass?->name ?? 'Tanpa Kelas' }}</span>
                                    <span class="font-mono">NIS {{ $student->nis ?: '-' }}</span>
                                </div>
                            </div>
                        </label>

                        @if($hasPhoto)
                            <span class="px-2 py-0.5 text-[10px] font-black rounded-md border border-emerald-700 bg-[#D3F9D8] text-emerald-950 shrink-0">
                                Foto OK
                            </span>
                        @else
                            <span class="px-2 py-0.5 text-[10px] font-black rounded-md border border-amber-700 bg-[#FFF3BF] text-amber-950 shrink-0">
                                Belum Foto
                            </span>
                        @endif
                    </div>

                    <!-- Preview Kartu CR80 -->
                    <div class="flex justify-center py-1 overflow-x-auto">
                        <x-student-card :student="$student" :setting="$setting" side="both" :interactive="false" :cardId="$tileId" />
                    </div>

                    <!-- Footer Aksi Cepat -->
                    <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-slate-200" onclick="event.stopPropagation()">
                        <button type="button"
                                onclick="toggleCardFlip('{{ $tileId }}')"
                                class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 border border-black rounded-lg text-[11px] font-black text-black cursor-pointer inline-flex items-center gap-1">
                            <span>↻</span>
                            <span>Balik Kartu</span>
                        </button>

                        <div class="flex items-center gap-1.5">
                            @if(! $hasPhoto)
                                <a href="{{ route('admin.students.edit', $student) }}"
                                   class="px-2.5 py-1.5 bg-[#FFF3BF] hover:bg-amber-200 border border-black rounded-lg text-[11px] font-black text-amber-950">
                                    Upload Foto
                                </a>
                            @endif
                            <a href="{{ route('admin.students.card.single', $student) }}" target="_blank"
                               class="px-2.5 py-1.5 bg-[#FFD43B] hover:bg-[#fcc419] border border-black rounded-lg text-[11px] font-black text-black inline-flex items-center gap-1">
                                <span>🖨️</span>
                                <span>Cetak Satuan</span>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full p-12 text-center bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] space-y-3">
                    <div class="text-4xl">🔍</div>
                    <h3 class="font-heading font-black text-base text-black">Tidak Ada Data Siswa Ditemukan</h3>
                    <p class="text-xs text-slate-600 max-w-md mx-auto">
                        Kriteria pencarian, filter kelas, atau status foto tidak menghasilkan data kartu siswa.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('admin.students.cards') }}" class="neo-btn bg-black text-white hover:bg-slate-800 px-4 py-2 text-xs font-bold">
                            Reset Filter &amp; Tampilkan Semua
                        </a>
                    </div>
                </div>
            @endforelse
        </div>
    </form>

    <!-- Pagination -->
    @if($students->hasPages())
        <div class="bg-white border-2 border-black p-4 rounded-xl shadow-[3px_3px_0px_0px_#000] flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="text-xs font-bold text-slate-600">
                Menampilkan <span class="text-black">{{ $students->firstItem() ?? 0 }}</span> - <span class="text-black">{{ $students->lastItem() ?? 0 }}</span> dari <span class="text-black">{{ $students->total() }}</span> siswa
            </div>
            <div>
                {{ $students->links() }}
            </div>
        </div>
    @endif
</div>

<!-- Sticky Floating Action Bar (Muncul Ketika >= 1 Siswa Dipilih) -->
<div id="floatingActionDock" class="fixed bottom-4 left-1/2 -translate-x-1/2 z-40 w-[95vw] max-w-4xl transition-all duration-200 transform translate-y-28 opacity-0 pointer-events-none">
    <div class="bg-slate-900 text-white border-2 border-black shadow-[6px_6px_0px_0px_#000] rounded-xl px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <span class="text-xs font-black">
                <span id="floatingSelectedCount" class="px-2 py-0.5 bg-[#FFD43B] text-black rounded font-mono mr-1">0</span>
                Siswa Terpilih
            </span>
            <button type="button" onclick="selectAllCurrentPage()" class="text-xs font-bold text-sky-300 hover:underline cursor-pointer">
                Pilih Semua (Halaman Ini)
            </button>
            <button type="button" onclick="clearAllSelections()" class="text-xs font-bold text-slate-300 hover:text-white hover:underline cursor-pointer">
                Batal Pilih
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="submitBatchPrint('both')"
                    class="px-3 py-2 bg-[#20C997] hover:bg-[#12b886] text-black border border-black rounded-lg text-xs font-black cursor-pointer">
                Cetak A4 (Lipat Depan+Belakang)
            </button>
            <button type="button" onclick="submitBatchPrint('front')"
                    class="px-3 py-2 bg-white hover:bg-slate-100 text-black border border-black rounded-lg text-xs font-black cursor-pointer">
                Depan Saja
            </button>
            <button type="button" onclick="submitBatchPrint('back')"
                    class="px-3 py-2 bg-[#A5D8FF] hover:bg-[#74c0fc] text-black border border-black rounded-lg text-xs font-black cursor-pointer">
                Belakang Saja (Mirror)
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function setGlobalCardSide(side) {
        document.querySelectorAll('[data-card-tile]').forEach((tile) => {
            setCardSide(tile.dataset.cardTile, side);
        });
        document.querySelectorAll('[data-global-side]').forEach((btn) => {
            const active = btn.dataset.globalSide === side;
            btn.classList.toggle('bg-white', active);
            btn.classList.toggle('text-black', active);
            btn.classList.toggle('shadow-xs', active);
            btn.classList.toggle('text-slate-600', !active);
        });
    }

    function handleTileClick(event, tileId) {
        if (event.target.closest('a, button, input, label')) {
            return;
        }
        const cb = document.getElementById('checkbox_' + tileId);
        if (!cb) return;
        cb.checked = !cb.checked;
        updateSelectedCount();
    }

    function updateSelectedCount() {
        const checkboxes = document.querySelectorAll('.student-checkbox:checked');
        const allCheckboxes = document.querySelectorAll('.student-checkbox');
        const count = checkboxes.length;

        const floatingCount = document.getElementById('floatingSelectedCount');
        if (floatingCount) floatingCount.textContent = count;
        const kpiCount = document.getElementById('selectedCountKpi');
        if (kpiCount) kpiCount.textContent = count;

        const master = document.getElementById('selectAllCheckbox');
        if (master && allCheckboxes.length > 0) {
            master.checked = count === allCheckboxes.length;
        }

        const dock = document.getElementById('floatingActionDock');
        if (dock) {
            if (count > 0) {
                dock.classList.remove('translate-y-28', 'opacity-0', 'pointer-events-none');
                dock.classList.add('translate-y-0', 'opacity-100');
            } else {
                dock.classList.remove('translate-y-0', 'opacity-100');
                dock.classList.add('translate-y-28', 'opacity-0', 'pointer-events-none');
            }
        }

        allCheckboxes.forEach((cb) => {
            const wrapper = cb.closest('.card-tile');
            if (!wrapper) return;
            wrapper.classList.toggle('border-blue-600', cb.checked);
            wrapper.classList.toggle('ring-2', cb.checked);
            wrapper.classList.toggle('ring-blue-300', cb.checked);
            wrapper.classList.toggle('border-black', !cb.checked);
        });
    }

    function selectAllCurrentPage() {
        document.querySelectorAll('.student-checkbox').forEach((cb) => { cb.checked = true; });
        updateSelectedCount();
    }

    function toggleSelectAll(masterCheckbox) {
        document.querySelectorAll('.student-checkbox').forEach((cb) => { cb.checked = masterCheckbox.checked; });
        updateSelectedCount();
    }

    function clearAllSelections() {
        const master = document.getElementById('selectAllCheckbox');
        if (master) master.checked = false;
        document.querySelectorAll('.student-checkbox').forEach((cb) => { cb.checked = false; });
        updateSelectedCount();
    }

    function submitBatchPrint(mode = 'both') {
        const checkboxes = document.querySelectorAll('.student-checkbox:checked');
        if (checkboxes.length === 0) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Pilih Kartu Siswa',
                    text: 'Pilih minimal satu kartu siswa yang ingin dicetak!',
                    confirmButtonColor: '#000000',
                });
            } else {
                alert('Pilih minimal satu kartu siswa yang ingin dicetak!');
            }
            return;
        }
        const modeInput = document.getElementById('batchPrintModeInput');
        if (modeInput) {
            modeInput.value = mode;
        }
        document.getElementById('batchPrintForm').submit();
    }

    document.addEventListener('DOMContentLoaded', () => {
        setGlobalCardSide('front');
    });
</script>
@endpush
@endsection
