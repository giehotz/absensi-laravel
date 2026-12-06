@php
    $customStyle = "
        .doc-body { font-family: 'Times New Roman', Times, serif; color: #000; font-size: 11pt; line-height: 1.35; }
        .doc-title { text-align: center; font-weight: bold; font-size: 13pt; text-transform: uppercase; margin: 10px 0 4px; }
        .doc-subtitle { text-align: center; font-size: 10.5pt; margin-bottom: 12px; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 10.5pt; }
        .meta-table td { padding: 2px 6px; vertical-align: top; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 9.5pt; }
        .data-table th, .data-table td { border: 1px solid #000; padding: 4px 6px; }
        .data-table th { background-color: #f3f4f6; text-align: center; font-weight: bold; }
        .data-table thead { display: table-header-group; }
        .data-table tr { page-break-inside: avoid; }
        .ttd-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 24px; font-size: 10.5pt; page-break-inside: avoid; }
    ";
@endphp

<x-print-preview-layout
    title="Analisis Butir Soal CBT - {{ $schedule->questionBank?->subject?->name }}"
    :backUrl="route('cbt.manage.analisis.index', ['cbt_schedule_id' => $schedule->id])"
    paperSize="A4"
    orientation="landscape"
    :customStyle="$customStyle"
>
    <div class="doc-body">
        <x-kop-surat :useBase64="true" />

        <div class="doc-title">LAPORAN ANALISIS BUTIR SOAL PILIHAN GANDA</div>
        <div class="doc-subtitle">
            {{ $schedule->ujianJenis?->nama_jenis ?? 'Ujian CBT' }}
            @if($schedule->ujianPeriode)
                — {{ $schedule->ujianPeriode->nama_periode }}
            @endif
        </div>

        <table class="meta-table">
            <tr>
                <td style="width: 18%;">Mata Pelajaran</td>
                <td style="width: 32%;">: <strong>{{ $schedule->questionBank?->subject?->name ?? '-' }}</strong></td>
                <td style="width: 20%;">Jumlah Responden</td>
                <td style="width: 30%;">: {{ $analysis['respondent_count'] }} siswa</td>
            </tr>
            <tr>
                <td>Kode Bank Soal</td>
                <td>: {{ $schedule->questionBank?->bank_code ?? '-' }}</td>
                <td>r Tabel (&alpha; = 0.05) / Reliabilitas</td>
                <td>: {{ number_format((float) $analysis['r_table'], 3) }} / <strong>{{ number_format((float) ($analysis['summary']['reliability'] ?? 0), 3) }} ({{ $analysis['summary']['reliability_label'] ?? '-' }})</strong></td>
            </tr>
        </table>

        @php
            $typeLabels = [1 => 'PG', 2 => 'Kompleks', 3 => 'Jodoh', 4 => 'Isian', 5 => 'Esai'];
        @endphp
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tipe</th>
                    <th>No. Soal</th>
                    <th>Cuplikan Soal</th>
                    <th>Indeks P</th>
                    <th>Tingkat Kesukaran</th>
                    <th>Daya Pembeda (D)</th>
                    <th>Kualitas D</th>
                    <th>Pearson r</th>
                    <th>Validitas</th>
                    <th>Rekomendasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($analysis['items'] as $item)
                    <tr>
                        <td style="text-align: center;">{{ $typeLabels[$item['question_type']] ?? '-' }}</td>
                        <td style="text-align: center; font-weight: bold;">{{ $item['question_number'] }}</td>
                        <td>{{ $item['question_excerpt'] ?: '-' }}</td>
                        <td style="text-align: right;">{{ number_format((float) $item['p_value'], 3) }}</td>
                        <td>{{ $item['p_label'] }}</td>
                        <td style="text-align: right;">{{ number_format((float) $item['d_value'], 3) }}</td>
                        <td>{{ $item['d_label'] }}</td>
                        <td style="text-align: right;">{{ number_format((float) $item['r_value'], 3) }}</td>
                        <td style="text-align: center; font-weight: bold;">{{ $item['is_valid'] ? 'Valid' : 'Tidak Valid' }}</td>
                        <td style="text-align: center;">{{ $item['recommendation'] ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 14px;">Belum ada data analisis butir soal.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="ttd-grid">
            <div style="text-align: center;">
                <p>Mengetahui,<br>{{ $ttd['jabatan_kepala'] }}</p>
                <div style="height: 60px;"></div>
                <p style="font-weight: bold; text-decoration: underline;">{{ $ttd['nama_kepala'] }}</p>
                <p>NIP. {{ $ttd['nip_kepala'] }}</p>
            </div>
            <div style="text-align: center;">
                <p>{{ $ttd['tempat'] }}, {{ $ttd['tanggal'] }}<br>Guru Mata Pelajaran</p>
                <div style="height: 60px;"></div>
                <p style="font-weight: bold; text-decoration: underline;">{{ $ttd['nama_guru'] }}</p>
                <p>NIP. {{ $ttd['nip_guru'] }}</p>
            </div>
        </div>
    </div>
</x-print-preview-layout>
