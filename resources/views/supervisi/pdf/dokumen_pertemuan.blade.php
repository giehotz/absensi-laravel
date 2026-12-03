<x-print-preview-layout title="Dokumen Pertemuan Supervisi" paperSize="A4" orientation="portrait" :backUrl="$backUrl">
    <style>
        .doc-body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; line-height: 1.45; color: #000; }
        .doc-section { page-break-after: always; }
        .doc-section:last-child { page-break-after: auto; }
        .doc-title { text-align: center; margin: 14px 0 14px; }
        .doc-title h1 { font-size: 13pt; font-weight: bold; text-transform: uppercase; text-decoration: underline; margin: 0; }
        .doc-title p { font-size: 10pt; margin: 3px 0 0; }
        .meta-table { width: 100%; border-collapse: collapse; margin: 8px 0 12px; }
        .meta-table td { padding: 2px 4px; vertical-align: top; }
        .pdf-table { width: 100%; border-collapse: collapse; font-size: 10pt; margin-top: 8px; }
        .pdf-table th, .pdf-table td { border: 1px solid #000; padding: 6px; vertical-align: top; }
        .pdf-table th { background: #e2e8f0; text-align: center; font-weight: bold; }
        .pre-wrap { white-space: pre-line; text-align: justify; margin: 4px 0 10px; }
    </style>

    @php
        $kotaMadrasah = $setting?->region_district ?: 'Tanggamus';
        $schoolName = $setting?->kop_school_name ?: ($setting?->school_name ?: 'Madrasah');
        $namaKepala = $setting?->headmasterTeacher?->user?->name ?? $setting?->headmaster_name ?? 'Kepala Madrasah';
        $nipKepala = $setting?->headmasterTeacher?->nip ?? $setting?->headmaster_nip ?? '-';
        $tglPertemuan = $pertemuan->tanggal ? $pertemuan->tanggal->locale('id')->isoFormat('dddd, D MMMM Y') : '-';
        $tglSurat = $pertemuan->tanggal ? $pertemuan->tanggal->locale('id')->isoFormat('D MMMM Y') : now()->locale('id')->isoFormat('D MMMM Y');
        $jamPertemuan = trim(($pertemuan->waktu_mulai ?: '').($pertemuan->waktu_selesai ? ' – '.$pertemuan->waktu_selesai : '')) ?: '-';
        $peserta = $pertemuan->daftar_hadir ?? [];
    @endphp

    <div class="doc-body">
        {{-- 1. UNDANGAN PERTEMUAN --}}
        @if($bagian === 'semua' || $bagian === 'undangan')
            <div class="doc-section">
                <x-kop-surat :useBase64="true" />

                <table class="meta-table" style="margin-top: 12px;">
                    <tr>
                        <td style="width: 90px;">Nomor</td>
                        <td style="width: 12px;">:</td>
                        <td>{{ $pertemuan->nomor_surat ?: '-' }}</td>
                        <td style="text-align: right;">{{ $kotaMadrasah }}, {{ $tglSurat }}</td>
                    </tr>
                    <tr>
                        <td>Lampiran</td>
                        <td>:</td>
                        <td colspan="2">-</td>
                    </tr>
                    <tr>
                        <td>Perihal</td>
                        <td>:</td>
                        <td colspan="2"><strong>{{ $pertemuan->perihal }}</strong></td>
                    </tr>
                </table>

                <p style="margin: 12px 0;">
                    Kepada Yth.<br>
                    <strong>{{ $pertemuan->jadwal?->teacher?->user?->name ? 'Bapak/Ibu '.$pertemuan->jadwal->teacher->user->name : 'Bapak/Ibu Dewan Guru & Tim Supervisi' }}</strong><br>
                    {{ $schoolName }}<br>
                    di Tempat
                </p>

                <p><em>Assalamu'alaikum Wr. Wb.</em></p>
                <p style="text-align: justify;">
                    Dalam rangka pelaksanaan program supervisi pembelajaran Tahun Pelajaran {{ $pertemuan->academicYear?->name ?? '-' }}
                    (Semester {{ ucfirst((string) $pertemuan->academicYear?->semester) }}), dengan ini kami mengundang Bapak/Ibu untuk menghadiri
                    <strong>{{ $pertemuan->jenisLabel() }}</strong> yang akan dilaksanakan pada:
                </p>

                <table class="meta-table" style="margin-left: 20px; width: 92%;">
                    <tr>
                        <td style="width: 130px;">Hari / Tanggal</td>
                        <td style="width: 12px;">:</td>
                        <td>{{ $tglPertemuan }}</td>
                    </tr>
                    <tr>
                        <td>Pukul</td>
                        <td>:</td>
                        <td>{{ $jamPertemuan }} WIB</td>
                    </tr>
                    <tr>
                        <td>Tempat</td>
                        <td>:</td>
                        <td>{{ $pertemuan->tempat ?: 'Ruang Rapat Madrasah' }}</td>
                    </tr>
                    <tr>
                        <td>Agenda</td>
                        <td>:</td>
                        <td>{{ $pertemuan->agenda }}</td>
                    </tr>
                </table>

                <p style="text-align: justify;">
                    Mengingat pentingnya kegiatan ini demi peningkatan mutu pembelajaran, kehadiran Bapak/Ibu tepat pada waktunya sangat kami harapkan.
                    Demikian undangan ini disampaikan, atas perhatian dan kerjasamanya kami ucapkan terima kasih.
                </p>
                <p><em>Wassalamu'alaikum Wr. Wb.</em></p>

                <table style="width: 100%; margin-top: 22px; page-break-inside: avoid;">
                    <tr>
                        <td style="width: 60%;"></td>
                        <td style="width: 40%; text-align: center;">
                            <strong>Kepala Madrasah</strong>
                            <div style="height: 55px;"></div>
                            <div style="font-weight: bold; text-decoration: underline;">{{ $namaKepala }}</div>
                            <div>NIP. {{ $nipKepala }}</div>
                        </td>
                    </tr>
                </table>
            </div>
        @endif

        {{-- 2. DAFTAR HADIR --}}
        @if($bagian === 'semua' || $bagian === 'daftar_hadir')
            <div class="doc-section">
                <x-kop-surat :useBase64="true" />

                <div class="doc-title">
                    <h1>Daftar Hadir Pertemuan Supervisi</h1>
                    <p>{{ $pertemuan->perihal }}</p>
                </div>

                <table class="meta-table">
                    <tr><td style="width: 130px;">Hari / Tanggal</td><td style="width: 12px;">:</td><td>{{ $tglPertemuan }}</td></tr>
                    <tr><td>Pukul</td><td>:</td><td>{{ $jamPertemuan }} WIB</td></tr>
                    <tr><td>Tempat</td><td>:</td><td>{{ $pertemuan->tempat ?: '-' }}</td></tr>
                </table>

                <table class="pdf-table">
                    <thead>
                        <tr>
                            <th style="width: 34px;">No</th>
                            <th>Nama Lengkap</th>
                            <th style="width: 140px;">NIP / NUPTK</th>
                            <th style="width: 150px;">Jabatan / Mapel</th>
                            <th style="width: 110px;">Tanda Tangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($peserta as $idx => $ps)
                            <tr>
                                <td style="text-align: center;">{{ $idx + 1 }}</td>
                                <td>{{ $ps['nama'] ?? '-' }}</td>
                                <td>{{ $ps['nip'] ?? '-' }}</td>
                                <td>{{ $ps['jabatan'] ?? '-' }}</td>
                                <td style="height: 28px; text-align: {{ $idx % 2 === 0 ? 'left' : 'right' }};">{{ $idx + 1 }}. ..........</td>
                            </tr>
                        @empty
                            @for($k = 1; $k <= 5; $k++)
                                <tr>
                                    <td style="text-align: center;">{{ $k }}</td>
                                    <td></td><td></td><td></td>
                                    <td style="height: 28px;">{{ $k }}. ..........</td>
                                </tr>
                            @endfor
                        @endforelse
                    </tbody>
                </table>

                <table style="width: 100%; margin-top: 22px; page-break-inside: avoid;">
                    <tr>
                        <td style="width: 60%;"></td>
                        <td style="width: 40%; text-align: center;">
                            Mengetahui,<br>
                            <strong>Kepala Madrasah</strong>
                            <div style="height: 55px;"></div>
                            <div style="font-weight: bold; text-decoration: underline;">{{ $namaKepala }}</div>
                            <div>NIP. {{ $nipKepala }}</div>
                        </td>
                    </tr>
                </table>
            </div>
        @endif

        {{-- 3. NOTULEN PERTEMUAN --}}
        @if($bagian === 'semua' || $bagian === 'notulen')
            <div class="doc-section">
                <x-kop-surat :useBase64="true" />

                <div class="doc-title">
                    <h1>Notulen Pertemuan Supervisi</h1>
                    <p>{{ $pertemuan->perihal }}</p>
                </div>

                <table class="meta-table">
                    <tr><td style="width: 140px;">Jenis Pertemuan</td><td style="width: 12px;">:</td><td>{{ $pertemuan->jenisLabel() }}</td></tr>
                    <tr><td>Hari / Tanggal</td><td>:</td><td>{{ $tglPertemuan }}</td></tr>
                    <tr><td>Pukul</td><td>:</td><td>{{ $jamPertemuan }} WIB</td></tr>
                    <tr><td>Tempat</td><td>:</td><td>{{ $pertemuan->tempat ?: '-' }}</td></tr>
                    <tr><td>Pimpinan Rapat</td><td>:</td><td>{{ $pertemuan->pimpinan_rapat ?: $namaKepala }}</td></tr>
                    <tr><td>Notulis</td><td>:</td><td>{{ $pertemuan->notulis ?: '-' }}</td></tr>
                    <tr><td>Jumlah Peserta</td><td>:</td><td>{{ collect($peserta)->where('hadir', true)->count() }} dari {{ count($peserta) }} peserta</td></tr>
                </table>

                <p style="font-weight: bold; margin: 10px 0 3px;">A. Susunan Acara</p>
                <div class="pre-wrap">{{ $pertemuan->susunan_acara ?: '-' }}</div>

                <p style="font-weight: bold; margin: 10px 0 3px;">B. Jalannya Pertemuan &amp; Catatan Pembahasan</p>
                <div class="pre-wrap">{{ $pertemuan->notulen ?: '-' }}</div>

                <p style="font-weight: bold; margin: 10px 0 3px;">C. Kesimpulan / Kesepakatan</p>
                <div class="pre-wrap">{{ $pertemuan->kesepakatan ?: '-' }}</div>

                <table style="width: 100%; margin-top: 24px; page-break-inside: avoid;">
                    <tr>
                        <td style="width: 50%; text-align: center;">
                            Mengetahui,<br>
                            <strong>Pimpinan Rapat / Kepala Madrasah</strong>
                            <div style="height: 55px;"></div>
                            <div style="font-weight: bold; text-decoration: underline;">{{ $pertemuan->pimpinan_rapat ?: $namaKepala }}</div>
                        </td>
                        <td style="width: 50%; text-align: center;">
                            {{ $kotaMadrasah }}, {{ $tglSurat }}<br>
                            <strong>Notulis</strong>
                            <div style="height: 55px;"></div>
                            <div style="font-weight: bold; text-decoration: underline;">{{ $pertemuan->notulis ?: '-' }}</div>
                        </td>
                    </tr>
                </table>
            </div>
        @endif

        {{-- 4. BERITA ACARA PERTEMUAN --}}
        @if($bagian === 'semua' || $bagian === 'berita_acara')
            <div class="doc-section">
                <x-kop-surat :useBase64="true" />

                <div class="doc-title">
                    <h1>Berita Acara Pertemuan Supervisi Pembelajaran</h1>
                    <p>Nomor: {{ $pertemuan->nomor_surat ?: '-' }}</p>
                </div>

                <p style="text-align: justify;">
                    Pada hari ini <strong>{{ $tglPertemuan }}</strong> pukul {{ $jamPertemuan }} WIB, bertempat di
                    <strong>{{ $pertemuan->tempat ?: $schoolName }}</strong>, telah dilaksanakan kegiatan
                    <strong>{{ $pertemuan->perihal }}</strong> ({{ $pertemuan->jenisLabel() }}) untuk Tahun Pelajaran
                    {{ $pertemuan->academicYear?->name ?? '-' }} Semester {{ ucfirst((string) $pertemuan->academicYear?->semester) }}
                    yang dihadiri oleh {{ collect($peserta)->where('hadir', true)->count() }} orang peserta sebagaimana tercantum dalam Daftar Hadir terlampir.
                </p>

                <p style="font-weight: bold; margin: 10px 0 4px;">Hasil dan Kesepakatan Pertemuan:</p>
                <div class="pre-wrap">{{ $pertemuan->kesepakatan ?: $pertemuan->agenda }}</div>

                <p style="text-align: justify; margin-top: 10px;">
                    Demikian Berita Acara ini dibuat dengan sesungguhnya untuk dapat dipergunakan sebagaimana mestinya dalam pelaksanaan penjaminan mutu pembelajaran di {{ $schoolName }}.
                </p>

                <table style="width: 100%; margin-top: 24px; page-break-inside: avoid;">
                    <tr>
                        <td style="width: 50%; text-align: center;">
                            <strong>Pimpinan Rapat / Kepala Madrasah</strong>
                            <div style="height: 55px;"></div>
                            <div style="font-weight: bold; text-decoration: underline;">{{ $pertemuan->pimpinan_rapat ?: $namaKepala }}</div>
                        </td>
                        <td style="width: 50%; text-align: center;">
                            {{ $kotaMadrasah }}, {{ $tglSurat }}<br>
                            <strong>Perwakilan Guru / Peserta</strong>
                            <div style="height: 55px;"></div>
                            <div style="font-weight: bold; text-decoration: underline;">{{ $pertemuan->perwakilan_guru ?: '-' }}</div>
                        </td>
                    </tr>
                </table>
            </div>
        @endif
    </div>
</x-print-preview-layout>
