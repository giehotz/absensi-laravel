<x-print-preview-layout title="Jadwal Supervisi Guru" paperSize="A4" orientation="landscape" :backUrl="$backUrl">
    <x-kop-surat :useBase64="true" />

    <div style="text-align: center; margin-bottom: 10px;">
        <h1 style="font-size: 13pt; font-weight: bold; text-transform: uppercase; margin: 0;">Jadwal Supervisi Akademik Guru</h1>
    </div>

    <table style="width: 100%; border-collapse: collapse; font-size: 9pt;">
        <thead>
            <tr style="background: #e2e8f0;">
                <th style="border: 1px solid #000; padding: 5px; width: 32px;">No</th>
                <th style="border: 1px solid #000; padding: 5px; text-align: left;">Hari / Tanggal</th>
                <th style="border: 1px solid #000; padding: 5px; text-align: left;">Jam</th>
                <th style="border: 1px solid #000; padding: 5px; text-align: left;">Nama Guru</th>
                <th style="border: 1px solid #000; padding: 5px; text-align: left;">Kelas / Mapel</th>
                <th style="border: 1px solid #000; padding: 5px; text-align: left;">Supervisor</th>
                <th style="border: 1px solid #000; padding: 5px; text-align: left;">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($jadwals as $idx => $j)
                <tr>
                    <td style="border: 1px solid #000; padding: 5px; text-align: center;">{{ $idx + 1 }}</td>
                    <td style="border: 1px solid #000; padding: 5px;">{{ $j->hari }}, {{ $j->tanggal?->format('d/m/Y') }}</td>
                    <td style="border: 1px solid #000; padding: 5px;">Ke-{{ $j->jam_ke ?? '-' }} ({{ substr((string) $j->jam_mulai, 0, 5) }}–{{ substr((string) $j->jam_selesai, 0, 5) }})</td>
                    <td style="border: 1px solid #000; padding: 5px; font-weight: bold;">{{ $j->teacher?->user?->name }}</td>
                    <td style="border: 1px solid #000; padding: 5px;">{{ $j->schoolClass?->name ?? '-' }} / {{ $j->subject?->name ?? '-' }}</td>
                    <td style="border: 1px solid #000; padding: 5px;">{{ $j->supervisor_display_name }}</td>
                    <td style="border: 1px solid #000; padding: 5px;">{{ $j->statusEnum()->label() }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @php
        $kotaMadrasah = $setting?->region_district ?: 'Tanggamus';
        $namaKepala = $setting?->headmasterTeacher?->user?->name ?? $setting?->headmaster_name ?? 'Kepala Madrasah';
        $nipKepala = $setting?->headmasterTeacher?->nip ?? $setting?->headmaster_nip ?? '-';
    @endphp

    <table style="width: 100%; border-collapse: collapse; margin-top: 18px; page-break-inside: avoid; font-size: 9pt;">
        <tr>
            <td style="width: 65%;"></td>
            <td style="width: 35%; text-align: center;">
                {{ $kotaMadrasah }}, <span class="js-print-date">{{ now()->locale('id')->isoFormat('D MMMM Y') }}</span><br>
                <strong>Kepala Madrasah</strong>
                <div style="height: 55px;"></div>
                <div style="font-weight: bold; text-decoration: underline;">{{ $namaKepala }}</div>
                <div style="font-size: 8pt; color: #475569;">NIP. {{ $nipKepala }}</div>
            </td>
        </tr>
    </table>
</x-print-preview-layout>
