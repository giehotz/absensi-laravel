<table style="width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 8.5pt; page-break-inside: avoid; break-inside: avoid; page-break-before: avoid; break-before: avoid;">
    <tr>
        <td style="width: 58%; border: none;"></td>
        <td style="width: 42%; border: none; text-align: center; padding: 4px 0;">
            {{ $kotaMadrasah }}, <span class="js-print-date" data-date="{{ now()->format('Y-m-d') }}">{{ now()->locale('id')->translatedFormat('d F Y') }}</span><br>
            <strong>Kepala Madrasah</strong>
            <div style="height: 48px;"></div>
            <div style="font-weight: bold; text-decoration: underline;">{{ $namaKepala }}</div>
            <div style="font-size: 8pt; color: #475569;">NIP. {{ $nipKepala }}</div>
        </td>
    </tr>
</table>
