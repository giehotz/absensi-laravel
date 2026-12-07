@php
    use App\Models\Supervisi\SupervisiJenisPenilaian;

    $currentGroup = null;
    $resolvedTotalLabel = $totalLabel ?? ('TOTAL AKUMULASI ' . $totalForms . ' FORM');
@endphp

<table style="width: 100%; border-collapse: collapse; font-size: 8.2pt; line-height: 1.25; margin-bottom: 10px;">
    <thead style="display: table-header-group;">
        <tr style="background: #f8fafc;">
            <th style="border: 1px solid #000; padding: 3.5px 4px; width: 28px; text-align: center;">No</th>
            <th style="border: 1px solid #000; padding: 3.5px 6px; text-align: left;">Kode &amp; Nama Form Penilaian</th>
            <th style="border: 1px solid #000; padding: 3.5px 4px; width: 96px; text-align: center;">Status</th>
            <th style="border: 1px solid #000; padding: 3.5px 4px; width: 68px; text-align: center;">Tgl Nilai</th>
            <th style="border: 1px solid #000; padding: 3.5px 4px; width: 62px; text-align: center;">Skor</th>
            <th style="border: 1px solid #000; padding: 3.5px 4px; width: 62px; text-align: center;">Nilai (%)</th>
        </tr>
    </thead>
    <tbody>
        @forelse($forms as $f)
            @php
                $rowGroupKey = (string) ($f['group_key'] ?? $f['jenis']->groupKey());
                $rowGroupTitle = (string) ($f['group_title'] ?? SupervisiJenisPenilaian::labelForGroup($rowGroupKey));
            @endphp
            @if($rowGroupKey !== $currentGroup)
                @php $currentGroup = $rowGroupKey; @endphp
                <tr style="background: #e2e8f0; page-break-inside: avoid; break-inside: avoid; page-break-after: avoid; break-after: avoid;">
                    <td colspan="6" style="border: 1px solid #000; padding: 3.5px 6px; font-weight: bold; text-align: left; color: #0f172a;">
                        {{ $rowGroupTitle }}
                    </td>
                </tr>
            @endif
            <tr style="page-break-inside: avoid; break-inside: avoid;">
                <td style="border: 1px solid #000; padding: 3px 4px; text-align: center;">{{ $f['nomor'] }}</td>
                <td style="border: 1px solid #000; padding: 3px 6px;">
                    <strong>{{ $f['jenis']->kode }}</strong> — {{ $f['jenis']->nama }}
                </td>
                <td style="border: 1px solid #000; padding: 3px 4px; text-align: center; font-weight: bold;">
                    {{ $f['icon'] }} {{ $f['status_label'] }}
                </td>
                <td style="border: 1px solid #000; padding: 3px 4px; text-align: center;">
                    {{ $f['jadwal']?->tanggal?->format('d/m/Y') ?? '-' }}
                </td>
                <td style="border: 1px solid #000; padding: 3px 4px; text-align: center;">
                    {{ $f['total_skor'] }}/{{ $f['skor_maksimal'] }}
                </td>
                <td style="border: 1px solid #000; padding: 3px 4px; text-align: center; font-weight: bold;">
                    {{ number_format((float) $f['nilai_akhir'], 2) }}%
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" style="border: 1px solid #000; padding: 6px; text-align: center;">
                    Belum ada komponen instrumen penilaian.
                </td>
            </tr>
        @endforelse
        <tr style="background: #f1f5f9; font-weight: bold; page-break-inside: avoid; break-inside: avoid;">
            <td colspan="4" style="border: 1px solid #000; padding: 4px 6px; text-align: center;">
                {{ $resolvedTotalLabel }}
            </td>
            <td style="border: 1px solid #000; padding: 4px; text-align: center;">
                {{ $totalSkor }}/{{ $skorMaksimal }}
            </td>
            <td style="border: 1px solid #000; padding: 4px; text-align: center;">
                {{ number_format((float) $nilaiAkhir, 2) }}%
            </td>
        </tr>
    </tbody>
</table>
