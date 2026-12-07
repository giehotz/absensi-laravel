@php
    $principalName = $setting?->headmasterTeacher?->user?->name ?? $setting?->card_principal_name ?? '............................';
    $principalNip = $setting?->headmasterTeacher?->nip ?? $setting?->card_principal_nip;
    $city = $setting?->school_city ?: 'Tanggamus';
    $printedDateLabel = now()->translatedFormat('d F Y');
@endphp

<x-print-preview-layout
    :title="'Daftar Data Siswa Per Rombel'"
    :backUrl="route('admin.students.index', request()->query())"
    paperSize="A4"
    orientation="landscape"
>
    <style>
        .doc-sheet {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            font-size: 10pt;
            line-height: 1.35;
        }
        .doc-title {
            text-align: center;
            margin: 12px 0 10px 0;
        }
        .doc-title h2 {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 0;
        }
        .doc-meta {
            width: 100%;
            margin-bottom: 8px;
            font-size: 10pt;
            border-collapse: collapse;
        }
        .doc-meta td {
            padding: 1px 4px;
            vertical-align: top;
        }
        table.student-report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
        }
        table.student-report-table th,
        table.student-report-table td {
            border: 1px solid #000;
            padding: 4px 6px;
            vertical-align: middle;
        }
        table.student-report-table th {
            background-color: #f2f2f2;
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 9pt;
        }
        table.student-report-table tbody tr {
            page-break-inside: avoid;
        }
        .signature-section {
            width: 100%;
            margin-top: 24px;
            page-break-inside: avoid;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10pt;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 16px;
        }
        .rombel-block + .rombel-block {
            margin-top: 24px;
        }
        @media screen {
            .page-break {
                margin: 24px 0;
                padding-bottom: 12px;
                border-bottom: 2px dashed #94a3b8;
            }
        }
        @media print {
            .rombel-block + .rombel-block {
                margin-top: 0;
            }
            .page-break {
                page-break-after: always;
                break-after: page;
            }
        }
    </style>

    <div class="doc-sheet">
        @forelse($rombelGroups as $group)
            <section class="rombel-block {{ ! $loop->last ? 'page-break' : '' }}">
                <x-kop-surat :useBase64="true" />

                <div class="doc-title">
                    <h2>DAFTAR DATA SISWA</h2>
                </div>

                <table class="doc-meta">
                    <tr>
                        <td style="width: 14%; font-weight: bold;">Rombel / Kelas</td>
                        <td style="width: 36%;">: {{ $group['class_name'] }}</td>
                        <td style="width: 16%; font-weight: bold;">Tahun Pelajaran</td>
                        <td style="width: 34%;">: {{ $selectedAcademicYear ?: 'Semua Tahun Pelajaran' }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: bold;">Wali Kelas</td>
                        <td>: {{ $group['homeroom_name'] }}</td>
                        <td style="font-weight: bold;">Jumlah Siswa</td>
                        <td>: {{ $group['students']->count() }} siswa</td>
                    </tr>
                </table>

                <table class="student-report-table">
                    <thead>
                        <tr>
                            <th style="width: 4%;">No</th>
                            <th style="width: 18%;">Nama Siswa</th>
                            <th style="width: 9%;">NIS</th>
                            <th style="width: 10%;">NISN</th>
                            <th style="width: 8%;">Kelas</th>
                            <th style="width: 12%;">Tempat Lahir</th>
                            <th style="width: 11%;">Tanggal Lahir</th>
                            <th style="width: 14%;">Nama Ayah</th>
                            <th style="width: 14%;">Nama Ibu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($group['students'] as $index => $student)
                            <tr>
                                <td style="text-align: center;">{{ $index + 1 }}</td>
                                <td>{{ $student->user?->name ?? '-' }}</td>
                                <td style="text-align: center;">{{ $student->nis ?: '-' }}</td>
                                <td style="text-align: center;">{{ $student->nisn ?: '-' }}</td>
                                <td style="text-align: center;">{{ $student->schoolClass?->name ?? '-' }}</td>
                                <td>{{ $student->birth_place ?: '-' }}</td>
                                <td style="text-align: center;">{{ $student->birth_date?->format('d/m/Y') ?? '-' }}</td>
                                <td>{{ $student->father_name ?: '-' }}</td>
                                <td>{{ $student->mother_name ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="signature-section">
                    <table class="signature-table">
                        <tr>
                            <td>
                                <div>Mengetahui,</div>
                                <div>Kepala Madrasah</div>
                                <div style="height: 58px;"></div>
                                <div style="font-weight: bold; text-decoration: underline;">{{ $principalName }}</div>
                                @if(! empty($principalNip))
                                    <div>NIP. {{ $principalNip }}</div>
                                @endif
                            </td>
                            <td>
                                <div>{{ $city }}, <span class="js-print-date">{{ $printedDateLabel }}</span></div>
                                <div>Wali Kelas {{ $group['class_name'] }}</div>
                                <div style="height: 58px;"></div>
                                <div style="font-weight: bold; text-decoration: underline;">{{ $group['homeroom_name'] }}</div>
                                @if(! empty($group['homeroom_nip']))
                                    <div>NIP. {{ $group['homeroom_nip'] }}</div>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </section>
        @empty
            <x-kop-surat :useBase64="true" />
            <div style="text-align: center; padding: 48px 16px; font-weight: bold;">
                Tidak ada data siswa yang sesuai dengan filter saat ini.
            </div>
        @endforelse
    </div>
</x-print-preview-layout>
