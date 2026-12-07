<x-print-preview-layout title="Program Pengawasan Pembelajaran" paperSize="A4" orientation="portrait" :backUrl="$backUrl">
    <style>
        .doc-body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; line-height: 1.45; color: #000; }
        .doc-title { text-align: center; margin: 14px 0 16px; }
        .doc-title h1 { font-size: 13pt; font-weight: bold; text-transform: uppercase; text-decoration: underline; margin: 0; }
        .doc-title p { font-size: 10pt; margin: 4px 0 0; }
        .bab-title { font-size: 11.5pt; font-weight: bold; text-transform: uppercase; margin: 14px 0 6px; border-bottom: 1px solid #000; padding-bottom: 2px; }
        .sub-title { font-weight: bold; margin: 8px 0 3px; }
        .pre-wrap { white-space: pre-line; text-align: justify; margin: 0 0 6px; }
        .pdf-table { width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-top: 6px; }
        .pdf-table th, .pdf-table td { border: 1px solid #000; padding: 5px 6px; vertical-align: top; }
        .pdf-table th { background: #e2e8f0; text-align: left; font-weight: bold; }
        .page-break { page-break-before: always; }
    </style>

    <div class="doc-body">
        <x-kop-surat :useBase64="true" />

        @php
            $kotaMadrasah = $setting?->region_district ?: 'Tanggamus';
            $namaKepala = $setting?->headmasterTeacher?->user?->name ?? $setting?->headmaster_name ?? 'Kepala Madrasah';
            $nipKepala = $setting?->headmasterTeacher?->nip ?? $setting?->headmaster_nip ?? '-';
            $tglPenetapan = $program->tanggal_penetapan ? $program->tanggal_penetapan->locale('id')->isoFormat('D MMMM Y') : now()->locale('id')->isoFormat('D MMMM Y');
        @endphp

        <div class="doc-title">
            <h1>{{ $program->judul }}</h1>
            <p>Nomor: {{ $program->nomor_dokumen ?: '-' }} | Tahun Pelajaran {{ $program->academicYear?->name ?? '-' }} ({{ ucfirst((string) $program->academicYear?->semester) }})</p>
        </div>

        <div class="bab-title">Dasar Hukum</div>
        <div class="pre-wrap">{{ $program->dasar_hukum }}</div>

        <div class="bab-title">BAB I — PENDAHULUAN</div>
        <div class="sub-title">A. Latar Belakang</div>
        <div class="pre-wrap">{{ $program->latar_belakang }}</div>
        <div class="sub-title">B. Tujuan</div>
        <div class="pre-wrap">{{ $program->tujuan }}</div>
        <div class="sub-title">C. Ruang Lingkup</div>
        <div class="pre-wrap">{{ $program->ruang_lingkup }}</div>
        <div class="sub-title">D. Sasaran</div>
        <div class="pre-wrap">{{ $program->sasaran }}</div>

        <div class="bab-title">BAB II — PROGRAM SUPERVISI PEMBELAJARAN</div>
        <div class="sub-title">A. Pendekatan, Metode, dan Teknik Supervisi</div>
        <div class="pre-wrap">{{ $program->pendekatan_metode }}</div>
        <div class="sub-title">B. Prinsip-Prinsip Supervisi</div>
        <div class="pre-wrap">{{ $program->prinsip_supervisi }}</div>
        <div class="sub-title">C. Target dan Indikator Keberhasilan</div>
        <div class="pre-wrap">{{ $program->indikator_keberhasilan }}</div>

        @if($jenisList->isNotEmpty())
            <div class="sub-title">D. Instrumen Supervisi Aktif</div>
            <table class="pdf-table">
                <thead>
                    <tr>
                        <th style="width: 30px; text-align: center;">No</th>
                        <th>Nama Instrumen</th>
                        <th>Kategori</th>
                        <th style="width: 70px; text-align: center;">Bobot</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($jenisList as $i => $jenis)
                        <tr>
                            <td style="text-align: center;">{{ $i + 1 }}</td>
                            <td>{{ $jenis->nama }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $jenis->kategori_supervisi)) }}</td>
                            <td style="text-align: center;">{{ $jenis->bobot }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="bab-title">BAB III — RENCANA PELAKSANAAN</div>
        @if(!empty($program->jadwal_rencana))
            <table class="pdf-table">
                <thead>
                    <tr>
                        <th style="width: 30px; text-align: center;">No</th>
                        <th>Tahap Kegiatan</th>
                        <th>Waktu Pelaksanaan</th>
                        <th>Penanggung Jawab</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($program->jadwal_rencana as $i => $row)
                        <tr>
                            <td style="text-align: center;">{{ $i + 1 }}</td>
                            <td>{{ $row['tahap'] ?? '-' }}</td>
                            <td>{{ $row['waktu'] ?? '-' }}</td>
                            <td>{{ $row['penanggung_jawab'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if($supervisors->isNotEmpty())
            <div class="sub-title">Tim Pelaksana Supervisi</div>
            <table class="pdf-table">
                <thead>
                    <tr>
                        <th style="width: 30px; text-align: center;">No</th>
                        <th>Nama Supervisor</th>
                        <th>Jabatan</th>
                        <th>Nomor SK</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($supervisors as $i => $sup)
                        <tr>
                            <td style="text-align: center;">{{ $i + 1 }}</td>
                            <td>{{ $sup->teacher?->user?->name ?? '-' }}</td>
                            <td>{{ $sup->jabatan ?? 'Tim Supervisi' }}</td>
                            <td>{{ $sup->nomor_sk ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if(!empty($program->penutup))
            <div class="bab-title">BAB IV — PENUTUP</div>
            <div class="pre-wrap">{{ $program->penutup }}</div>
        @endif

        <table style="width: 100%; border-collapse: collapse; margin-top: 24px; page-break-inside: avoid; font-size: 10pt;">
            <tr>
                <td style="width: 50%; text-align: center; vertical-align: top;">
                    @if($program->pengawas_nama)
                        Mengetahui,<br>
                        <strong>Pengawas Pembina Madrasah</strong>
                        <div style="height: 55px;"></div>
                        <div style="font-weight: bold; text-decoration: underline;">{{ $program->pengawas_nama }}</div>
                        <div>NIP. {{ $program->pengawas_nip ?: '-' }}</div>
                    @elseif($program->komite_nama)
                        Mengetahui,<br>
                        <strong>Ketua Komite Madrasah</strong>
                        <div style="height: 55px;"></div>
                        <div style="font-weight: bold; text-decoration: underline;">{{ $program->komite_nama }}</div>
                    @endif
                </td>
                <td style="width: 50%; text-align: center; vertical-align: top;">
                    {{ $kotaMadrasah }}, <span class="js-print-date" data-date="{{ ($program->tanggal_penetapan ?? now())->format('Y-m-d') }}">{{ $tglPenetapan }}</span><br>
                    <strong>Kepala Madrasah</strong>
                    <div style="height: 55px;"></div>
                    <div style="font-weight: bold; text-decoration: underline;">{{ $namaKepala }}</div>
                    <div>NIP. {{ $nipKepala }}</div>
                </td>
            </tr>
        </table>
    </div>
</x-print-preview-layout>
