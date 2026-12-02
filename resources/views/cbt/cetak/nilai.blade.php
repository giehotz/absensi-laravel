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
    title="Daftar Nilai CBT - {{ $schedule->questionBank?->subject?->name }}"
    :backUrl="route('cbt.manage.nilai.index', ['cbt_schedule_id' => $schedule->id])"
    paperSize="A4"
    orientation="portrait"
    :customStyle="$customStyle"
>
    <div class="doc-body">
        <x-kop-surat :useBase64="true" />

        <div class="doc-title">DAFTAR NILAI HASIL UJIAN BERBASIS KOMPUTER (CBT)</div>
        <div class="doc-subtitle">
            {{ $schedule->ujianJenis?->nama_jenis ?? 'Ujian CBT' }}
            @if($schedule->ujianPeriode)
                — {{ $schedule->ujianPeriode->nama_periode }}
            @endif
        </div>

        <table class="meta-table">
            <tr>
                <td style="width: 18%;">Mata Pelajaran</td>
                <td style="width: 34%;">: <strong>{{ $schedule->questionBank?->subject?->name ?? '-' }}</strong></td>
                <td style="width: 18%;">Kelas</td>
                <td style="width: 30%;">: {{ $selectedClass?->name ?? 'Semua Kelas' }}</td>
            </tr>
            <tr>
                <td>Kode Bank Soal</td>
                <td>: {{ $schedule->questionBank?->bank_code ?? '-' }}</td>
                <td>Tanggal Ujian</td>
                <td>: {{ $schedule->start_date?->translatedFormat('d F Y') ?? '-' }}</td>
            </tr>
            <tr>
                <td>Guru Pengampu</td>
                <td>: {{ $ttd['nama_guru'] }}</td>
                <td>KKM</td>
                <td>: {{ $schedule->questionBank?->kkm ?? 75 }}</td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 32px;">No</th>
                    <th>Nama Siswa</th>
                    <th>NISN</th>
                    <th>Kelas</th>
                    <th>PG Benar</th>
                    <th>PG</th>
                    <th>Kompleks</th>
                    <th>Jodoh</th>
                    <th>Isian</th>
                    <th>Esai</th>
                    <th>Total</th>
                    <th>Katrol</th>
                </tr>
            </thead>
            <tbody>
                @forelse($scores as $idx => $row)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td>{{ $row->student?->user?->name ?? '-' }}</td>
                        <td style="text-align: center;">{{ $row->student?->nisn ?? '-' }}</td>
                        <td style="text-align: center;">{{ $row->student?->schoolClass?->name ?? '-' }}</td>
                        <td style="text-align: center;">{{ $row->pg_correct }}</td>
                        <td style="text-align: right;">{{ number_format((float) $row->pg_score, 2) }}</td>
                        <td style="text-align: right;">{{ number_format((float) $row->kompleks_score, 2) }}</td>
                        <td style="text-align: right;">{{ number_format((float) $row->jodohkan_score, 2) }}</td>
                        <td style="text-align: right;">{{ number_format((float) $row->isian_score, 2) }}</td>
                        <td style="text-align: right;">{{ number_format((float) $row->esai_score, 2) }}</td>
                        <td style="text-align: right; font-weight: bold;">{{ number_format((float) $row->total_score, 2) }}</td>
                        <td style="text-align: right; font-weight: bold;">{{ $row->katrol_score !== null ? number_format((float) $row->katrol_score, 2) : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" style="text-align: center; padding: 14px;">Belum ada data nilai peserta.</td>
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
