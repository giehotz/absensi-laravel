@extends('layouts.cbt')
@section('title', 'Monitoring & Reset Peserta')
@section('heading', 'Monitoring & Reset Peserta')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight">Monitoring Status &amp; Reset Peserta</h1>
        <p class="text-sm font-medium text-slate-600 mt-1">Pantau progres ujian secara real-time, buka kunci sesi, reset waktu, atau selesaikan paksa.</p>
    </div>

    <form method="GET" action="{{ route('cbt.manage.monitoring.index') }}" class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="lg:col-span-2">
            <label for="cbt_schedule_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Jadwal CBT Aktif</label>
            <select id="cbt_schedule_id" name="cbt_schedule_id" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white">
                @forelse($schedules as $sch)
                    <option value="{{ $sch->id }}" @selected((int) $selectedScheduleId === (int) $sch->id)>
                        {{ $sch->questionBank?->subject?->name }} ({{ $sch->ujianJenis?->kode_jenis }}) — {{ $sch->start_date?->format('d/m H:i') }}
                    </option>
                @empty
                    <option value="">Belum ada jadwal CBT aktif</option>
                @endforelse
            </select>
        </div>

        <div>
            <label for="ujian_ruang_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Ruang Ujian</label>
            <select id="ujian_ruang_id" name="ujian_ruang_id" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white">
                <option value="">Semua Ruang</option>
                @foreach($ruangList as $ruang)
                    <option value="{{ $ruang->id }}" @selected((int) $selectedRuangId === (int) $ruang->id)>{{ $ruang->nama_ruang }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="sesi" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Sesi</label>
            <select id="sesi" name="sesi" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white">
                <option value="">Semua Sesi</option>
                @foreach($sesiList as $s)
                    <option value="{{ $s->sesi_ke }}" @selected((int) $selectedSesi === (int) $s->sesi_ke)>{{ $s->nama_sesi }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="status" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Status</label>
            <select id="status" name="status" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white">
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
        <form method="POST" action="{{ route('cbt.manage.monitoring.action') }}" class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-hidden">
            @csrf
            <input type="hidden" name="cbt_schedule_id" value="{{ $selectedSchedule->id }}">

            @if($canManage)
                <div class="p-4 border-b-2 border-black bg-[#FFF9DB] flex flex-wrap items-center justify-between gap-3">
                    <div class="text-xs font-black text-black">
                        Total Peserta Ditampilkan: <span class="font-mono">{{ $rows->count() }}</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <select name="action" required class="neo-input text-xs font-bold bg-white">
                            <option value="reset_login">🔓 Reset Login (Buka Kunci)</option>
                            <option value="reset_timer_continue">⏱️ Reset Timer: Lanjutkan Sisa Waktu</option>
                            <option value="reset_timer_zero">🔄 Reset Timer: Dari 0 Menit</option>
                            <option value="repeat_exam">♻️ Ulangi Ujian (Hapus Jawaban &amp; Acak Ulang)</option>
                            <option value="force_finish">🏁 Paksa Selesai Ujian</option>
                        </select>
                        <button type="submit" class="neo-btn bg-[#5294FF] text-white px-4 py-2 text-xs font-black cursor-pointer">
                            Terapkan ke Terpilih
                        </button>
                    </div>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="min-w-full text-xs">
                    <thead class="bg-[#0F172A] text-white uppercase tracking-wider">
                        <tr>
                            @if($canManage)
                                <th class="px-3 py-3 text-center w-10">
                                    <input type="checkbox" onclick="document.querySelectorAll('.mon-cb').forEach(c => c.checked = this.checked)">
                                </th>
                            @endif
                            <th class="px-4 py-3 text-left">Nama Peserta &amp; NIS</th>
                            <th class="px-4 py-3 text-left">Kelas / Ruang / Sesi</th>
                            <th class="px-4 py-3 text-center">Terjawab</th>
                            <th class="px-4 py-3 text-center">Mulai / Durasi</th>
                            <th class="px-4 py-3 text-center">Status</th>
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
                            @endphp
                            <tr class="hover:bg-slate-50">
                                @if($canManage)
                                    <td class="px-3 py-3 text-center">
                                        <input type="checkbox" name="student_ids[]" value="{{ $r['student']->id }}" class="mon-cb">
                                    </td>
                                @endif
                                <td class="px-4 py-3">
                                    <div class="font-black text-black">{{ $r['student']->user?->name ?? '-' }}</div>
                                    <div class="font-mono text-[10px] text-slate-500">NIS: {{ $r['student']->nis }} {{ $r['peserta'] ? '· No: '.$r['peserta']->nomor_peserta : '' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold">{{ $r['student']->schoolClass?->name ?? '-' }}</div>
                                    <div class="text-[10px] text-slate-500">
                                        {{ $r['peserta']?->ruang?->nama_ruang ?? '-' }} · Sesi {{ $r['peserta']?->sesi ?? '-' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center font-mono font-bold">{{ $r['answered_count'] }}</td>
                                <td class="px-4 py-3 text-center font-mono text-[11px]">
                                    {{ $r['duration']?->started_at?->format('H:i:s') ?? '-' }}
                                    @if($r['duration'])
                                        <span class="block text-[10px] text-slate-500">{{ $r['duration']->elapsed_time ?? '00:00:00' }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="neo-badge {{ $badge }}">{{ $r['status_code'] }}</span>
                                    @if($r['is_locked'] && $r['log']?->violation_reason)
                                        <div class="text-[10px] text-rose-700 font-bold mt-0.5">{{ $r['log']->violation_reason }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500 font-bold">Tidak ada peserta pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>
    @endif
</div>
@endsection
