<x-print-preview-layout title="Catatan & Rekomendasi Hasil Supervisi" paperSize="A4" orientation="landscape" :backUrl="$backUrl">
    <style>
        .doc-body { font-family: 'Times New Roman', Times, serif; font-size: 9.5pt; line-height: 1.35; color: #000; }
        .doc-title { text-align: center; margin: 10px 0 12px; }
        .doc-title h1 { font-size: 12.5pt; font-weight: bold; text-transform: uppercase; text-decoration: underline; margin: 0; }
        .doc-title p { font-size: 9.5pt; margin: 3px 0 0; }
        .pdf-table { width: 100%; border-collapse: collapse; font-size: 8.8pt; }
        .pdf-table th, .pdf-table td { border: 1px solid #000; padding: 5px 6px; vertical-align: top; }
        .pdf-table th { background: #e2e8f0; text-align: center; font-weight: bold; }
        .pdf-table ul { margin: 0; padding-left: 14px; }
    </style>

    <div class="doc-body">
        <x-kop-surat :useBase64="true" />

        @php
            $kotaMadrasah = $setting?->region_district ?: 'Tanggamus';
            $namaKepala = $setting?->headmasterTeacher?->user?->name ?? $setting?->headmaster_name ?? 'Kepala Madrasah';
            $nipKepala = $setting?->headmasterTeacher?->nip ?? $setting?->headmaster_nip ?? '-';
        @endphp

        <div class="doc-title">
            <h1>Catatan, Rekomendasi, dan Rencana Tindak Lanjut Hasil Supervisi Pembelajaran</h1>
            <p>
                {{ $year ? "Semester ".ucfirst($year->semester)." Tahun Pelajaran {$year->name}" : 'Semua Tahun Pelajaran' }}
                @if($ketercapaian) | Kriteria: {{ $ketercapaian }} @endif
            </p>
        </div>

        <table class="pdf-table">
            <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th style="width: 155px;">Nama Guru &amp; Mapel / Kelas</th>
                    <th style="width: 75px;">Nilai &amp; Kriteria</th>
                    <th>Catatan Khusus / Temuan Hasil Observasi</th>
                    <th>Rekomendasi Perbaikan</th>
                    <th>Rencana Tindak Lanjut (RTL)</th>
                    <th style="width: 115px;">Tanda Tangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $idx => $row)
                    @php $j = $row['jadwal']; @endphp
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ $j->teacher?->user?->name ?? '-' }}</strong><br>
                            {{ $j->subject?->name ?? '-' }} / {{ $j->schoolClass?->name ?? '-' }}<br>
                            <span style="font-size: 8pt;">Sup: {{ $j->supervisor_display_name }}</span>
                        </td>
                        <td style="text-align: center;">
                            <strong>{{ $row['nilai_akhir'] !== null ? number_format((float) $row['nilai_akhir'], 2) : '-' }}</strong><br>
                            ({{ $row['ketercapaian'] }})
                        </td>
                        <td>
                            @if(!empty($row['catatan_items']))
                                <ul>
                                    @foreach($row['catatan_items'] as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            @if(!empty($row['rekomendasi_items']))
                                <ul>
                                    @foreach($row['rekomendasi_items'] as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            @if(!empty($row['rtl_items']))
                                <ul>
                                    @foreach($row['rtl_items'] as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            @else
                                -
                            @endif
                        </td>
                        <td style="font-size: 8pt;">
                            Guru:<br><br>
                            Supervisor:<br><br>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 14px;">Belum ada data catatan &amp; rekomendasi hasil supervisi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <table style="width: 100%; border-collapse: collapse; margin-top: 18px; page-break-inside: avoid; font-size: 9.5pt;">
            <tr>
                <td style="width: 65%;"></td>
                <td style="width: 35%; text-align: center;">
                    {{ $kotaMadrasah }}, <span class="js-print-date">{{ now()->locale('id')->isoFormat('D MMMM Y') }}</span><br>
                    <strong>Kepala Madrasah</strong>
                    <div style="height: 55px;"></div>
                    <div style="font-weight: bold; text-decoration: underline;">{{ $namaKepala }}</div>
                    <div style="font-size: 8.5pt;">NIP. {{ $nipKepala }}</div>
                </td>
            </tr>
        </table>
    </div>
</x-print-preview-layout>
