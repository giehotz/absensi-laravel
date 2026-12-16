@extends('layouts.cbt')
@section('title', 'Monitoring & Reset Peserta')
@section('heading', 'Monitoring & Reset Peserta')

@push('styles')
<style>
    dialog:modal {
        overscroll-behavior: contain;
    }
    dialog::backdrop {
        background: rgba(15, 23, 42, 0.55);
        overflow: hidden;
        overscroll-behavior: contain;
    }
</style>
@endpush

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight">Monitoring Status &amp; Reset Peserta</h1>
            <p class="text-sm font-medium text-slate-600 mt-1">Pantau progres ujian secara real-time, buka kunci sesi, reset waktu, atau selesaikan paksa.</p>
        </div>
        @if($selectedSchedule)
            <div class="flex flex-wrap items-center gap-2">
                <span id="liveSyncStatus" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-[#D3F9D8] border-2 border-black rounded-lg text-xs font-black text-emerald-950 shadow-[2px_2px_0px_0px_#000]">
                    <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                    <span>Live Sync: Aktif (15d) · <span id="liveLastSync">{{ now()->format('H:i:s') }}</span></span>
                </span>
                <button type="button" id="toggleLiveSyncBtn"
                        class="px-3 py-1.5 bg-white hover:bg-slate-100 border-2 border-black rounded-lg text-xs font-black shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                    Jeda Sync
                </button>
            </div>
        @endif
    </div>

    @php
        $hasRuangFilter = $ruangList->isNotEmpty();
    @endphp
    <form method="GET" action="{{ route('cbt.manage.monitoring.index') }}" class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 grid grid-cols-1 sm:grid-cols-2 {{ $hasRuangFilter ? 'lg:grid-cols-6' : 'lg:grid-cols-5' }} gap-3">
        <div class="lg:col-span-2">
            <label for="cbt_schedule_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Jadwal CBT Aktif</label>
            <select id="cbt_schedule_id" name="cbt_schedule_id" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white cursor-pointer">
                @forelse($schedules as $sch)
                    <option value="{{ $sch->id }}" @selected((int) $selectedScheduleId === (int) $sch->id)>
                        {{ $sch->questionBank?->subject?->name }} — {{ $sch->questionBank?->bank_code ?? '-' }} ({{ $sch->ujianJenis?->kode_jenis }}) · {{ $sch->start_date?->format('d/m H:i') }}
                    </option>
                @empty
                    <option value="">Belum ada jadwal CBT aktif</option>
                @endforelse
            </select>
        </div>

        <div>
            <label for="school_class_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Kelas</label>
            <select id="school_class_id" name="school_class_id" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white cursor-pointer">
                <option value="">Semua Kelas</option>
                @foreach($classList as $cls)
                    <option value="{{ $cls->id }}" @selected((int) $selectedClassId === (int) $cls->id)>{{ $cls->name }}</option>
                @endforeach
            </select>
        </div>

        @if($hasRuangFilter)
            <div>
                <label for="ujian_ruang_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Ruang Ujian</label>
                <select id="ujian_ruang_id" name="ujian_ruang_id" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white cursor-pointer">
                    <option value="">Semua Ruang</option>
                    @foreach($ruangList as $ruang)
                        <option value="{{ $ruang->id }}" @selected((int) $selectedRuangId === (int) $ruang->id)>{{ $ruang->nama_ruang }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div>
            <label for="sesi" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Sesi</label>
            <select id="sesi" name="sesi" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white cursor-pointer">
                <option value="">Semua Sesi</option>
                @foreach($sesiList as $s)
                    <option value="{{ $s->sesi_ke }}" @selected((int) $selectedSesi === (int) $s->sesi_ke)>{{ $s->nama_sesi }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="status" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Status</label>
            <select id="status" name="status" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white cursor-pointer">
                <option value="all" @selected($selectedStatus === 'all')>Semua Status</option>
                <option value="BELUM" @selected($selectedStatus === 'BELUM')>Belum Mulai</option>
                <option value="SEDANG" @selected($selectedStatus === 'SEDANG')>Sedang Mengerjakan</option>
                <option value="TERKUNCI" @selected($selectedStatus === 'TERKUNCI')>Terkunci / Pelanggaran</option>
                <option value="SELESAI" @selected($selectedStatus === 'SELESAI')>Sudah Selesai</option>
            </select>
        </div>
    </form>

    @if($canUnlock ?? false)
        <form method="POST" action="{{ route('cbt.users.unlock') }}" class="bg-[#E7F5FF] border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            @csrf
            <div class="flex-1">
                <label for="unlock_identifier" class="block text-[11px] font-black uppercase text-slate-700 mb-1">
                    🔓 Buka Kunci Akun Terkunci (Rate Limiter Login 3x/600s)
                </label>
                <input id="unlock_identifier" type="text" name="identifier" required placeholder="Masukkan NIS / NISN / NIP / Email akun terkunci..." class="neo-input w-full text-xs bg-white">
            </div>
            <button type="submit" class="neo-btn bg-[#FFD43B] text-black px-4 py-2 text-xs font-black shrink-0 cursor-pointer">
                Unlock Akun Login
            </button>
        </form>
    @endif

    @if($selectedSchedule)
        <form id="monitoringActionForm" method="POST" action="{{ route('cbt.manage.monitoring.action') }}" class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-hidden">
            @csrf
            <input type="hidden" name="cbt_schedule_id" value="{{ $selectedSchedule->id }}">
            <input type="hidden" name="action" id="monitoringActionInput" value="">

            @if($canManage)
                <div class="p-4 border-b-2 border-black bg-[#FFF9DB] space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2 text-xs font-bold text-slate-900">
                            <span>Total Peserta: <strong class="font-mono">{{ $rows->count() }}</strong></span>
                            <span id="selectedCountBadge" aria-live="polite"
                                  class="px-2.5 py-0.5 border-2 border-black rounded-md bg-white text-slate-900 font-bold">
                                0 peserta dipilih
                            </span>
                        </div>
                        <span class="text-[11px] font-semibold text-slate-700">Centang peserta pada tabel, lalu klik tombol aksi di bawah.</span>
                    </div>

                    <div id="monitoringSelectionAlert" role="alert" class="hidden px-3 py-2 bg-[#FFE3E3] border-2 border-black rounded-lg text-xs font-bold text-red-950">
                        Pilih minimal 1 peserta dengan mencentang kotak di tabel terlebih dahulu.
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" data-action="reset_login" data-risky="0"
                                class="mon-action-btn inline-flex items-center gap-1.5 min-h-[44px] px-3.5 py-2 border-2 border-black rounded-lg bg-[#D3F9D8] hover:bg-[#b2f2bb] text-slate-900 text-xs font-bold cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black active:translate-y-[1px]">
                            <span>&#128275;</span>
                            <span>Buka Kunci Login</span>
                        </button>
                        <button type="button" data-action="reset_timer_continue" data-risky="0"
                                class="mon-action-btn inline-flex items-center gap-1.5 min-h-[44px] px-3.5 py-2 border-2 border-black rounded-lg bg-[#E7F5FF] hover:bg-[#d0ebff] text-slate-900 text-xs font-bold cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black active:translate-y-[1px]">
                            <span>&#9201;</span>
                            <span>Lanjut Sisa Waktu</span>
                        </button>
                        <button type="button" data-action="reset_timer_zero" data-risky="1"
                                data-confirm-title="Reset Waktu ke 0 Menit?"
                                data-confirm-desc="Timer peserta terpilih akan diulang penuh dari 0 menit. Jawaban yang sudah masuk tetap tersimpan."
                                class="mon-action-btn inline-flex items-center gap-1.5 min-h-[44px] px-3.5 py-2 border-2 border-black rounded-lg bg-[#FFF3BF] hover:bg-[#ffec99] text-slate-900 text-xs font-bold cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black active:translate-y-[1px]">
                            <span>&#128260;</span>
                            <span>Reset Waktu ke 0</span>
                        </button>
                        <button type="button" data-action="repeat_exam" data-risky="1"
                                data-confirm-title="Ulangi Ujian Peserta Terpilih?"
                                data-confirm-desc="PERHATIAN: Seluruh jawaban peserta terpilih akan dihapus dan soal akan diacak ulang dari awal."
                                class="mon-action-btn inline-flex items-center gap-1.5 min-h-[44px] px-3.5 py-2 border-2 border-black rounded-lg bg-[#FFE8CC] hover:bg-[#ffd8a8] text-slate-900 text-xs font-bold cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black active:translate-y-[1px]">
                            <span>&#9851;</span>
                            <span>Ulangi Ujian</span>
                        </button>
                        <button type="button" data-action="force_finish" data-risky="1"
                                data-confirm-title="Paksa Selesai Ujian?"
                                data-confirm-desc="Sesi ujian peserta terpilih akan langsung ditutup dan nilai dihitung otomatis."
                                class="mon-action-btn inline-flex items-center gap-1.5 min-h-[44px] px-3.5 py-2 border-2 border-black rounded-lg bg-[#FFE3E3] hover:bg-[#ffc9c9] text-slate-900 text-xs font-bold cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black active:translate-y-[1px]">
                            <span>&#127937;</span>
                            <span>Paksa Selesai</span>
                        </button>
                    </div>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="min-w-full text-xs">
                    <thead class="bg-[#0F172A] text-white uppercase tracking-wider">
                        <tr>
                            @if($canManage)
                                <th scope="col" class="px-3 py-3 text-center w-10">
                                    <input id="selectAllMonitoring" type="checkbox" aria-label="Pilih semua peserta"
                                           class="w-4 h-4 accent-black cursor-pointer">
                                </th>
                            @endif
                            <th scope="col" class="px-4 py-3 text-left">Nama Peserta &amp; NIS</th>
                            <th scope="col" class="px-4 py-3 text-left">Kelas / Ruang / Sesi</th>
                            <th scope="col" class="px-4 py-3 text-center">Terjawab</th>
                            <th scope="col" class="px-4 py-3 text-center">Mulai / Durasi</th>
                            <th scope="col" class="px-4 py-3 text-center">Status</th>
                            @if($canManage)
                                <th scope="col" class="px-4 py-3 text-right">Aksi Cepat</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y-2 divide-black/10">
                        @forelse($rows as $r)
                            @php
                                $badge = match($r['status_code']) {
                                    'SELESAI' => 'bg-emerald-200 text-emerald-950',
                                    'TERKUNCI' => 'bg-rose-200 text-rose-950',
                                    'SEDANG' => 'bg-[#FFD43B] text-black',
                                    default => 'bg-slate-200 text-slate-700',
                                };
                                $studentName = $r['student']->user?->name ?? 'Peserta';
                            @endphp
                            <tr class="mon-row transition-colors hover:bg-slate-50 has-[:checked]:bg-[#FFF3BF]"
                                data-student-id="{{ $r['student']->id }}"
                                data-status="{{ $r['status_code'] }}"
                                data-elapsed="{{ $r['elapsed_seconds'] }}"
                                data-remaining="{{ $r['remaining_seconds'] }}"
                                data-total="{{ $r['total_seconds'] }}">
                                @if($canManage)
                                    <td class="px-3 py-3 text-center has-[:checked]:bg-[#FFD43B] transition-colors">
                                        <input type="checkbox" name="student_ids[]" value="{{ $r['student']->id }}"
                                               aria-label="Pilih {{ $studentName }}"
                                               class="mon-cb w-4 h-4 accent-black cursor-pointer">
                                    </td>
                                @endif
                                <td class="px-4 py-3">
                                    <div class="font-black text-black">{{ $studentName }}</div>
                                    <div class="font-mono text-[10px] text-slate-600">NIS: {{ $r['student']->nis }} {{ $r['peserta'] ? '· No: '.$r['peserta']->nomor_peserta : '' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $r['student']->schoolClass?->name ?? '-' }}</div>
                                    <div class="text-[10px] text-slate-600">
                                        {{ $r['peserta']?->ruang?->nama_ruang ?? '-' }} · Sesi {{ $r['peserta']?->sesi ?? '-' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center font-mono font-bold" data-answered-cell>{{ $r['answered_count'] }}</td>
                                <td class="px-4 py-3 text-center font-mono text-[11px]" data-duration-cell>
                                    <span data-started-text>{{ $r['duration']?->started_at?->format('H:i:s') ?? '-' }}</span>
                                    @if($r['duration'])
                                        @php
                                            $elapsedMins = intdiv((int) $r['elapsed_seconds'], 60);
                                            $remMins = (int) ceil((int) $r['remaining_seconds'] / 60);
                                        @endphp
                                        <span class="block text-[10px] text-slate-700 font-bold" data-elapsed-text>
                                            {{ $elapsedMins }} mnt ({{ $r['elapsed_hms'] }})
                                        </span>
                                        @if($r['status_code'] === 'SEDANG')
                                            <span class="block text-[10px] text-indigo-700 font-bold" data-remaining-text>
                                                Sisa {{ $remMins }} mnt
                                            </span>
                                        @else
                                            <span class="hidden block text-[10px] text-indigo-700 font-bold" data-remaining-text></span>
                                        @endif
                                    @else
                                        <span class="hidden block text-[10px] text-slate-700 font-bold" data-elapsed-text></span>
                                        <span class="hidden block text-[10px] text-indigo-700 font-bold" data-remaining-text></span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center" data-status-cell>
                                    <span class="neo-badge {{ $badge }}" data-status-badge>{{ $r['status_code'] }}</span>
                                    @if($r['is_locked'] && $r['log']?->violation_reason)
                                        <div class="text-[10px] text-rose-700 font-bold mt-0.5" data-violation-text>{{ $r['log']->violation_reason }}</div>
                                    @else
                                        <div class="hidden text-[10px] text-rose-700 font-bold mt-0.5" data-violation-text></div>
                                    @endif
                                </td>
                                @if($canManage)
                                    <td class="px-4 py-3 text-right">
                                        @if($r['status_code'] === 'TERKUNCI')
                                            <button type="button"
                                                    data-quick-student="{{ $r['student']->id }}"
                                                    data-action="reset_login"
                                                    data-risky="0"
                                                    aria-label="Buka kunci login untuk {{ $studentName }}"
                                                    class="mon-quick-btn inline-flex items-center gap-1 min-h-[36px] px-2.5 py-1 border-2 border-black rounded-md bg-[#D3F9D8] hover:bg-[#b2f2bb] text-slate-900 text-[11px] font-bold cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black">
                                                &#128275; Buka Kunci
                                            </button>
                                        @elseif($r['status_code'] === 'SEDANG')
                                            <button type="button"
                                                    data-quick-student="{{ $r['student']->id }}"
                                                    data-action="force_finish"
                                                    data-risky="1"
                                                    data-confirm-title="Paksa Selesai Ujian {{ $studentName }}?"
                                                    data-confirm-desc="Sesi ujian peserta ini akan langsung ditutup dan nilai dihitung otomatis."
                                                    aria-label="Paksa selesai ujian untuk {{ $studentName }}"
                                                    class="mon-quick-btn inline-flex items-center gap-1 min-h-[36px] px-2.5 py-1 border-2 border-black rounded-md bg-[#FFE3E3] hover:bg-[#ffc9c9] text-slate-900 text-[11px] font-bold cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black">
                                                &#127937; Selesai
                                            </button>
                                        @else
                                            <span class="text-[11px] text-slate-500">-</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 7 : 5 }}" class="px-4 py-8 text-center text-slate-600 font-bold">Tidak ada peserta pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>

        {{-- Native accessible confirmation dialog --}}
        <dialog id="monitoringConfirmDialog" aria-labelledby="confirmDialogTitle"
                style="max-width: 440px; width: min(92vw, 440px);"
                class="m-auto rounded-xl border-2 border-black bg-white p-0 shadow-[6px_6px_0px_0px_#000]">
            <div class="p-5 space-y-4">
                <h1 id="confirmDialogTitle" class="font-heading text-lg font-bold text-slate-900">Konfirmasi Aksi</h1>
                <p id="confirmDialogDesc" class="text-sm text-slate-700 leading-relaxed"></p>
                <p id="confirmDialogCount" class="text-xs font-bold text-slate-900 bg-[#FFF3BF] border border-black rounded-md px-3 py-2"></p>
                <form method="dialog" class="flex items-center justify-end gap-2.5 pt-2">
                    <button type="submit" value="cancel" autofocus
                            class="min-h-[44px] px-4 py-2 border-2 border-black rounded-lg bg-white hover:bg-slate-100 text-slate-900 text-xs font-bold cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black">
                        Batal
                    </button>
                    <button type="submit" value="confirm"
                            class="min-h-[44px] px-4 py-2 border-2 border-black rounded-lg bg-[#FF6B6B] hover:bg-[#fa5252] text-white text-xs font-bold cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black">
                        Ya, Lanjutkan
                    </button>
                </form>
            </div>
        </dialog>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('monitoringActionForm');
    const actionInput = document.getElementById('monitoringActionInput');
    const selectAll = document.getElementById('selectAllMonitoring');
    const countBadge = document.getElementById('selectedCountBadge');
    const selectionAlert = document.getElementById('monitoringSelectionAlert');
    const confirmDialog = document.getElementById('monitoringConfirmDialog');
    const confirmTitle = document.getElementById('confirmDialogTitle');
    const confirmDesc = document.getElementById('confirmDialogDesc');
    const confirmCount = document.getElementById('confirmDialogCount');

    if (!form || !actionInput) return;

    let pendingAction = null;

    function getCheckboxes() {
        return Array.from(form.querySelectorAll('.mon-cb'));
    }

    function updateSelectionState() {
        const cbs = getCheckboxes();
        const checked = cbs.filter(cb => cb.checked);

        if (countBadge) {
            countBadge.textContent = `${checked.length} peserta dipilih`;
            countBadge.classList.toggle('bg-[#FFD43B]', checked.length > 0);
            countBadge.classList.toggle('bg-white', checked.length === 0);
        }

        if (selectAll && cbs.length > 0) {
            selectAll.checked = checked.length === cbs.length;
            selectAll.indeterminate = checked.length > 0 && checked.length < cbs.length;
        }

        cbs.forEach(cb => {
            const row = cb.closest('tr');
            if (row) {
                row.classList.toggle('bg-[#FFF3BF]', cb.checked);
            }
        });

        if (checked.length > 0 && selectionAlert) {
            selectionAlert.classList.add('hidden');
        }
    }

    function triggerAction(action, isRisky, title, desc) {
        const checked = getCheckboxes().filter(cb => cb.checked);
        if (checked.length === 0) {
            selectionAlert?.classList.remove('hidden');
            getCheckboxes()[0]?.focus();
            return;
        }

        if (!isRisky) {
            actionInput.value = action;
            form.submit();
            return;
        }

        pendingAction = action;
        if (confirmTitle) confirmTitle.textContent = title || 'Konfirmasi Aksi';
        if (confirmDesc) confirmDesc.textContent = desc || '';
        if (confirmCount) confirmCount.textContent = `Aksi ini akan diterapkan ke ${checked.length} peserta terpilih.`;

        if (confirmDialog && typeof confirmDialog.showModal === 'function') {
            confirmDialog.showModal();
        } else {
            neoConfirm({ title: title || 'Konfirmasi Aksi', text: desc || '', tone: 'warning' }).then((ok) => {
                if (ok) {
                    actionInput.value = action;
                    form.submit();
                }
            });
        }
    }

    selectAll?.addEventListener('change', function () {
        getCheckboxes().forEach(cb => { cb.checked = selectAll.checked; });
        updateSelectionState();
    });

    form.addEventListener('change', function (e) {
        if (e.target.classList.contains('mon-cb')) {
            updateSelectionState();
        }
    });

    form.querySelectorAll('.mon-action-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            triggerAction(
                btn.dataset.action,
                btn.dataset.risky === '1',
                btn.dataset.confirmTitle,
                btn.dataset.confirmDesc
            );
        });
    });

    form.querySelectorAll('.mon-quick-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const targetId = btn.dataset.quickStudent;
            getCheckboxes().forEach(cb => { cb.checked = (cb.value === targetId); });
            updateSelectionState();
            triggerAction(
                btn.dataset.action,
                btn.dataset.risky === '1',
                btn.dataset.confirmTitle,
                btn.dataset.confirmDesc
            );
        });
    });

    confirmDialog?.addEventListener('close', function () {
        const result = confirmDialog.returnValue;
        confirmDialog.returnValue = '';
        if (result === 'confirm' && pendingAction) {
            actionInput.value = pendingAction;
            pendingAction = null;
            form.submit();
        } else {
            pendingAction = null;
        }
    });

    updateSelectionState();

    // Live 1-second timer ticker + 15-second server sync polling
    function formatHms(sec) {
        const s = Math.max(0, Math.floor(sec));
        const h = String(Math.floor(s / 3600)).padStart(2, '0');
        const m = String(Math.floor((s % 3600) / 60)).padStart(2, '0');
        const r = String(s % 60).padStart(2, '0');
        return `${h}:${m}:${r}`;
    }

    function renderRowTimer(row) {
        const status = row.dataset.status;
        const elapsed = Number(row.dataset.elapsed || 0);
        const remaining = Number(row.dataset.remaining || 0);
        const startedText = row.querySelector('[data-started-text]')?.textContent?.trim();
        const elapsedEl = row.querySelector('[data-elapsed-text]');
        const remEl = row.querySelector('[data-remaining-text]');

        if (elapsedEl && startedText && startedText !== '-') {
            const mins = Math.floor(elapsed / 60);
            elapsedEl.textContent = `${mins} mnt (${formatHms(elapsed)})`;
            elapsedEl.classList.remove('hidden');
        }
        if (remEl) {
            if (status === 'SEDANG') {
                remEl.textContent = `Sisa ${Math.ceil(remaining / 60)} mnt`;
                remEl.classList.remove('hidden');
            } else {
                remEl.classList.add('hidden');
            }
        }
    }

    setInterval(() => {
        document.querySelectorAll('.mon-row[data-status="SEDANG"]').forEach((row) => {
            const total = Number(row.dataset.total || 0);
            let elapsed = Number(row.dataset.elapsed || 0) + 1;
            if (total > 0 && elapsed > total) elapsed = total;
            const remaining = Math.max(0, total - elapsed);
            row.dataset.elapsed = String(elapsed);
            row.dataset.remaining = String(remaining);
            renderRowTimer(row);
        });
    }, 1000);

    @if($selectedSchedule)
    let liveSyncActive = true;
    const toggleBtn = document.getElementById('toggleLiveSyncBtn');
    const lastSyncEl = document.getElementById('liveLastSync');
    const statusPill = document.getElementById('liveSyncStatus');
    const badgeClasses = {
        SELESAI: 'neo-badge bg-emerald-200 text-emerald-950',
        TERKUNCI: 'neo-badge bg-rose-200 text-rose-950',
        SEDANG: 'neo-badge bg-[#FFD43B] text-black',
        BELUM: 'neo-badge bg-slate-200 text-slate-700',
    };

    toggleBtn?.addEventListener('click', () => {
        liveSyncActive = !liveSyncActive;
        toggleBtn.textContent = liveSyncActive ? 'Jeda Sync' : 'Lanjutkan Sync';
        statusPill?.classList.toggle('bg-[#D3F9D8]', liveSyncActive);
        statusPill?.classList.toggle('bg-slate-200', !liveSyncActive);
    });

    async function pollMonitoringLive() {
        if (!liveSyncActive) return;
        try {
            const params = new URLSearchParams({
                cbt_schedule_id: @json((int) $selectedSchedule->id),
                ujian_ruang_id: @json($selectedRuangId ?? ''),
                sesi: @json($selectedSesi ?? ''),
                school_class_id: @json($selectedClassId ?? ''),
                status: @json($selectedStatus ?? 'all'),
            });
            const res = await fetch(@json(route('cbt.manage.monitoring.live')) + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' },
            });
            if (!res.ok) return;
            const data = await res.json();
            if (!data.ok || !Array.isArray(data.rows)) return;

            if (lastSyncEl && data.server_time) {
                lastSyncEl.textContent = data.server_time;
            }

            const byId = new Map(data.rows.map(r => [String(r.student_id), r]));
            document.querySelectorAll('.mon-row').forEach((row) => {
                const item = byId.get(row.dataset.studentId);
                if (!item) return;

                row.dataset.status = item.status_code;
                row.dataset.elapsed = String(item.elapsed_seconds);
                row.dataset.remaining = String(item.remaining_seconds);
                row.dataset.total = String(item.total_seconds);

                const ansCell = row.querySelector('[data-answered-cell]');
                if (ansCell) ansCell.textContent = String(item.answered_count);

                const startedEl = row.querySelector('[data-started-text]');
                if (startedEl) startedEl.textContent = item.started_at || '-';

                const badgeEl = row.querySelector('[data-status-badge]');
                if (badgeEl) {
                    badgeEl.textContent = item.status_code;
                    badgeEl.className = badgeClasses[item.status_code] || badgeClasses.BELUM;
                }

                const violEl = row.querySelector('[data-violation-text]');
                if (violEl) {
                    if (item.is_locked && item.violation_reason) {
                        violEl.textContent = item.violation_reason;
                        violEl.classList.remove('hidden');
                    } else {
                        violEl.classList.add('hidden');
                    }
                }

                renderRowTimer(row);
            });
        } catch (err) {
            // Abaikan error jaringan sesaat agar UI tetap responsif
        }
    }

    setInterval(pollMonitoringLive, 15000);
    @endif
})();
</script>
@endpush
