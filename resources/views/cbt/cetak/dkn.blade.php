@php
    $customStyle = "
        .doc-body { font-family: 'Times New Roman', Times, serif; color: #000; font-size: 10.5pt; line-height: 1.3; }
        .doc-title { text-align: center; font-weight: bold; font-size: 13pt; text-transform: uppercase; margin: 10px 0 4px; }
        .doc-subtitle { text-align: center; font-size: 10.5pt; margin-bottom: 12px; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 9pt; }
        .data-table th, .data-table td { border: 1px solid #000; padding: 4px 5px; }
        .data-table th { background-color: #f3f4f6; text-align: center; font-weight: bold; }
        .ttd-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 24px; font-size: 10.5pt; page-break-inside: avoid; }
    ";
@endphp

<x-print-preview-layout
    title="DKN CBT - {{ $schoolClass->name }}"
    :backUrl="route('cbt.manage.rekap.leger', ['periode_id' => $periode->id, 'school_class_id' => $schoolClass->id, 'source' => $source])"
    paperSize="A4"
    orientation="landscape"
    :customStyle="$customStyle"
>
    <div class="doc-body">
        <x-kop-surat :useBase64="true" />

        <div class="doc-title">DAFTAR KUMPULAN NILAI (DKN) UJIAN CBT</div>
        <div class="doc-subtitle">
            Kelas: <strong>{{ $schoolClass->name }}</strong> · {{ $periode->nama_periode }}
            ({{ $source === 'raw' ? 'Nilai Murni' : 'Nilai Akhir' }})
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>NISN</th>
                    <th>Nama Siswa</th>
                    @foreach($leger['subjects'] as $subj)
                        <th>{{ $subj['code'] ?: $subj['name'] }}</th>
                    @endforeach
                    <th>Jumlah</th>
                    <th>Rata-rata</th>
                    <th>Peringkat</th>
                </tr>
            </thead>
            <tbody>
                @foreach($leger['rows'] as $idx => $row)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td style="text-align: center;">{{ $row['nisn'] ?? '-' }}</td>
                        <td>{{ $row['name'] }}</td>
                        @foreach($leger['subjects'] as $subj)
                            @php $val = $row['scores'][$subj['schedule_id']] ?? null; @endphp
                            <td style="text-align: right;">{{ $val !== null ? number_format((float) $val, 2) : '-' }}</td>
                        @endforeach
                        <td style="text-align: right; font-weight: bold;">{{ number_format((float) $row['total'], 2) }}</td>
                        <td style="text-align: right; font-weight: bold;">{{ number_format((float) $row['average'], 2) }}</td>
                        <td style="text-align: center; font-weight: bold;">{{ $row['rank'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="ttd-grid">
            <div>
                <div>Mengetahui,</div>
                <div>{{ $ttd['jabatan_kepala'] }}</div>
                <div style="height: 55px;"></div>
                <div style="font-weight: bold; text-decoration: underline;">{{ $ttd['nama_kepala'] }}</div>
                <div>NIP. {{ $ttd['nip_kepala'] }}</div>
            </div>
            <div style="text-align: right;">
                <div>{{ $ttd['tempat'] }}, {{ $ttd['tanggal'] }}</div>
                <div>Wali Kelas {{ $schoolClass->name }}</div>
                <div style="height: 55px;"></div>
                <div style="font-weight: bold; text-decoration: underline;">{{ $ttd['nama_wali'] }}</div>
                <div>NIP. {{ $ttd['nip_wali'] }}</div>
            </div>
        </div>
    </div>
</x-print-preview-layout>
