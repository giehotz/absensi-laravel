<x-print-preview-layout title="Laporan Hasil Supervisi Guru" paperSize="A4" orientation="portrait"
    customStyle=".detail-page-one .kop-surat-container { margin-bottom: 6px !important; } .detail-page-one .kop-surat-container img { width: 62px !important; height: 62px !important; }">
    @php
        $nilaiAkhirDisplay = (float) ($ringkasanSummary['nilai_akhir'] ?? $summary['nilai_akhir'] ?? 0);
        $kategoriDisplay = $ringkasanSummary['ketercapaian'] ?? ($summary['ketercapaian'] ?? 'Kurang');
        $totalSkorDisplay = (int) ($ringkasanSummary['total_skor'] ?? $summary['total_skor'] ?? 0);
        $skorMaksDisplay = (int) ($ringkasanSummary['skor_maksimal'] ?? $summary['skor_maksimal'] ?? 0);

        $kategoriBadgeColors = match ($kategoriDisplay) {
            'Baik Sekali' => ['bg' => '#198754', 'color' => '#ffffff'],
            'Baik' => ['bg' => '#0891b2', 'color' => '#ffffff'],
            'Cukup' => ['bg' => '#eab308', 'color' => '#111827'],
            default => ['bg' => '#dc3545', 'color' => '#ffffff'],
        };
    @endphp

    <div class="detail-page-one">
    <!-- Halaman 1: Kop Surat, Identitas & Ringkasan Nilai Supervisi -->
    <x-kop-surat :useBase64="true" />

    <div style="text-align: center; margin-bottom: 6px;">
        <h1 style="font-size: 11.5pt; font-weight: bold; text-transform: uppercase; margin: 0;">Laporan Hasil Supervisi Pembelajaran</h1>
        <p style="font-size: 8.5pt; margin: 1px 0 0 0;">Tahun Ajaran {{ $jadwal->academicYear?->name }} — Semester {{ ucfirst($jadwal->academicYear?->semester ?? '') }}</p>
    </div>

    <table style="width: 100%; font-size: 8.5pt; margin-bottom: 6px; border-collapse: collapse;">
        <tr>
            <td style="width: 22%; font-weight: bold; padding: 1px 0;">Nama Guru</td>
            <td style="width: 30%; padding: 1px 0;">: {{ $jadwal->teacher?->user?->name }}</td>
            <td style="width: 20%; font-weight: bold; padding: 1px 0;">Kelas / Mapel</td>
            <td style="padding: 1px 0;">: {{ $jadwal->schoolClass?->name ?? '-' }} / {{ $jadwal->subject?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td style="font-weight: bold; padding: 1px 0;">NIP</td>
            <td style="padding: 1px 0;">: {{ $jadwal->teacher?->nip ?: '-' }}</td>
            <td style="font-weight: bold; padding: 1px 0;">Tanggal Observasi</td>
            <td style="padding: 1px 0;">: {{ $jadwal->tanggal?->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td style="font-weight: bold; padding: 1px 0;">Supervisor Penilai</td>
            <td style="padding: 1px 0;">: {{ $jadwal->supervisor_display_name }}</td>
            <td style="font-weight: bold; padding: 1px 0;">Nilai Akhir</td>
            <td style="padding: 1px 0;">: <strong>{{ number_format($nilaiAkhirDisplay, 2) }}% ({{ $kategoriDisplay }})</strong></td>
        </tr>
    </table>

    <div style="margin-bottom: 6px;">
        <div style="background-color: #EAEAEA; padding: 3px 8px; font-weight: bold; font-size: 9pt; border-left: 4px solid #0b5ed7; margin-bottom: 4px; color: #111827; page-break-after: avoid; break-after: avoid;">
            Hasil Penilaian: Ringkasan Nilai Supervisi
        </div>

        @include('supervisi.pdf.partials._rekap_forms_table', [
            'forms' => $forms,
            'totalForms' => $totalForms,
            'totalSkor' => $totalSkorDisplay,
            'skorMaksimal' => $skorMaksDisplay,
            'nilaiAkhir' => $nilaiAkhirDisplay,
            'totalLabel' => 'TOTAL AKUMULASI (' . $totalForms . ' KOMPONEN)',
        ])

        <table style="width: 100%; border-collapse: collapse; page-break-inside: avoid; break-inside: avoid;">
            <tr>
                <td style="width: 56%; vertical-align: top; padding-right: 12px;">
                    <div style="font-size: 8.8pt; font-weight: bold; margin-bottom: 3px; color: #111827;">Hasil Akhir</div>
                    <div style="font-size: 8pt; margin-bottom: 4px; line-height: 1.4;">
                        Nilai Akhir:
                        <span style="display: inline-block; background-color: #0b5ed7; color: #ffffff; font-weight: bold; font-size: 9.5pt; padding: 1.5px 7px; border-radius: 3px; vertical-align: middle; margin: 0 5px 0 2px;">
                            {{ number_format($nilaiAkhirDisplay, 2) }}%
                        </span>
                        Kategori:
                        <span style="display: inline-block; background-color: {{ $kategoriBadgeColors['bg'] }}; color: {{ $kategoriBadgeColors['color'] }}; font-weight: bold; font-size: 9pt; padding: 1.5px 7px; border-radius: 3px; vertical-align: middle; margin-left: 2px;">
                            {{ $kategoriDisplay }}
                        </span>
                    </div>

                    <div style="background-color: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px; padding: 4px 8px; font-size: 7.5pt; line-height: 1.3; color: #1e293b;">
                        <strong>Rumus Perhitungan:</strong>
                        Nilai Akhir = (Total Skor / Skor Maksimal) &times; 100
                        = ({{ $totalSkorDisplay }} / {{ $skorMaksDisplay }}) &times; 100 = <strong>{{ number_format($nilaiAkhirDisplay, 2) }}%</strong>
                    </div>
                </td>

                <td style="width: 44%; vertical-align: top;">
                    <div style="font-size: 8.8pt; font-weight: bold; margin-bottom: 3px; color: #111827;">Kategori Penilaian</div>
                    <table style="width: 100%; border-collapse: collapse; font-size: 7.5pt;">
                        @foreach($kategoriSkorLegend as $item)
                            <tr>
                                <td style="padding: 1.5px 4px; width: 62%;">{{ $item['label'] }}</td>
                                <td style="padding: 1.5px 4px; text-align: center; width: 38%;">
                                    <span style="display: inline-block; min-width: 50px; background-color: {{ $item['bg'] }}; color: {{ $item['color'] }}; font-weight: bold; font-size: 7pt; padding: 1px 5px; border-radius: 3px;">
                                        {{ $item['range'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </td>
            </tr>
        </table>
    </div>
    </div>

    @if($forms->isNotEmpty())
        <div class="page-break"></div>

        <!-- Halaman 2+: Detail Penilaian Per Komponen (Urutan & Grup Kanonik) -->
        @include('supervisi.pdf.partials._detail_aspek_forms', [
            'forms' => $forms,
            'trailingSignatureView' => 'supervisi.pdf.partials.signature_blocks',
        ])
    @else
        @include('supervisi.pdf.partials.signature_blocks')
    @endif

    @include('supervisi.pdf.partials.foto_bukti')
</x-print-preview-layout>
