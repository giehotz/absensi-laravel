@php
    $customStyle = "
        .doc-body { font-family: 'Times New Roman', Times, serif; color: #000; font-size: 11.5pt; line-height: 1.5; }
        .doc-title { text-align: center; font-weight: bold; font-size: 13pt; text-transform: uppercase; margin: 12px 0 4px; text-decoration: underline; }
        .doc-subtitle { text-align: center; font-size: 11pt; margin-bottom: 16px; }
        .meta-table { width: 100%; border-collapse: collapse; margin: 12px 0 16px; }
        .meta-table td { padding: 4px 6px; vertical-align: top; }
        .summary-box { border: 1px solid #000; padding: 10px 14px; margin: 12px 0 18px; }
        .ttd-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 32px; page-break-inside: avoid; }
    ";
@endphp

<x-print-preview-layout
    title="Berita Acara CBT - {{ $schedule->questionBank?->subject?->name }}"
    :backUrl="route('cbt.manage.nilai.index', ['cbt_schedule_id' => $schedule->id])"
    paperSize="A4"
    orientation="portrait"
    :customStyle="$customStyle"
>
    <div class="doc-body">
        <x-kop-surat :useBase64="true" />

        <div class="doc-title">BERITA ACARA PELAKSANAAN UJIAN BERBASIS KOMPUTER (CBT)</div>
        <div class="doc-subtitle">
            {{ $schedule->ujianJenis?->nama_jenis ?? 'Ujian CBT' }}
            @if($schedule->ujianPeriode)
                — {{ $schedule->ujianPeriode->nama_periode }}
            @endif
        </div>

        <p style="text-align: justify;">
            Pada hari ini, <strong>{{ $schedule->start_date?->translatedFormat('l') ?? now()->translatedFormat('l') }}</strong>
            tanggal <strong>{{ $schedule->start_date?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y') }}</strong>,
            telah dilaksanakan Ujian Berbasis Komputer (CBT) dengan rincian sebagai berikut:
        </p>

        <table class="meta-table">
            <tr>
                <td style="width: 30%;">Mata Pelajaran</td>
                <td>: <strong>{{ $schedule->questionBank?->subject?->name ?? '-' }}</strong></td>
            </tr>
            <tr>
                <td>Kode Bank Soal</td>
                <td>: {{ $schedule->questionBank?->bank_code ?? '-' }}</td>
            </tr>
            <tr>
                <td>Waktu Pelaksanaan</td>
                <td>: {{ $schedule->start_date?->format('d/m/Y H:i') ?? '-' }} s.d. {{ $schedule->end_date?->format('d/m/Y H:i') ?? '-' }}</td>
            </tr>
            <tr>
                <td>Durasi Ujian</td>
                <td>: {{ $schedule->duration_minutes }} menit</td>
            </tr>
        </table>

        <div class="summary-box">
            <p style="font-weight: bold; margin-bottom: 6px;">Rekapitulasi Kehadiran &amp; Pelaksanaan:</p>
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="width: 50%; padding: 2px 0;">Jumlah Peserta Memulai Ujian</td>
                    <td>: <strong>{{ $totalStarted }}</strong> siswa</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0;">Jumlah Peserta Menyelesaikan Ujian</td>
                    <td>: <strong>{{ $totalFinished }}</strong> siswa</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0;">Jumlah Peserta Belum Selesai</td>
                    <td>: <strong>{{ max(0, $totalStarted - $totalFinished) }}</strong> siswa</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0;">Total Catatan Pelanggaran (Anti-Cheat)</td>
                    <td>: <strong>{{ $totalViolations }}</strong> kejadian</td>
                </tr>
            </table>
        </div>

        <p style="text-align: justify;">
            Demikian berita acara ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.
        </p>

        <div class="ttd-grid">
            <div style="text-align: center;">
                <p>Mengetahui,<br>{{ $ttd['jabatan_kepala'] }}</p>
                <div style="height: 64px;"></div>
                <p style="font-weight: bold; text-decoration: underline;">{{ $ttd['nama_kepala'] }}</p>
                <p>NIP. {{ $ttd['nip_kepala'] }}</p>
            </div>
            <div style="text-align: center;">
                <p>{{ $ttd['tempat'] }}, {{ $ttd['tanggal'] }}<br>Guru Pengampu / Pengawas</p>
                <div style="height: 64px;"></div>
                <p style="font-weight: bold; text-decoration: underline;">{{ $ttd['nama_guru'] }}</p>
                <p>NIP. {{ $ttd['nip_guru'] }}</p>
            </div>
        </div>
    </div>
</x-print-preview-layout>
