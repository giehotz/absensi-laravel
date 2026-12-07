@extends('layouts.supervisi')
@section('title', 'Analisis Hasil Supervisi Global')
@section('page_title', 'Analisis Hasil Supervisi Global')

@section('content')
<style>
    .mwg-progress {
        appearance: none;
        border: 0 solid;
        overflow: clip;
        width: 100%;
        height: 0.75rem;
        border-radius: 9999px;
        background: #e2e8f0;
        box-shadow: inset 0 1px 2px rgb(0 0 0 / 0.12);
    }
    .mwg-progress::-webkit-progress-bar {
        background: transparent;
    }
    .mwg-progress::-webkit-progress-value {
        background: var(--mwg-fill, #5294FF);
        border-radius: 9999px;
        transition: inline-size 0.3s ease;
    }
    .mwg-progress::-moz-progress-bar {
        background: var(--mwg-fill, #5294FF);
        border-radius: 9999px;
        transition: inline-size 0.3s ease;
    }
    .analisis-table-wrapper thead th {
        position: sticky;
        inset-block-start: 0;
        z-index: 2;
    }
    .analisis-table-wrapper tbody th {
        position: sticky;
        inset-inline-start: 0;
        z-index: 1;
    }
</style>

@php
    $kpi = $analysis['kpi'];
    $printQueryBase = [
        'academic_year_id' => $selectedYearId,
        'scope' => $scope,
        'kategori' => $kategori,
        'supervisor_teacher_id' => $selectedSupervisorId,
    ];
@endphp

<!-- 1. Filter Bar & Tombol Aksi Utama -->
<div class="bg-white border-2 border-black rounded-xl p-5 shadow-[4px_4px_0px_0px_#000] space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="text-[11px] font-black uppercase tracking-wider text-slate-500">Rekapitulasi Mutu Madrasah (SK 6334/2021 Bab III C.2)</div>
            <h2 class="font-heading font-black text-base text-black">{{ $analysis['period_label'] }}</h2>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    onclick="openAnalisisPrint()"
                    class="px-4 py-2 bg-[#20C997] hover:bg-[#12b886] text-black text-xs font-black rounded-lg border-2 border-black shadow-[2px_2px_0px_0px_#000] cursor-pointer inline-flex items-center gap-1.5">
                <span>🖨️</span>
                <span>Cetak Laporan Analisis</span>
            </button>
            <a href="{{ route('supervisi.analisis.export', $printQueryBase) }}"
               class="px-4 py-2 bg-[#FFD43B] hover:bg-[#FCC419] text-black text-xs font-black rounded-lg border-2 border-black shadow-[2px_2px_0px_0px_#000] inline-flex items-center gap-1.5">
                <span>📊</span>
                <span>Ekspor Excel</span>
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('supervisi.analisis.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-3 border-t-2 border-black/10">
        <div>
            <label for="filter_academic_year_id" class="block text-[11px] font-black mb-1">Tahun Pelajaran</label>
            <select id="filter_academic_year_id" name="academic_year_id" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs font-bold border-2 border-black rounded-lg bg-white">
                @foreach($academicYears as $yr)
                    <option value="{{ $yr->id }}" {{ (string) $yr->id === (string) $selectedYearId ? 'selected' : '' }}>
                        {{ $yr->name }} ({{ ucfirst($yr->semester) }})
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="filter_scope" class="block text-[11px] font-black mb-1">Cakupan Periode</label>
            <select id="filter_scope" name="scope" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs font-bold border-2 border-black rounded-lg bg-white">
                <option value="semester" {{ $scope === 'semester' ? 'selected' : '' }}>1 Semester (Terpilih)</option>
                <option value="tahun" {{ $scope === 'tahun' ? 'selected' : '' }}>1 Tahun Pelajaran (Ganjil + Genap)</option>
            </select>
        </div>

        <div>
            <label for="filter_kategori" class="block text-[11px] font-black mb-1">Kategori Instrumen</label>
            <select id="filter_kategori" name="kategori" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs font-bold border-2 border-black rounded-lg bg-white">
                <option value="all" {{ $kategori === 'all' ? 'selected' : '' }}>Semua Instrumen Aktif (17 Form)</option>
                <option value="pmm_reguler" {{ $kategori === 'pmm_reguler' ? 'selected' : '' }}>PMM &amp; Reguler (14 Form)</option>
                <option value="kma_6334" {{ $kategori === 'kma_6334' ? 'selected' : '' }}>Resmi KMA 6334/2021 (3 Form)</option>
            </select>
        </div>

        <div>
            <label for="filter_supervisor_id" class="block text-[11px] font-black mb-1">Filter Supervisor</label>
            <select id="filter_supervisor_id" name="supervisor_teacher_id" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs font-bold border-2 border-black rounded-lg bg-white">
                <option value="all" {{ $selectedSupervisorId === 'all' ? 'selected' : '' }}>Semua Supervisor</option>
                @foreach($supervisors as $sup)
                    <option value="{{ $sup->teacher_id }}" {{ (string) $selectedSupervisorId === (string) $sup->teacher_id ? 'selected' : '' }}>
                        {{ $sup->teacher?->user?->name ?? 'Supervisor' }}
                    </option>
                @endforeach
            </select>
        </div>
    </form>
</div>

<!-- 2. Empat Kartu KPI Utama -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="bg-[#E7F5FF] border-2 border-black rounded-xl p-4 shadow-[4px_4px_0px_0px_#000]">
        <div class="text-[11px] font-black uppercase text-slate-700">Keterlaksanaan Supervisi</div>
        <div class="mt-1 flex items-baseline gap-2">
            <span class="text-2xl font-black text-black">{{ $kpi['supervised_teachers'] }}/{{ $kpi['total_teachers'] }}</span>
            <span class="text-xs font-extrabold text-blue-900">Guru ({{ $kpi['completion_rate'] }}%)</span>
        </div>
        <div class="mt-2 text-[11px] font-semibold text-slate-600">Periode: {{ $kpi['date_range_label'] }}</div>
    </div>

    <div class="bg-[#D3F9D8] border-2 border-black rounded-xl p-4 shadow-[4px_4px_0px_0px_#000]">
        <div class="text-[11px] font-black uppercase text-slate-700">Rata-Rata Nilai Madrasah</div>
        <div class="mt-1 flex items-baseline gap-2">
            <span class="text-2xl font-black text-black">{{ number_format($kpi['avg_score'], 2) }}</span>
            <span class="px-2 py-0.5 text-[11px] font-black rounded border border-black bg-white text-black">{{ $kpi['avg_predikat'] }}</span>
        </div>
        <div class="mt-2 text-[11px] font-semibold text-slate-600">Teknik Dominan: {{ $kpi['dominant_teknik'] }}</div>
    </div>

    <div class="bg-[#FFF9DB] border-2 border-black rounded-xl p-4 shadow-[4px_4px_0px_0px_#000]">
        <div class="text-[11px] font-black uppercase text-slate-700">Capaian Baik / Baik Sekali</div>
        <div class="mt-1 flex items-baseline gap-2">
            <span class="text-2xl font-black text-black">{{ $kpi['good_or_better_rate'] }}%</span>
            <span class="text-xs font-extrabold text-amber-900">({{ $kpi['good_or_better_count'] }} Guru)</span>
        </div>
        <div class="mt-2 text-[11px] font-semibold text-slate-600">Dari {{ $kpi['supervised_teachers'] }} guru yang telah dinilai</div>
    </div>

    <div class="bg-[#F3D9FA] border-2 border-black rounded-xl p-4 shadow-[4px_4px_0px_0px_#000]">
        <div class="text-[11px] font-black uppercase text-slate-700">Coaching TIRTA &amp; TTD</div>
        <div class="mt-1 flex items-baseline gap-2">
            <span class="text-2xl font-black text-black">{{ $kpi['coaching_done_count'] }}</span>
            <span class="text-xs font-extrabold text-purple-950">Coaching · {{ $kpi['signature_complete_count'] }} TTD Lengkap</span>
        </div>
        <div class="mt-2 text-[11px] font-semibold text-slate-600">Tindak lanjut pasca-observasi</div>
    </div>
</div>

<!-- 3. Distribusi Predikat & Rata-rata per Komponen (Progress Bar CSS/HTML Murni) -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="bg-white border-2 border-black rounded-xl p-5 shadow-[4px_4px_0px_0px_#000] space-y-3">
        <h3 class="font-heading font-black text-sm text-black">📊 Distribusi Predikat Mutu Guru</h3>
        @php
            $distColors = [
                'Baik Sekali' => '#20C997',
                'Baik' => '#5294FF',
                'Cukup' => '#FCC419',
                'Kurang' => '#FF6B6B',
                'Belum Dinilai' => '#94a3b8',
            ];
        @endphp
        <div class="space-y-3">
            @foreach($analysis['distribution'] as $dist)
                <div>
                    <div class="flex items-center justify-between text-xs font-bold mb-1">
                        <span>{{ $dist['label'] }}</span>
                        <span class="font-mono">{{ $dist['count'] }} guru ({{ $dist['percent'] }}%)</span>
                    </div>
                    <progress value="{{ $dist['percent'] }}"
                              max="100"
                              aria-label="Distribusi {{ $dist['label'] }}: {{ $dist['percent'] }} persen"
                              class="mwg-progress"
                              style="--mwg-fill: {{ $distColors[$dist['label']] ?? '#5294FF' }};"></progress>
                </div>
            @endforeach
        </div>
    </div>

    <div class="bg-white border-2 border-black rounded-xl p-5 shadow-[4px_4px_0px_0px_#000] space-y-3">
        <h3 class="font-heading font-black text-sm text-black">🧩 Rata-Rata Capaian per Komponen</h3>
        <div class="space-y-3">
            @foreach($analysis['aspect_analysis']['component_averages'] as $comp)
                <div>
                    <div class="flex items-center justify-between text-xs font-bold mb-1">
                        <span>{{ $comp['label'] }}</span>
                        <span class="font-mono">{{ $comp['percent'] }}%</span>
                    </div>
                    <progress value="{{ $comp['percent'] }}"
                              max="100"
                              aria-label="Capaian {{ $comp['label'] }}: {{ $comp['percent'] }} persen"
                              class="mwg-progress"
                              style="--mwg-fill: {{ $comp['percent'] >= 86 ? '#20C997' : ($comp['percent'] >= 70 ? '#5294FF' : '#FF922B') }};"></progress>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- 4. Kekuatan vs Area Perbaikan Madrasah (Top 5 Terkuat vs Top 5 Terlemah) -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="bg-white border-2 border-black rounded-xl p-5 shadow-[4px_4px_0px_0px_#000] space-y-3">
        <h3 class="font-heading font-black text-sm text-emerald-900 flex items-center gap-1.5">
            <span>💪</span> Top 5 Aspek Terkuat (Keunggulan Madrasah)
        </h3>
        @forelse($analysis['aspect_analysis']['top_strongest'] as $idx => $asp)
            <div class="p-3 rounded-lg border-2 border-black bg-[#EBFBEE] flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-xs font-black text-black">{{ $idx + 1 }}. {{ $asp['nama_aspek'] }}</div>
                    <div class="text-[10px] font-bold text-slate-600">{{ $asp['komponen'] }} · {{ $asp['jenis_nama'] }}</div>
                </div>
                <span class="px-2.5 py-1 rounded border-2 border-black bg-[#20C997] text-black text-xs font-black font-mono shrink-0">
                    {{ $asp['percent'] }}%
                </span>
            </div>
        @empty
            <div class="text-xs font-semibold text-slate-500 italic">Belum ada data penilaian aspek pada periode ini.</div>
        @endforelse
    </div>

    <div class="bg-white border-2 border-black rounded-xl p-5 shadow-[4px_4px_0px_0px_#000] space-y-3">
        <h3 class="font-heading font-black text-sm text-rose-900 flex items-center gap-1.5">
            <span>🎯</span> Top 5 Aspek Terlemah (Prioritas Pembinaan)
        </h3>
        @forelse($analysis['aspect_analysis']['top_weakest'] as $idx => $asp)
            <div class="p-3 rounded-lg border-2 border-black bg-[#FFF5F5] flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-xs font-black text-black">{{ $idx + 1 }}. {{ $asp['nama_aspek'] }}</div>
                    <div class="text-[10px] font-bold text-slate-600">{{ $asp['komponen'] }} · {{ $asp['jenis_nama'] }}</div>
                </div>
                <span class="px-2.5 py-1 rounded border-2 border-black bg-[#FFD43B] text-black text-xs font-black font-mono shrink-0">
                    {{ $asp['percent'] }}%
                </span>
            </div>
        @empty
            <div class="text-xs font-semibold text-slate-500 italic">Belum ada data penilaian aspek pada periode ini.</div>
        @endforelse
    </div>
</div>

<!-- 5. Matriks Rekap Global Semua Guru -->
<div class="bg-white border-2 border-black rounded-xl p-5 shadow-[4px_4px_0px_0px_#000] space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h3 id="matrix-table-caption" class="font-heading font-black text-sm text-black">
            📋 Matriks Rekapitulasi Global Seluruh Guru ({{ count($analysis['teacher_matrix']) }} Guru)
        </h3>
        <div class="w-full sm:w-64">
            <label for="teacherMatrixSearch" class="sr-only">Cari nama guru</label>
            <input type="search"
                   id="teacherMatrixSearch"
                   placeholder="Cari nama guru / NIP..."
                   class="w-full px-3 py-1.5 text-xs font-bold border-2 border-black rounded-lg bg-slate-50">
        </div>
    </div>

    <div tabindex="0" role="region" aria-labelledby="matrix-table-caption" class="analisis-table-wrapper overflow-auto max-h-[540px] border-2 border-black rounded-lg">
        <table class="w-full text-xs border-collapse">
            <thead class="bg-slate-900 text-white">
                <tr>
                    <th class="p-2.5 border border-black text-center">No</th>
                    <th class="p-2.5 border border-black text-left">Nama Guru &amp; NIP</th>
                    <th class="p-2.5 border border-black text-left">Kelas / Mapel</th>
                    <th class="p-2.5 border border-black text-left">Supervisor</th>
                    <th class="p-2.5 border border-black text-center">Perencanaan</th>
                    <th class="p-2.5 border border-black text-center">Pelaksanaan</th>
                    <th class="p-2.5 border border-black text-center">Penilaian</th>
                    <th class="p-2.5 border border-black text-center">Nilai Akhir</th>
                    <th class="p-2.5 border border-black text-center">Predikat</th>
                    <th class="p-2.5 border border-black text-center">TIRTA / TTD</th>
                    <th class="p-2.5 border border-black text-center">Portofolio</th>
                </tr>
            </thead>
            <tbody id="teacherMatrixBody">
                @foreach($analysis['teacher_matrix'] as $idx => $row)
                    @php
                        $predBadge = match ($row['predikat']) {
                            'Baik Sekali' => 'bg-emerald-200 text-emerald-950',
                            'Baik' => 'bg-sky-200 text-sky-950',
                            'Cukup' => 'bg-amber-200 text-amber-950',
                            'Kurang' => 'bg-rose-200 text-rose-950',
                            default => 'bg-slate-200 text-slate-700',
                        };
                    @endphp
                    <tr class="teacher-matrix-row odd:bg-white even:bg-slate-50 hover:bg-[#FFF9DB]" data-teacher="{{ strtolower($row['name'].' '.$row['nip']) }}">
                        <td class="p-2.5 border border-black text-center font-bold">{{ $idx + 1 }}</td>
                        <th scope="row" class="p-2.5 border border-black text-left bg-inherit min-w-[180px]">
                            <div class="font-black text-black">{{ $row['name'] }}</div>
                            <div class="text-[10px] font-mono text-slate-500">NIP: {{ $row['nip'] }}</div>
                        </th>
                        <td class="p-2.5 border border-black">{{ $row['class_subject'] }}</td>
                        <td class="p-2.5 border border-black">{{ $row['supervisor_name'] }}</td>
                        <td class="p-2.5 border border-black text-center font-mono">{{ $row['perencanaan'] !== null ? number_format($row['perencanaan'], 1) : '-' }}</td>
                        <td class="p-2.5 border border-black text-center font-mono">{{ $row['pelaksanaan'] !== null ? number_format($row['pelaksanaan'], 1) : '-' }}</td>
                        <td class="p-2.5 border border-black text-center font-mono">{{ $row['penilaian'] !== null ? number_format($row['penilaian'], 1) : '-' }}</td>
                        <td class="p-2.5 border border-black text-center font-mono font-black">{{ $row['nilai_akhir'] !== null ? number_format($row['nilai_akhir'], 2) : '-' }}</td>
                        <td class="p-2.5 border border-black text-center">
                            <span class="px-2 py-0.5 rounded border border-black text-[10px] font-black whitespace-nowrap {{ $predBadge }}">
                                {{ $row['predikat'] }}
                            </span>
                        </td>
                        <td class="p-2.5 border border-black text-center text-[10px] font-bold whitespace-nowrap">
                            {{ $row['coaching_done'] ? '✅ TIRTA' : '⏳ TIRTA' }} · {{ $row['signature_complete'] ? '✅ TTD' : '⏳ TTD' }}
                        </td>
                        <td class="p-2.5 border border-black text-center">
                            <a href="{{ route('supervisi.cetak.portofolio', ['teacher' => $row['teacher_id'], 'academic_year_id' => $selectedYearId, 'scope' => $scope]) }}"
                               target="_blank"
                               class="px-2 py-1 bg-[#E7F5FF] hover:bg-[#D0EBFF] text-black text-[10px] font-black rounded border border-black whitespace-nowrap">
                                📄 Portofolio
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- 6. Peta Rekomendasi Tindak Lanjut Global & Catatan Kepala Madrasah -->
<div class="bg-white border-2 border-black rounded-xl p-5 shadow-[4px_4px_0px_0px_#000] space-y-4">
    <h3 class="font-heading font-black text-sm text-black">🧭 Peta Rekomendasi Tindak Lanjut &amp; Kesimpulan Kepala Madrasah</h3>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="p-3.5 rounded-xl border-2 border-black bg-[#EBFBEE] space-y-1.5">
            <div class="text-xs font-black text-emerald-950">🌟 Klaster Pengayaan / Guru Model (≥ 86)</div>
            <div class="text-[11px] font-bold text-slate-700">{{ count($analysis['clusters']['pengayaan']) }} Guru</div>
            <ul class="text-[11px] list-disc list-inside space-y-0.5 text-slate-800">
                @forelse($analysis['clusters']['pengayaan'] as $item)
                    <li>{{ $item['name'] }} ({{ number_format($item['nilai'], 1) }})</li>
                @empty
                    <li class="italic text-slate-500">Belum ada guru di klaster ini</li>
                @endforelse
            </ul>
        </div>

        <div class="p-3.5 rounded-xl border-2 border-black bg-[#E7F5FF] space-y-1.5">
            <div class="text-xs font-black text-blue-950">🤝 Klaster Pendampingan Terarah (70 – 85,99)</div>
            <div class="text-[11px] font-bold text-slate-700">{{ count($analysis['clusters']['pendampingan']) }} Guru</div>
            <ul class="text-[11px] list-disc list-inside space-y-0.5 text-slate-800">
                @forelse($analysis['clusters']['pendampingan'] as $item)
                    <li>{{ $item['name'] }} ({{ number_format($item['nilai'], 1) }})</li>
                @empty
                    <li class="italic text-slate-500">Belum ada guru di klaster ini</li>
                @endforelse
            </ul>
        </div>

        <div class="p-3.5 rounded-xl border-2 border-black bg-[#FFF5F5] space-y-1.5">
            <div class="text-xs font-black text-rose-950">🛠️ Klaster Pembinaan Khusus (&lt; 70)</div>
            <div class="text-[11px] font-bold text-slate-700">{{ count($analysis['clusters']['pembinaan_khusus']) }} Guru</div>
            <ul class="text-[11px] list-disc list-inside space-y-0.5 text-slate-800">
                @forelse($analysis['clusters']['pembinaan_khusus'] as $item)
                    <li>{{ $item['name'] }} ({{ number_format($item['nilai'], 1) }})</li>
                @empty
                    <li class="italic text-slate-500">Tidak ada guru di klaster ini</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="pt-2 space-y-2">
        <label for="catatanKepalaInput" class="block text-xs font-black text-black">
            Catatan / Kesimpulan Kepala Madrasah (Diteruskan ke Dokumen Cetak):
        </label>
        <textarea id="catatanKepalaInput"
                  rows="3"
                  class="w-full px-3 py-2 text-xs font-medium border-2 border-black rounded-lg bg-slate-50">{{ $analysis['default_conclusion'] }}</textarea>
        <div class="flex justify-end">
            <button type="button"
                    onclick="openAnalisisPrint()"
                    class="px-4 py-2 bg-[#20C997] hover:bg-[#12b886] text-black text-xs font-black rounded-lg border-2 border-black shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                🖨️ Lanjutkan ke Pratinjau Cetak A4
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('teacherMatrixSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const term = this.value.trim().toLowerCase();
            document.querySelectorAll('.teacher-matrix-row').forEach(row => {
                const text = row.getAttribute('data-teacher') || '';
                row.style.display = text.includes(term) ? '' : 'none';
            });
        });
    }
});

function openAnalisisPrint() {
    const baseUrl = @json(route('supervisi.analisis.print', $printQueryBase));
    const catatan = document.getElementById('catatanKepalaInput')?.value || '';
    const url = new URL(baseUrl, window.location.origin);
    if (catatan.trim() !== '') {
        url.searchParams.set('catatan_kepala', catatan.trim());
    }
    window.open(url.toString(), '_blank');
}
</script>
@endsection
