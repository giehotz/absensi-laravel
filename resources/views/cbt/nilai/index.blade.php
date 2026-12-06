@extends('layouts.cbt')
@section('title', 'Nilai & Katrol CBT')
@section('heading', 'Nilai & Katrol CBT')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight">Rekap Nilai, Katrol &amp; Koreksi</h1>
            <p class="text-sm font-medium text-slate-600 mt-1">Lihat hasil nilai peserta per jadwal CBT, hitung ulang, terapkan katrol nilai, atau koreksi jawaban isian/esai.</p>
        </div>

        @if($selectedSchedule)
            <div class="flex flex-wrap items-center gap-2">
                @if($manualTotalCount > 0)
                    <a href="{{ route('cbt.manage.koreksi.by-question', $selectedSchedule) }}" class="neo-btn bg-[#74C0FC] text-black text-xs px-3 py-2">
                        Koreksi per Soal ({{ $manualTotalCount - $manualPendingCount }}/{{ $manualTotalCount }})
                    </a>
                @endif
                <a href="{{ route('cbt.manage.nilai.export', $selectedSchedule) }}" class="neo-btn bg-emerald-300 text-black text-xs px-3 py-2">
                    Ekspor Excel
                </a>
                <a href="{{ route('cbt.manage.nilai.export-remedial', $selectedSchedule) }}" class="neo-btn bg-rose-200 text-black text-xs px-3 py-2">
                    Ekspor Remedial / Susulan
                </a>
                <a href="{{ route('cbt.manage.cetak.nilai', ['schedule' => $selectedSchedule->id, 'school_class_id' => $selectedClassId]) }}" target="_blank" class="neo-btn bg-[#FFD43B] text-black text-xs px-3 py-2">
                    Cetak Daftar Nilai
                </a>
                <a href="{{ route('cbt.manage.cetak.berita-acara', $selectedSchedule) }}" target="_blank" class="neo-btn bg-white text-black text-xs px-3 py-2">
                    Berita Acara
                </a>
            </div>
        @endif
    </div>

    <form method="GET" action="{{ route('cbt.manage.nilai.index') }}" class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <input type="hidden" name="status_filter" value="{{ $statusFilter }}">
        <div class="lg:col-span-2">
            <label for="cbt_schedule_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Jadwal CBT</label>
            <select id="cbt_schedule_id" name="cbt_schedule_id" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white">
                @forelse($schedules as $sch)
                    <option value="{{ $sch->id }}" @selected($selectedSchedule && (int) $selectedSchedule->id === (int) $sch->id)>
                        {{ $sch->questionBank?->subject?->name ?? 'Mapel' }} ({{ $sch->ujianJenis?->kode_jenis ?? '-' }}) — {{ $sch->start_date?->format('d/m/Y H:i') }}
                    </option>
                @empty
                    <option value="">Belum ada jadwal CBT</option>
                @endforelse
            </select>
        </div>

        <div>
            <label for="school_class_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Filter Kelas</label>
            <select id="school_class_id" name="school_class_id" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white">
                <option value="">Semua Kelas</option>
                @foreach($classList as $cls)
                    <option value="{{ $cls->id }}" @selected((int) $selectedClassId === (int) $cls->id)>{{ $cls->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="sort" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Urutkan</label>
            <select id="sort" name="sort" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white">
                <option value="class_name_asc" @selected($sort === 'class_name_asc')>Kelas A–Z, Nama A–Z (Default)</option>
                <option value="name_asc" @selected($sort === 'name_asc')>Nama A–Z</option>
                <option value="score_desc" @selected($sort === 'score_desc')>Total Nilai Tertinggi → Terendah</option>
            </select>
        </div>

        <div>
            <label for="search" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Cari Siswa / NISN</label>
            <div class="flex gap-2">
                <input id="search" type="text" name="search" value="{{ $search }}" placeholder="Nama atau NISN..." class="neo-input w-full text-xs bg-white">
                <button type="submit" class="neo-btn bg-slate-900 text-white text-xs px-3 py-1.5 shrink-0">Cari</button>
            </div>
        </div>
    </form>

    @if($selectedSchedule)
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
                <div class="text-[11px] font-black uppercase text-slate-500">Jumlah Nilai</div>
                <div class="text-2xl font-black mt-1">{{ $katrolSummary['count'] }}</div>
            </div>
            <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
                <div class="text-[11px] font-black uppercase text-slate-500">Nilai Terendah</div>
                <div class="text-2xl font-black mt-1 text-rose-600">{{ number_format($katrolSummary['actual_min'], 2) }}</div>
            </div>
            <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
                <div class="text-[11px] font-black uppercase text-slate-500">Nilai Tertinggi</div>
                <div class="text-2xl font-black mt-1 text-emerald-600">{{ number_format($katrolSummary['actual_max'], 2) }}</div>
            </div>
            <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
                <div class="text-[11px] font-black uppercase text-slate-500">Rata-Rata</div>
                <div class="text-2xl font-black mt-1 text-indigo-600">{{ number_format($katrolSummary['avg'], 2) }}</div>
            </div>
        </div>

        @if($manualPendingCount > 0)
            <div class="p-3.5 bg-[#FFF3BF] border-2 border-black rounded-lg shadow-[3px_3px_0px_0px_#000] flex flex-wrap items-center justify-between gap-2 text-xs font-bold text-amber-950">
                <span>⚠️ Masih ada <strong>{{ $manualPendingCount }}</strong> jawaban isian/esai yang belum dikoreksi manual sebelum rekap final.</span>
                <a href="{{ route('cbt.manage.koreksi.by-question', ['schedule' => $selectedSchedule->id, 'ungraded_only' => 1]) }}" class="px-3 py-1 bg-white border-2 border-black rounded font-black text-black hover:bg-slate-100">
                    Koreksi Sekarang &rarr;
                </a>
            </div>
        @endif

        @if($selectedSchedule->is_recapped)
            <div class="p-3 bg-indigo-100 border-2 border-black rounded-lg text-xs font-black text-indigo-950">
                🔒 Jadwal ini sudah direkap/dikunci (`is_recapped`). Perubahan koreksi, katrol, dan hitung ulang dinonaktifkan.
            </div>
        @endif

        @if($canWrite)
            <div class="bg-amber-50 border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                    <form id="formKatrol" method="POST" action="{{ route('cbt.manage.nilai.katrol', $selectedSchedule) }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <div>
                            <label for="katrol_method" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Metode Katrol</label>
                            <select id="katrol_method" name="method" onchange="toggleKatrolFields()" class="neo-input text-xs bg-white">
                                <option value="linear">Linear (Min–Max)</option>
                                <option value="add">Tambah Poin (+N)</option>
                                <option value="sqrt">Akar Kuadrat (10×√nilai)</option>
                                <option value="floor">Flooring KKTP</option>
                            </select>
                        </div>
                        <div data-katrol-field="linear" class="flex items-end gap-2">
                            <div>
                                <label for="target_min" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Min Baru</label>
                                <input id="target_min" type="number" step="0.01" min="0" max="100" name="target_min" value="{{ old('target_min', 75) }}" class="neo-input w-24 text-xs bg-white">
                            </div>
                            <div>
                                <label for="target_max" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Max Baru</label>
                                <input id="target_max" type="number" step="0.01" min="0" max="100" name="target_max" value="{{ old('target_max', 95) }}" class="neo-input w-24 text-xs bg-white">
                            </div>
                        </div>
                        <div data-katrol-field="add" class="hidden">
                            <label for="katrol_points" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Tambah (+N)</label>
                            <input id="katrol_points" type="number" step="0.01" min="-100" max="100" name="points" value="10" class="neo-input w-24 text-xs bg-white">
                        </div>
                        <div data-katrol-field="floor" class="hidden">
                            <label for="katrol_floor_min" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Batas Minimal</label>
                            <input id="katrol_floor_min" type="number" step="0.01" min="0" max="100" name="floor_min" value="{{ $kkm }}" class="neo-input w-24 text-xs bg-white">
                        </div>

                        <button type="button" onclick="previewKatrol()" class="neo-btn bg-white text-black text-xs px-3 py-2">
                            Simulasikan
                        </button>
                        <button type="submit" class="neo-btn bg-[#FFD43B] text-black text-xs px-4 py-2">
                            Terapkan Katrol
                        </button>
                    </form>

                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('cbt.manage.nilai.katrol.reset', $selectedSchedule) }}" data-confirm="Kembalikan semua nilai katrol ke nilai asli?">
                            @csrf
                            <button type="submit" class="neo-btn bg-rose-200 text-black text-xs px-3 py-2">
                                Reset ke Nilai Asli
                            </button>
                        </form>
                        <form method="POST" action="{{ route('cbt.manage.nilai.recalculate', $selectedSchedule) }}">
                            @csrf
                            <button type="submit" class="neo-btn bg-white text-black text-xs px-3 py-2">
                                Hitung Ulang Nilai
                            </button>
                        </form>
                        <form method="POST" action="{{ route('cbt.manage.rekap.store') }}">
                            @csrf
                            <input type="hidden" name="cbt_schedule_id" value="{{ $selectedSchedule->id }}">
                            <button type="submit" class="neo-btn bg-indigo-600 text-white text-xs px-3 py-2">
                                Simpan Snapshot Rekap
                            </button>
                        </form>
                    </div>
                </div>

                <div id="katrolPreviewBox" class="hidden bg-white border-2 border-black rounded-lg p-3 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-black">
                        <span>Pratinjau Simulasi Katrol (Belum Disimpan)</span>
                        <span id="katrolPreviewSummary" class="text-indigo-700"></span>
                    </div>
                    <div class="max-h-52 overflow-y-auto border border-black rounded">
                        <table class="w-full text-[11px] text-left border-collapse">
                            <thead class="bg-slate-100 border-b border-black font-black">
                                <tr>
                                    <th class="px-2.5 py-1.5">Siswa</th>
                                    <th class="px-2.5 py-1.5">Kelas</th>
                                    <th class="px-2.5 py-1.5 text-right">Asli</th>
                                    <th class="px-2.5 py-1.5 text-right">Simulasi</th>
                                    <th class="px-2.5 py-1.5 text-right">+Δ</th>
                                </tr>
                            </thead>
                            <tbody id="katrolPreviewBody" class="divide-y divide-slate-200"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        <div class="flex flex-wrap items-center gap-2">
            @php
                $baseFilterParams = ['cbt_schedule_id' => $selectedSchedule->id, 'school_class_id' => $selectedClassId, 'search' => $search, 'sort' => $sort];
            @endphp
            <a href="{{ route('cbt.manage.nilai.index', array_merge($baseFilterParams, ['status_filter' => 'all'])) }}"
               class="px-3 py-1.5 text-xs font-black border-2 border-black rounded-lg {{ $statusFilter === 'all' ? 'bg-[#FFD43B] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-white text-slate-700' }}">
                Semua Peserta ({{ $katrolSummary['count'] }})
            </a>
            <a href="{{ route('cbt.manage.nilai.index', array_merge($baseFilterParams, ['status_filter' => 'remedial'])) }}"
               class="px-3 py-1.5 text-xs font-black border-2 border-black rounded-lg {{ $statusFilter === 'remedial' ? 'bg-[#FFE3E3] text-rose-950 shadow-[2px_2px_0px_0px_#000]' : 'bg-white text-slate-700' }}">
                Remedial &lt; KKTP {{ $kkm }} ({{ $remedialCount }})
            </a>
            <a href="{{ route('cbt.manage.nilai.index', array_merge($baseFilterParams, ['status_filter' => 'not_started'])) }}"
               class="px-3 py-1.5 text-xs font-black border-2 border-black rounded-lg {{ $statusFilter === 'not_started' ? 'bg-[#FFF3BF] text-amber-950 shadow-[2px_2px_0px_0px_#000]' : 'bg-white text-slate-700' }}">
                Belum Mengerjakan / Susulan ({{ $notStartedCount }})
            </a>
        </div>

        @if($statusFilter === 'not_started')
            <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-900 text-white uppercase text-[11px] font-black">
                            <th class="px-3 py-3 border-r border-slate-700">No</th>
                            <th class="px-3 py-3 border-r border-slate-700">Nama Siswa</th>
                            <th class="px-3 py-3 border-r border-slate-700">NISN</th>
                            <th class="px-3 py-3 border-r border-slate-700">Kelas</th>
                            <th class="px-3 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-medium">
                        @forelse($notStartedStudents as $idx => $st)
                            <tr class="hover:bg-amber-50/60">
                                <td class="px-3 py-2.5 border-r border-slate-200">{{ $idx + 1 }}</td>
                                <td class="px-3 py-2.5 border-r border-slate-200 font-bold">{{ $st->user?->name ?? '-' }}</td>
                                <td class="px-3 py-2.5 border-r border-slate-200 font-mono">{{ $st->nisn ?? '-' }}</td>
                                <td class="px-3 py-2.5 border-r border-slate-200">{{ $st->schoolClass?->name ?? '-' }}</td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="px-2 py-0.5 bg-[#FFF3BF] border border-black rounded text-[10px] font-black">Susulan / Belum Selesai</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-emerald-700 font-bold">
                                    Seluruh siswa target pada jadwal ini sudah menyelesaikan ujian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else

        <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-900 text-white uppercase text-[11px] font-black">
                        <th class="px-3 py-3 border-r border-slate-700">No</th>
                        <th class="px-3 py-3 border-r border-slate-700">Nama Siswa</th>
                        <th class="px-3 py-3 border-r border-slate-700">Kelas</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-center">PG Benar</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">PG</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Kompleks</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Jodoh</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Isian</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Esai</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Total</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Katrol</th>
                        <th class="px-3 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-medium">
                    @forelse($scores as $idx => $row)
                        <tr class="hover:bg-amber-50/60">
                            <td class="px-3 py-2.5 border-r border-slate-200">{{ $idx + 1 }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200">
                                <div class="font-bold text-slate-900">{{ $row->student?->user?->name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-500">NISN: {{ $row->student?->nisn ?? '-' }}</div>
                            </td>
                            <td class="px-3 py-2.5 border-r border-slate-200">{{ $row->student?->schoolClass?->name ?? '-' }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-center font-bold">{{ $row->pg_correct }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->pg_score, 2) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->kompleks_score, 2) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->jodohkan_score, 2) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->isian_score, 2) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->esai_score, 2) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right font-black text-slate-900">{{ number_format((float) $row->total_score, 2) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right font-black text-indigo-700">
                                {{ $row->katrol_score !== null ? number_format((float) $row->katrol_score, 2) : '-' }}
                            </td>
                            <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                @if($row->student)
                                    <a href="{{ route('cbt.manage.koreksi.show', ['schedule' => $selectedSchedule->id, 'student' => $row->student->id]) }}"
                                       class="inline-block px-2.5 py-1 bg-[#FFD43B] border border-black rounded font-bold text-[11px] hover:bg-amber-300">
                                        Koreksi
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="px-4 py-8 text-center text-slate-500 font-bold">
                                Belum ada data nilai untuk jadwal ini. Klik "Hitung Ulang Semua Nilai" jika ujian sudah diselesaikan peserta.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @endif

        @if($gradeAudits->isNotEmpty())
            <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 space-y-2">
                <h2 class="text-xs font-black uppercase text-slate-700">Riwayat Audit Katrol &amp; Koreksi Terbaru</h2>
                <ul class="divide-y divide-slate-200 text-xs">
                    @foreach($gradeAudits as $audit)
                        <li class="py-1.5 flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold text-slate-800">{{ $audit->summary }}</span>
                            <span class="text-[11px] text-slate-500">{{ $audit->actor?->name ?? 'Sistem' }} · {{ $audit->created_at?->format('d/m/Y H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    @else
        <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-8 text-center text-slate-500 font-bold">
            Belum ada jadwal CBT yang tersedia.
        </div>
    @endif
</div>

@if($selectedSchedule)
<script>
    function toggleKatrolFields() {
        const method = document.getElementById('katrol_method')?.value || 'linear';
        document.querySelectorAll('[data-katrol-field]').forEach((el) => {
            el.classList.toggle('hidden', el.dataset.katrolField !== method);
        });
    }

    async function previewKatrol() {
        const form = document.getElementById('formKatrol');
        if (!form) return;
        const formData = new FormData(form);
        const res = await fetch(@json(route('cbt.manage.nilai.katrol.preview', $selectedSchedule)), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': formData.get('_token'),
                'Accept': 'application/json',
            },
            body: formData,
        });
        const data = await res.json();
        if (!data.ok) return;

        const p = data.preview;
        document.getElementById('katrolPreviewSummary').textContent =
            `Rata-rata: ${p.before_avg} → ${p.after_avg} · Ketuntasan KKTP (${p.kkm}): ${p.before_pass_pct}% → ${p.after_pass_pct}%`;
        const tbody = document.getElementById('katrolPreviewBody');
        tbody.innerHTML = p.rows.map((r) => `
            <tr>
                <td class="px-2.5 py-1.5 font-bold">${r.student_name}</td>
                <td class="px-2.5 py-1.5">${r.class_name}</td>
                <td class="px-2.5 py-1.5 text-right">${Number(r.raw_score).toFixed(2)}</td>
                <td class="px-2.5 py-1.5 text-right font-black text-indigo-700">${Number(r.after_score).toFixed(2)}</td>
                <td class="px-2.5 py-1.5 text-right font-bold ${r.delta >= 0 ? 'text-emerald-700' : 'text-rose-700'}">${r.delta >= 0 ? '+' : ''}${Number(r.delta).toFixed(2)}</td>
            </tr>
        `).join('');
        document.getElementById('katrolPreviewBox').classList.remove('hidden');
    }

    document.addEventListener('DOMContentLoaded', toggleKatrolFields);
</script>
@endif
@endsection
