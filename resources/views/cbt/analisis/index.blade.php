@extends('layouts.cbt')
@section('title', 'Analisis Butir Soal')
@section('heading', 'Analisis Butir Soal')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight">Analisis Butir Soal (PG)</h1>
            <p class="text-sm font-medium text-slate-600 mt-1">Tingkat Kesukaran (P), Daya Pembeda (D), dan Validitas Pearson (r) secara otomatis.</p>
        </div>

        @if($selectedSchedule)
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('cbt.manage.analisis.export', $selectedSchedule) }}" class="neo-btn bg-emerald-300 text-black text-xs px-3 py-2">
                    Ekspor Excel
                </a>
                <a href="{{ route('cbt.manage.cetak.analisis', $selectedSchedule) }}" target="_blank" class="neo-btn bg-[#FFD43B] text-black text-xs px-3 py-2">
                    Cetak Analisis Butir
                </a>
            </div>
        @endif
    </div>

    <form method="GET" action="{{ route('cbt.manage.analisis.index') }}" class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4">
        <label for="cbt_schedule_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Pilih Jadwal CBT</label>
        <select id="cbt_schedule_id" name="cbt_schedule_id" onchange="this.form.submit()" class="neo-input w-full md:w-1/2 text-xs bg-white">
            @forelse($schedules as $sch)
                <option value="{{ $sch->id }}" @selected($selectedSchedule && (int) $selectedSchedule->id === (int) $sch->id)>
                    {{ $sch->questionBank?->subject?->name ?? 'Mapel' }} ({{ $sch->ujianJenis?->kode_jenis ?? '-' }}) — {{ $sch->start_date?->format('d/m/Y H:i') }}
                </option>
            @empty
                <option value="">Belum ada jadwal CBT</option>
            @endforelse
        </select>
    </form>

    @if($selectedSchedule)
        @include('cbt.partials._recap_lock_banner', [
            'schedule' => $selectedSchedule,
            'lockContext' => $lockContext ?? [],
        ])
    @endif

    @if($selectedSchedule && $analysis)
        @php
            $summary = $analysis['summary'] ?? [];
            $avgP = (float) ($summary['avg_p'] ?? 0);
            $avgD = (float) ($summary['avg_d'] ?? 0);
            $alpha = (float) ($summary['reliability'] ?? 0);
            $avgPLabel = $avgP >= 0.70 ? 'Cenderung Mudah' : ($avgP >= 0.30 ? 'Seimbang / Sedang' : 'Cenderung Sukar');
            $avgDLabel = $avgD >= 0.30 ? 'Baik' : ($avgD >= 0.20 ? 'Cukup' : 'Lemah');
        @endphp
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000] space-y-1">
                <div class="text-[11px] font-black uppercase text-slate-500">Responden</div>
                <div class="text-2xl font-black text-black">{{ $analysis['respondent_count'] }} siswa</div>
                <p class="text-[11px] text-slate-600 leading-snug">
                    Peserta yang sudah selesai ujian. Kelompok Atas (27%) &amp; Bawah (27%) masing-masing <strong>{{ $analysis['bagi_daya'] }} siswa</strong>.
                </p>
            </div>

            <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000] space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-black uppercase text-slate-500">Reliabilitas (Alpha)</span>
                    <span class="px-2 py-0.5 text-[10px] font-black border border-black rounded {{ $alpha >= 0.70 ? 'bg-emerald-100 text-emerald-900' : ($alpha >= 0.40 ? 'bg-amber-100 text-amber-900' : 'bg-rose-100 text-rose-900') }}">
                        {{ $summary['reliability_label'] ?? '-' }}
                    </span>
                </div>
                <div class="text-2xl font-black text-indigo-700">{{ number_format($alpha, 3) }}</div>
                <p class="text-[11px] text-slate-600 leading-snug">
                    Mengukur konsistensi antar butir soal (ideal <strong>&ge; 0.70</strong>).
                    @if($alpha <= 0)
                        <span class="text-rose-700 font-semibold">Nilai &le; 0 berarti jawaban siswa antar soal tidak konsisten / acak (atau data simulasi).</span>
                    @endif
                </p>
            </div>

            <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000] space-y-1">
                <div class="text-[11px] font-black uppercase text-slate-500">Rata-rata Kesukaran (P) &amp; Daya Pembeda (D)</div>
                <div class="text-xl font-black text-black">
                    P: {{ number_format($avgP, 2) }} <span class="text-xs font-bold text-slate-600">({{ $avgPLabel }})</span>
                    · D: {{ number_format($avgD, 2) }} <span class="text-xs font-bold text-slate-600">({{ $avgDLabel }})</span>
                </div>
                <p class="text-[11px] text-slate-600 leading-snug">
                    <strong>P</strong> = proporsi siswa benar (ideal 0.30–0.70). <strong>D</strong> = selisih benar Kelompok Atas vs Bawah (ideal &ge; 0.20).
                </p>
            </div>

            <div class="bg-[#D3F9D8] border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000] space-y-1">
                <div class="text-[11px] font-black uppercase text-emerald-900">Layak Simpan</div>
                <div class="text-2xl font-black text-emerald-950">{{ $summary['layak_count'] ?? 0 }} soal</div>
                <p class="text-[11px] text-emerald-900 leading-snug">
                    Tingkat kesukaran seimbang, daya pembeda baik, valid, dan semua pengecoh berfungsi.
                </p>
            </div>

            <div class="bg-[#FFF3BF] border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000] space-y-1">
                <div class="text-[11px] font-black uppercase text-amber-900">Perlu Revisi</div>
                <div class="text-2xl font-black text-amber-950">{{ $summary['revisi_count'] ?? 0 }} soal</div>
                <p class="text-[11px] text-amber-900 leading-snug">
                    Terlalu mudah (&gt; 0.85), terlalu sukar (&lt; 0.20), atau ada pengecoh mati (dipilih &lt; 5% siswa).
                </p>
            </div>

            <div class="bg-[#FFE3E3] border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000] space-y-1">
                <div class="text-[11px] font-black uppercase text-rose-900">Bermasalah</div>
                <div class="text-2xl font-black text-rose-950">{{ $summary['bermasalah_count'] ?? 0 }} soal</div>
                <p class="text-[11px] text-rose-900 leading-snug">
                    Daya pembeda jelek (&lt; 0.20) atau terdeteksi dugaan salah kunci jawaban. Klik <strong>Detail</strong> untuk cek.
                </p>
            </div>
        </div>

        <details class="bg-[#F8FAFC] border-2 border-black rounded-lg p-3.5 text-xs">
            <summary class="font-black text-black cursor-pointer select-none">
                ℹ️ Panduan Singkat: Dari Mana Angka-Angka Ini Dihitung?
            </summary>
            <div class="mt-2.5 grid grid-cols-1 md:grid-cols-2 gap-3 text-slate-700 leading-relaxed">
                <div>
                    <strong>1. Reliabilitas (Cronbach's Alpha / KR-20):</strong><br>
                    Dihitung dari perbandingan variasi skor tiap soal terhadap variasi total nilai seluruh siswa. Semakin konsisten siswa yang nilainya tinggi menjawab benar di tiap soal, nilainya mendekati <strong>1.00</strong> (Tinggi &ge; 0.70, Sedang &ge; 0.40, Rendah &lt; 0.40). Nilai negatif muncul jika variasi jawaban tiap soal lebih besar daripada variasi total skor (misal: jawaban acak).
                </div>
                <div>
                    <strong>2. Kesukaran (P), Daya Pembeda (D), &amp; Validitas (r):</strong><br>
                    <strong>P</strong> = (Jumlah benar) &divide; {{ $analysis['respondent_count'] }} responden.<br>
                    <strong>D</strong> = (Proporsi benar 27% Kelompok Atas) &minus; (Proporsi benar 27% Kelompok Bawah).<br>
                    <strong>Pearson r</strong> = Korelasi skor butir soal dengan total nilai siswa; dinyatakan <strong>Valid</strong> jika r &ge; r Tabel (<strong>{{ number_format((float) $analysis['r_table'], 3) }}</strong>).
                </div>
            </div>
        </details>

        <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-x-auto">
            @php
                $typeLabels = [1 => 'PG', 2 => 'Kompleks', 3 => 'Jodoh', 4 => 'Isian', 5 => 'Esai'];
            @endphp
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-900 text-white uppercase text-[11px] font-black">
                        <th class="px-3 py-3 border-r border-slate-700 text-center">Tipe</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-center">No. Soal</th>
                        <th class="px-3 py-3 border-r border-slate-700">Cuplikan Soal</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Indeks P</th>
                        <th class="px-3 py-3 border-r border-slate-700">Kesukaran</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Daya Pembeda (D)</th>
                        <th class="px-3 py-3 border-r border-slate-700">Kualitas D</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Pearson r</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-center">Validitas</th>
                        <th class="px-3 py-3 border-r border-slate-700">Rekomendasi</th>
                        <th class="px-3 py-3 text-center">Detail &amp; Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-medium">
                    @forelse($analysis['items'] as $item)
                        <tr class="hover:bg-amber-50/60">
                            <td class="px-3 py-2.5 border-r border-slate-200 text-center font-bold">{{ $typeLabels[$item['question_type']] ?? '-' }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-center font-black">
                                {{ $item['question_number'] }}
                                @if($item['needs_revision'])
                                    <span class="block text-[9px] px-1 bg-amber-200 border border-black rounded mt-0.5">Revisi</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-slate-700">
                                {{ $item['question_excerpt'] ?: '-' }}
                                @if($item['wrong_key_suspected'])
                                    <div class="text-[10px] font-black text-rose-700 mt-0.5">⚠️ Dugaan Salah Kunci (pengecoh lebih tinggi di kelompok atas)</div>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right font-mono">{{ number_format((float) $item['p_value'], 3) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200">{{ $item['p_label'] }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right font-mono">{{ number_format((float) $item['d_value'], 3) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200">{{ $item['d_label'] }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right font-mono">{{ number_format((float) $item['r_value'], 3) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-center whitespace-nowrap">
                                @if($item['is_valid'])
                                    <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 bg-emerald-100 border border-emerald-700 text-emerald-900 rounded font-bold text-[11px]">Valid</span>
                                @else
                                    <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 bg-rose-100 border border-rose-700 text-rose-900 rounded font-bold text-[11px]">Tidak Valid</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 border-r border-slate-200 font-bold text-[11px]">{{ $item['recommendation'] }}</td>
                            <td class="px-3 py-2.5 text-center">
                                <button type="button"
                                        onclick="document.getElementById('detail_q_{{ $item['cbt_question_id'] }}').classList.toggle('hidden')"
                                        class="px-2.5 py-1 bg-[#E7F5FF] hover:bg-blue-200 border border-black rounded text-[11px] font-black cursor-pointer">
                                    Detail
                                </button>
                            </td>
                        </tr>
                        <tr id="detail_q_{{ $item['cbt_question_id'] }}" class="hidden bg-slate-50">
                            <td colspan="11" class="p-4 border-b-2 border-black space-y-3">
                                @if(! empty($item['distractors']))
                                    <div>
                                        <div class="text-[11px] font-black uppercase text-slate-700 mb-1.5">Distribusi Pengecoh (Kunci: {{ $item['correct_key'] ?: '-' }})</div>
                                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                                            @foreach($item['distractors'] as $dist)
                                                <div class="p-2 rounded border border-black {{ $dist['is_key'] ? 'bg-emerald-100' : ($dist['is_dead'] ? 'bg-amber-50' : 'bg-white') }}">
                                                    <div class="font-black text-xs">
                                                        Opsi {{ $dist['key'] }}
                                                        @if($dist['is_key']) <span class="text-emerald-800">(Kunci)</span> @endif
                                                        @if($dist['is_dead']) <span class="text-amber-800">(Mati)</span> @endif
                                                    </div>
                                                    <div class="text-[11px] text-slate-700">Total: <strong>{{ $dist['total_pct'] }}%</strong> ({{ $dist['total_count'] }})</div>
                                                    <div class="text-[10px] text-slate-500">Atas: {{ $dist['upper_pct'] }}% · Bawah: {{ $dist['lower_pct'] }}%</div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if($canWrite)
                                    <div class="flex flex-wrap items-end justify-between gap-3 pt-2 border-t border-slate-300">
                                        <form method="POST" action="{{ route('cbt.manage.analisis.flag', ['schedule' => $selectedSchedule->id, 'question' => $item['cbt_question_id']]) }}" class="flex flex-wrap items-end gap-2">
                                            @csrf
                                            <input type="hidden" name="needs_revision" value="{{ $item['needs_revision'] ? 0 : 1 }}">
                                            @if(! $item['needs_revision'])
                                                <input type="text" name="revision_note" placeholder="Catatan revisi soal..." class="neo-input text-xs bg-white w-56">
                                            @endif
                                            <button type="submit" class="px-3 py-1.5 border-2 border-black rounded text-xs font-black {{ $item['needs_revision'] ? 'bg-slate-200' : 'bg-[#FFD43B]' }} cursor-pointer">
                                                {{ $item['needs_revision'] ? 'Hapus Tanda Revisi' : 'Tandai Perlu Revisi' }}
                                            </button>
                                        </form>

                                        @if(! $selectedSchedule->is_recapped)
                                            <div class="flex flex-wrap items-end gap-2">
                                                @if((int) $item['question_type'] === 1)
                                                    <form method="POST" action="{{ route('cbt.manage.analisis.regrade', ['schedule' => $selectedSchedule->id, 'question' => $item['cbt_question_id']]) }}" class="flex items-center gap-1.5" data-confirm="Ubah kunci jawaban dan hitung ulang nilai seluruh siswa?">
                                                        @csrf
                                                        <input type="hidden" name="action" value="change_key">
                                                        <select name="new_key" class="neo-input text-xs bg-white">
                                                            @foreach(($item['option_keys'] ?? ['A','B','C','D']) as $ok)
                                                                <option value="{{ $ok }}" @selected($ok === $item['correct_key'])>Kunci {{ $ok }}</option>
                                                            @endforeach
                                                        </select>
                                                        <button type="submit" class="px-3 py-1.5 bg-[#74C0FC] border-2 border-black rounded text-xs font-black cursor-pointer">
                                                            Re-grade Kunci
                                                        </button>
                                                    </form>
                                                @endif
                                                <form method="POST" action="{{ route('cbt.manage.analisis.regrade', ['schedule' => $selectedSchedule->id, 'question' => $item['cbt_question_id']]) }}" data-confirm="Jadikan soal ini BONUS (semua peserta benar) dan hitung ulang?">
                                                    @csrf
                                                    <input type="hidden" name="action" value="bonus_all">
                                                    <button type="submit" class="px-3 py-1.5 bg-[#20C997] border-2 border-black rounded text-xs font-black cursor-pointer">
                                                        Bonuskan Soal
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-4 py-8 text-center text-slate-500 font-bold">
                                Belum ada data soal yang dikerjakan pada jadwal ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(! empty($analysis['classes']))
            <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-x-auto p-4 space-y-3">
                <h2 class="text-sm font-black uppercase text-black">Perbandingan Capaian Antar Rombel Setingkat (%)</h2>
                <table class="w-full text-left border-collapse text-xs border border-black">
                    <thead class="bg-slate-100 font-black">
                        <tr>
                            <th class="px-3 py-2 border border-black">No. Soal</th>
                            @foreach($analysis['classes'] as $cls)
                                <th class="px-3 py-2 border border-black text-center">{{ $cls['name'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($analysis['items'] as $item)
                            <tr>
                                <td class="px-3 py-1.5 border border-black font-bold">Soal #{{ $item['question_number'] }}</td>
                                @foreach($analysis['classes'] as $cls)
                                    @php $rate = $item['class_rates'][$cls['id']] ?? null; @endphp
                                    <td class="px-3 py-1.5 border border-black text-center font-mono {{ $rate !== null && $rate < 50 ? 'bg-rose-50 font-bold text-rose-800' : '' }}">
                                        {{ $rate !== null ? number_format((float) $rate, 1).'%' : '-' }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @else
        <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-8 text-center text-slate-500 font-bold">
            Belum ada jadwal CBT yang tersedia.
        </div>
    @endif
</div>
@endsection
