@php
    $documentPeriodLabel = $isAllYears
        ? 'Seluruh Tahun Pelajaran'
        : ($academicYear
            ? $academicYear->name.' — Semester '.ucfirst((string) $academicYear->semester)
            : 'Seluruh Tahun Pelajaran');

    $analysisPeriodLabel = $analysis['period_label']
        ?? ($academicYear
            ? $academicYear->name.' — Semester '.ucfirst((string) $academicYear->semester)
            : '-');

    $switchOrientation = $orientation === 'landscape' ? 'portrait' : 'landscape';
    $switchOrientationUrl = route('supervisi.admin.laporan.print-bab-3c', [
        'academic_year_id' => $selectedYearId,
        'orientation' => $switchOrientation,
        'polos' => $isPolos ? 1 : 0,
    ]);
    $togglePolosUrl = route('supervisi.admin.laporan.print-bab-3c', [
        'academic_year_id' => $selectedYearId,
        'orientation' => $orientation,
        'polos' => $isPolos ? 0 : 1,
    ]);

    $clusterLabels = [
        'pengayaan' => 'Pengayaan',
        'pendampingan' => 'Pendampingan',
        'pembinaan_khusus' => 'Pembinaan Khusus',
        'belum_dinilai' => 'Belum Dinilai',
    ];
    $clusterRecommendations = [
        'pengayaan' => 'Diberikan pengayaan dan diusulkan menjadi mentor/peer coach.',
        'pendampingan' => 'Didampingi melalui KKG, coaching TIRTA, dan observasi lanjutan.',
        'pembinaan_khusus' => 'Dibina secara intensif oleh kepala madrasah dan pengawas, lalu disupervisi ulang.',
        'belum_dinilai' => 'Dijadwalkan ulang dan diselesaikan penilaiannya pada periode berikutnya.',
    ];
    $kategoriLabels = [
        'reguler' => 'Reguler',
        'observasi_kelas_pmm' => 'Observasi Kelas (PMM)',
        'perangkat_ajar' => 'Perangkat Ajar',
        'kma_6334' => 'KMA 6334/2021',
    ];
    $predikatRanges = [
        'Baik Sekali' => '≥ 86',
        'Baik' => '70 – 85,99',
        'Cukup' => '55 – 69,99',
        'Kurang' => '< 55',
        'Belum Dinilai' => '-',
    ];
@endphp

<x-print-preview-layout
    :title="$title"
    paperSize="A4"
    :orientation="$orientation"
    :backUrl="$backUrl">

    <style>
        .doc-body { font-family: 'Times New Roman', Times, serif; color: #000; font-size: 9.5pt; line-height: 1.45; }
        .doc-body h1, .doc-body h2, .doc-body h3 { font-family: 'Times New Roman', Times, serif; }
        .doc-title { font-size: 13pt; font-weight: bold; text-transform: uppercase; text-align: center; margin: 0; line-height: 1.25; }
        .doc-subtitle { font-size: 10pt; text-align: center; margin: 3px 0 0; }
        .doc-identity { font-size: 8.5pt; text-align: center; margin: 2px 0 0; color: #333; }
        .doc-section-title { font-size: 10.5pt; font-weight: bold; text-transform: uppercase; border-bottom: 1px solid #000; padding-bottom: 2px; margin: 14px 0 6px; }
        .doc-subsection-title { font-size: 9.5pt; font-weight: bold; margin: 10px 0 4px; }
        .doc-body p { margin: 0 0 5px; text-align: justify; }
        .doc-list { margin: 0 0 6px 18px; padding: 0; }
        .doc-list li { margin-bottom: 3px; text-align: justify; }
        .doc-table { width: 100%; border-collapse: collapse; font-size: 8pt; margin: 4px 0 8px; table-layout: fixed; }
        .doc-table caption { caption-side: top; text-align: left; font-size: 8pt; font-weight: bold; padding: 2px 0 4px; }
        .doc-table th, .doc-table td { border: 1px solid #000; padding: 3px 5px; vertical-align: top; overflow-wrap: anywhere; word-break: break-word; }
        .doc-table thead th { background: #EAEAEA; font-weight: bold; text-align: center; }
        .doc-table .num { text-align: center; font-variant-numeric: tabular-nums; }
        .doc-table .muted { color: #333; font-size: 7.5pt; }
        .doc-table.compact { font-size: 7.4pt; }
        .doc-table.compact th, .doc-table.compact td { padding: 2px 3px; }
        .doc-signature { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 18px; page-break-inside: avoid; break-inside: avoid; text-align: center; }
        .doc-signature p { margin: 0; text-align: center; }
        .doc-signature .signature-space { height: 52px; }
        .doc-signature .name { font-weight: bold; text-decoration: underline; }
        .doc-note { font-size: 8pt; font-style: italic; }
        @media print {
            .no-print-switcher { display: none !important; }
            .doc-table { font-size: 7.8pt; }
            .doc-table.compact { font-size: 7.2pt; }
            .doc-body { font-size: 9.5pt; }
        }
    </style>

    <div class="no-print-switcher" style="margin-bottom: 10px; padding: 8px 10px; background: #FFF9DB; border: 1px solid #000; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; font-family: sans-serif; font-size: 11px;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
            <span>Dokumen: <strong>{{ $documentPeriodLabel }}</strong></span>
            <form method="GET" action="{{ route('supervisi.admin.laporan.print-bab-3c') }}" style="display: flex; align-items: center; gap: 6px;">
                <label for="academic_year_id" style="font-weight: bold;">Tahun:</label>
                <select name="academic_year_id" id="academic_year_id" onchange="this.form.submit()" style="padding: 3px 6px; border: 1px solid #000; background: #fff; font-size: 11px;">
                    @foreach($academicYears as $year)
                        <option value="{{ $year->id }}" @selected((string) $selectedYearId === (string) $year->id)>
                            {{ $year->name }} — {{ ucfirst((string) $year->semester) }}
                        </option>
                    @endforeach
                    <option value="all" @selected($selectedYearId === 'all')>Semua Tahun</option>
                </select>
                <input type="hidden" name="orientation" value="{{ $orientation }}">
                @if($isPolos)
                    <input type="hidden" name="polos" value="1">
                @endif
                <button type="submit" style="padding: 3px 8px; border: 1px solid #000; background: #FFD43B; font-weight: bold; font-size: 11px; cursor: pointer;">Terapkan</button>
            </form>
        </div>
        <div style="display: flex; flex-wrap: wrap; gap: 6px;">
            <a href="{{ $togglePolosUrl }}" style="padding: 4px 10px; background: #fff; color: #000; font-weight: bold; border: 1px solid #000; text-decoration: none;">
                {{ $isPolos ? 'Tampilkan TTD' : 'Mode Polos' }}
            </a>
            <a href="{{ $switchOrientationUrl }}" style="padding: 4px 10px; background: #FFD43B; color: #000; font-weight: bold; border: 1px solid #000; text-decoration: none;">
                Ubah ke {{ ucfirst($switchOrientation) }}
            </a>
        </div>
    </div>

    <div class="doc-body">
        <x-kop-surat :useBase64="true" />

        <div style="text-align: center; margin-bottom: 10px;">
            <h1 class="doc-title">Program Perencanaan &amp; Laporan Pelaksanaan Supervisi Pembelajaran</h1>
            <p class="doc-subtitle">BAB III C — SK Dirjen Pendis Nomor 6334 Tahun 2021</p>
            <p class="doc-identity">{{ $documentPeriodLabel }}</p>
        </div>

        @if($isAllYears)
            <p class="doc-note" style="text-align: center;">
                Tabel jadwal menampilkan seluruh tahun pelajaran. Analisis dan hasil per guru mengacu pada {{ $analysisPeriodLabel }}.
            </p>
        @endif

        <h2 style="font-size: 11pt; font-weight: bold; text-align: center; text-transform: uppercase; margin: 12px 0 8px; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 0;">
            Bagian A — Program Perencanaan Supervisi Pembelajaran
        </h2>

        <h3 class="doc-subsection-title">A. Dasar Hukum</h3>
        <ol class="doc-list">
            <li>Undang-Undang Nomor 20 Tahun 2003 tentang Sistem Pendidikan Nasional.</li>
            <li>Peraturan Pemerintah Nomor 57 Tahun 2021 tentang Standar Nasional Pendidikan.</li>
            <li>Peraturan Menteri Pendidikan Nasional Nomor 13 Tahun 2007 tentang Standar Kepala Sekolah/Madrasah.</li>
            <li>Keputusan Menteri Agama Nomor 624 Tahun 2021 tentang Pedoman Supervisi Pembelajaran pada Madrasah.</li>
            <li>Keputusan Direktur Jenderal Pendidikan Islam Nomor 6334 Tahun 2021 tentang Petunjuk Teknis Supervisi Pembelajaran pada Madrasah Ibtidaiyah.</li>
            @if($academicYear)
                <li>Program Kerja dan Kalender Pendidikan {{ $setting?->school_name ?? 'Madrasah' }} Tahun Pelajaran {{ $academicYear->name }}.</li>
            @endif
        </ol>

        <h3 class="doc-subsection-title">B. Latar Belakang</h3>
        <p>Supervisi pembelajaran merupakan bagian dari sistem penjaminan mutu pendidikan madrasah. Kegiatan ini diarahkan pada pembinaan profesionalisme guru agar perencanaan, pelaksanaan, dan penilaian pembelajaran berjalan efektif, bermakna, serta selaras dengan kebutuhan peserta didik.</p>
        <p>Keputusan Menteri Agama Nomor 624 Tahun 2021 menegaskan bahwa supervisi pembelajaran dilaksanakan melalui tahapan perencanaan, pelaksanaan, evaluasi dan analisis, serta tindak lanjut. Setiap tahapan memerlukan dokumen perencanaan yang jelas dan laporan pelaksanaan yang dapat dipertanggungjawabkan.</p>
        <p>Oleh karena itu, program perencanaan dan laporan pelaksanaan supervisi ini disusun sebagai pedoman kerja Tim Supervisor, bahan refleksi guru, serta dasar pengambilan keputusan kepala madrasah dalam meningkatkan mutu pembelajaran.</p>

        <h3 class="doc-subsection-title">C. Tujuan</h3>
        <p><strong>Tujuan umum:</strong> meningkatkan mutu proses dan hasil pembelajaran melalui pembinaan profesional guru yang terencana, kolaboratif, dan berkelanjutan.</p>
        <p><strong>Tujuan khusus:</strong></p>
        <ul class="doc-list">
            <li>Memetakan mutu perencanaan pembelajaran yang disusun guru.</li>
            <li>Memetakan mutu pelaksanaan pembelajaran di kelas.</li>
            <li>Memetakan mutu penilaian dan umpan balik pembelajaran.</li>
            <li>Mengidentifikasi kekuatan serta area perbaikan pembelajaran setiap guru.</li>
            <li>Menyusun rencana tindak lanjut pembinaan, pendampingan, dan pengayaan.</li>
            <li>Menyediakan data yang objektif bagi pengembangan kompetensi guru dan madrasah.</li>
        </ul>

        <h3 class="doc-subsection-title">D. Manfaat dan Fungsi</h3>
        <ul class="doc-list">
            <li><strong>Bagi kepala madrasah:</strong> menjadi dasar pembinaan, penilaian kinerja, dan pengambilan keputusan mutu pembelajaran.</li>
            <li><strong>Bagi guru:</strong> memperoleh umpan balik yang spesifik untuk memperbaiki perencanaan, pelaksanaan, dan penilaian pembelajaran.</li>
            <li><strong>Bagi madrasah:</strong> tersedia data mutu pembelajaran yang terukur dan terdokumentasi sebagai bahan evaluasi program.</li>
            <li><strong>Bagi pengawas:</strong> menjadi bahan pendampingan dan pembinaan berkelanjutan pada tingkat madrasah.</li>
        </ul>

        <h3 class="doc-subsection-title">E. Ruang Lingkup dan Sasaran</h3>
        <p>Ruang lingkup supervisi meliputi perencanaan pembelajaran, pelaksanaan pembelajaran, penilaian pembelajaran, evaluasi dan analisis hasil, serta tindak lanjut. Sasaran supervisi adalah guru yang dijadwalkan pada periode yang tercantum dalam dokumen ini.</p>
        <table class="doc-table">
            <caption>Tabel 1. Sasaran dan cakupan pelaksanaan supervisi</caption>
            <colgroup>
                <col style="width: 40%">
                <col style="width: 60%">
            </colgroup>
            <thead>
                <tr>
                    <th scope="col">Komponen</th>
                    <th scope="col">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Guru sasaran</td>
                    <td>{{ $stats['total_guru'] }} orang (berdasarkan jadwal aktif)</td>
                </tr>
                <tr>
                    <td>Jadwal supervisi</td>
                    <td>{{ $stats['total_jadwal'] }} kegiatan</td>
                </tr>
                <tr>
                    <td>Tim supervisor</td>
                    <td>{{ $stats['total_supervisor'] }} orang</td>
                </tr>
                <tr>
                    <td>Instrumen aktif</td>
                    <td>{{ $instrumen->count() }} instrumen</td>
                </tr>
                <tr>
                    <td>Periode</td>
                    <td>{{ $documentPeriodLabel }}</td>
                </tr>
            </tbody>
        </table>

        <h3 class="doc-subsection-title">F. Tim Supervisor</h3>
        <table class="doc-table">
            <caption>Tabel 2. Tim supervisor yang ditugaskan</caption>
            <colgroup>
                <col style="width: 5%">
                <col style="width: 24%">
                <col style="width: 20%">
                <col style="width: 19%">
                <col style="width: 18%">
                <col style="width: 14%">
            </colgroup>
            <thead>
                <tr>
                    <th scope="col">No</th>
                    <th scope="col">Nama</th>
                    <th scope="col">NIP</th>
                    <th scope="col">Jabatan</th>
                    <th scope="col">Nomor SK</th>
                    <th scope="col">Tanggal Penugasan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($supervisors as $idx => $supervisor)
                    <tr>
                        <td class="num">{{ $idx + 1 }}</td>
                        <td><strong>{{ $supervisor->teacher?->user?->name ?? '-' }}</strong></td>
                        <td>{{ $supervisor->teacher?->nip ?: '-' }}</td>
                        <td>{{ $supervisor->jabatan ?: 'Tim Supervisor' }}</td>
                        <td>{{ $supervisor->nomor_sk ?: '-' }}</td>
                        <td class="num">{{ $supervisor->tanggal_penugasan?->translatedFormat('d/m/Y') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="num">Belum ada tim supervisor aktif terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <h3 class="doc-subsection-title">G. Pendekatan, Teknik, dan Instrumen</h3>
        <p>Pendekatan dan teknik supervisi dipilih sesuai kebutuhan guru dan karakteristik kegiatan. Instrumen yang digunakan adalah instrumen aktif yang telah ditetapkan oleh madrasah.</p>
        <table class="doc-table">
            <caption>Tabel 3. Rekapitulasi pendekatan dan teknik supervisi</caption>
            <colgroup>
                <col style="width: 36%">
                <col style="width: 14%">
                <col style="width: 36%">
                <col style="width: 14%">
            </colgroup>
            <thead>
                <tr>
                    <th scope="col">Pendekatan</th>
                    <th scope="col">Jumlah</th>
                    <th scope="col">Teknik</th>
                    <th scope="col">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $pendekatanRows = collect($stats['pendekatan_counts'] ?? []);
                    $teknikRows = collect($stats['teknik_counts'] ?? []);
                    $maxRows = max($pendekatanRows->count(), $teknikRows->count(), 1);
                @endphp
                @for($row = 0; $row < $maxRows; $row++)
                    @php
                        $pendekatanKey = $pendekatanRows->keys()->get($row);
                        $teknikKey = $teknikRows->keys()->get($row);
                    @endphp
                    <tr>
                        <td>{{ $pendekatanKey !== null ? ($pendekatanOptions[$pendekatanKey] ?? ucfirst(str_replace('_', ' ', $pendekatanKey))) : '-' }}</td>
                        <td class="num">{{ $pendekatanKey !== null ? $pendekatanRows[$pendekatanKey] : '-' }}</td>
                        <td>{{ $teknikKey !== null ? ($teknikOptions[$teknikKey] ?? ucfirst(str_replace('_', ' ', $teknikKey))) : '-' }}</td>
                        <td class="num">{{ $teknikKey !== null ? $teknikRows[$teknikKey] : '-' }}</td>
                    </tr>
                @endfor
            </tbody>
        </table>

        <table class="doc-table">
            <caption>Tabel 4. Instrumen supervisi aktif</caption>
            <colgroup>
                <col style="width: 6%">
                <col style="width: 38%">
                <col style="width: 18%">
                <col style="width: 24%">
                <col style="width: 14%">
            </colgroup>
            <thead>
                <tr>
                    <th scope="col">No</th>
                    <th scope="col">Nama Instrumen</th>
                    <th scope="col">Kode</th>
                    <th scope="col">Kategori</th>
                    <th scope="col">Skor Maks.</th>
                </tr>
            </thead>
            <tbody>
                @forelse($instrumen as $idx => $item)
                    <tr>
                        <td class="num">{{ $idx + 1 }}</td>
                        <td>{{ $item->nama }}</td>
                        <td>{{ $item->kode }}</td>
                        <td>{{ $kategoriLabels[$item->kategori_supervisi] ?? ucfirst(str_replace('_', ' ', (string) $item->kategori_supervisi)) }}</td>
                        <td class="num">{{ $item->skor_maksimal }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="num">Belum ada instrumen aktif.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <h3 class="doc-subsection-title">H. Jadwal Pelaksanaan Supervisi</h3>
        <table class="doc-table">
            <caption>Tabel 5. Jadwal pelaksanaan supervisi pembelajaran</caption>
            <colgroup>
                <col style="width: 5%">
                <col style="width: 12%">
                <col style="width: 9%">
                <col style="width: 19%">
                <col style="width: 13%">
                <col style="width: 15%">
                <col style="width: 12%">
                <col style="width: 15%">
            </colgroup>
            <thead>
                <tr>
                    <th scope="col">No</th>
                    <th scope="col">Hari/Tanggal</th>
                    <th scope="col">Jam</th>
                    <th scope="col">Guru/NIP</th>
                    <th scope="col">Kelas/Mapel</th>
                    <th scope="col">Supervisor</th>
                    <th scope="col">Pendekatan/Teknik</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($jadwals as $idx => $jadwal)
                    <tr>
                        <td class="num">{{ $idx + 1 }}</td>
                        <td>
                            {{ $jadwal->hari ?: ($jadwal->tanggal?->translatedFormat('l') ?? '-') }}<br>
                            <span class="muted">{{ $jadwal->tanggal?->translatedFormat('d/m/Y') ?? '-' }}</span>
                        </td>
                        <td class="num">
                            {{ $jadwal->jam_mulai ? substr((string) $jadwal->jam_mulai, 0, 5) : '-' }}<br>
                            <span class="muted">{{ $jadwal->jam_selesai ? substr((string) $jadwal->jam_selesai, 0, 5) : '-' }}</span>
                        </td>
                        <td>
                            <strong>{{ $jadwal->teacher?->user?->name ?? '-' }}</strong><br>
                            <span class="muted">NIP. {{ $jadwal->teacher?->nip ?: '-' }}</span>
                        </td>
                        <td>
                            {{ $jadwal->schoolClass?->name ?? '-' }}<br>
                            <span class="muted">{{ $jadwal->subject?->name ?? '-' }}</span>
                        </td>
                        <td>{{ $jadwal->supervisor_display_name }}</td>
                        <td>
                            {{ $pendekatanOptions[$jadwal->pendekatan] ?? ucfirst(str_replace('_', ' ', (string) ($jadwal->pendekatan ?? 'kolaboratif'))) }}<br>
                            <span class="muted">{{ $teknikOptions[$jadwal->teknik_supervisi] ?? ucfirst(str_replace('_', ' ', (string) ($jadwal->teknik_supervisi ?? 'kunjungan_kelas'))) }}</span>
                        </td>
                        <td class="num">{{ $jadwal->statusEnum()->label() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="num">Belum ada data pelaksanaan supervisi pada periode terpilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="page-break"></div>

        <h2 style="font-size: 11pt; font-weight: bold; text-align: center; text-transform: uppercase; margin: 0 0 8px; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 0;">
            Bagian B — Laporan Pelaksanaan Supervisi Pembelajaran
        </h2>

        <h3 class="doc-subsection-title">A. Rekapitulasi Pelaksanaan</h3>
        <p>
            Total jadwal: <strong>{{ $stats['total_jadwal'] }}</strong> ·
            Selesai: <strong>{{ $stats['selesai'] }}</strong> ·
            Belum selesai: <strong>{{ $stats['belum_selesai'] }}</strong> ·
            Coaching TIRTA: <strong>{{ $stats['coaching_count'] }}</strong> ·
            Rata-rata nilai: <strong>{{ number_format((float) $stats['rata_nilai'], 2) }}</strong>
        </p>
        @if(count($stats['status_counts'] ?? []) > 0)
            <p>
                Status jadwal:
                @foreach($stats['status_counts'] as $statusLabel => $statusCount)
                    {{ $statusLabel }}: <strong>{{ $statusCount }}</strong>@if(! $loop->last) · @endif
                @endforeach
            </p>
        @endif

        @if($analysis)
            <table class="doc-table">
                <caption>Tabel 6. Rekapitulasi pelaksanaan dan capaian supervisi</caption>
                <colgroup>
                    <col style="width: 40%">
                    <col style="width: 60%">
                </colgroup>
                <thead>
                    <tr>
                        <th scope="col">Indikator</th>
                        <th scope="col">Capaian</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Guru sasaran (terjadwal)</td>
                        <td>{{ $analysis['kpi']['total_teachers'] }} orang</td>
                    </tr>
                    <tr>
                        <td>Guru sudah dinilai</td>
                        <td>{{ $analysis['kpi']['supervised_teachers'] }} orang ({{ number_format((float) $analysis['kpi']['completion_rate'], 1) }}%)</td>
                    </tr>
                    <tr>
                        <td>Rata-rata nilai</td>
                        <td>{{ number_format((float) $analysis['kpi']['avg_score'], 2) }} ({{ $analysis['kpi']['avg_predikat'] }})</td>
                    </tr>
                    <tr>
                        <td>Baik Sekali / Baik</td>
                        <td>{{ $analysis['kpi']['good_or_better_count'] }} guru ({{ number_format((float) $analysis['kpi']['good_or_better_rate'], 1) }}% dari yang dinilai)</td>
                    </tr>
                    <tr>
                        <td>Coaching TIRTA / TTD lengkap</td>
                        <td>{{ $analysis['kpi']['coaching_done_count'] }} / {{ $analysis['kpi']['signature_complete_count'] }} guru</td>
                    </tr>
                    <tr>
                        <td>Rentang pelaksanaan</td>
                        <td>{{ $analysis['kpi']['date_range_label'] }}</td>
                    </tr>
                    <tr>
                        <td>Teknik dominan</td>
                        <td>{{ $analysis['kpi']['dominant_teknik'] }}</td>
                    </tr>
                </tbody>
            </table>
        @else
            <p class="doc-note">Analisis belum tersedia. Pilih tahun pelajaran tertentu untuk menampilkan rekapitulasi dan analisis hasil supervisi.</p>
        @endif

        <h3 class="doc-subsection-title">B. Hasil Supervisi per Guru</h3>
        @if($analysis && count($analysis['teacher_matrix']) > 0)
            <table class="doc-table compact">
                <caption>Tabel 7. Rekapitulasi nilai supervisi per guru</caption>
                <colgroup>
                    <col style="width: 4%">
                    <col style="width: 18%">
                    <col style="width: 14%">
                    <col style="width: 14%">
                    <col style="width: 8%">
                    <col style="width: 8%">
                    <col style="width: 8%">
                    <col style="width: 8%">
                    <col style="width: 9%">
                    <col style="width: 9%">
                </colgroup>
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Guru/NIP</th>
                        <th scope="col">Kelas/Mapel</th>
                        <th scope="col">Supervisor</th>
                        <th scope="col">Perencanaan</th>
                        <th scope="col">Pelaksanaan</th>
                        <th scope="col">Penilaian</th>
                        <th scope="col">Nilai Akhir</th>
                        <th scope="col">Predikat</th>
                        <th scope="col">Tindak Lanjut</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($analysis['teacher_matrix'] as $idx => $row)
                        <tr>
                            <td class="num">{{ $idx + 1 }}</td>
                            <td>
                                <strong>{{ $row['name'] }}</strong><br>
                                <span class="muted">NIP. {{ $row['nip'] }}</span>
                            </td>
                            <td>{{ $row['class_subject'] }}</td>
                            <td>{{ $row['supervisor_name'] }}</td>
                            <td class="num">{{ $row['perencanaan'] !== null ? number_format((float) $row['perencanaan'], 1) : '-' }}</td>
                            <td class="num">{{ $row['pelaksanaan'] !== null ? number_format((float) $row['pelaksanaan'], 1) : '-' }}</td>
                            <td class="num">{{ $row['penilaian'] !== null ? number_format((float) $row['penilaian'], 1) : '-' }}</td>
                            <td class="num"><strong>{{ $row['nilai_akhir'] !== null ? number_format((float) $row['nilai_akhir'], 2) : '-' }}</strong></td>
                            <td class="num">{{ $row['predikat'] }}</td>
                            <td class="num">{{ $row['coaching_done'] ? 'Sudah' : 'Belum' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="doc-note">Belum ada guru yang dijadwalkan atau dinilai pada periode ini.</p>
        @endif

        <h3 class="doc-subsection-title">C. Analisis Hasil Supervisi</h3>
        @if($analysis)
            <p><strong>C.1 Distribusi Predikat</strong></p>
            <table class="doc-table">
                <caption>Tabel 8. Distribusi predikat hasil supervisi</caption>
                <colgroup>
                    <col style="width: 28%">
                    <col style="width: 28%">
                    <col style="width: 20%">
                    <col style="width: 24%">
                </colgroup>
                <thead>
                    <tr>
                        <th scope="col">Predikat</th>
                        <th scope="col">Rentang Nilai</th>
                        <th scope="col">Jumlah</th>
                        <th scope="col">Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($analysis['distribution'] as $label => $item)
                        <tr>
                            <td>{{ $label }}</td>
                            <td class="num">{{ $predikatRanges[$label] ?? '-' }}</td>
                            <td class="num">{{ $item['count'] }}</td>
                            <td class="num">{{ number_format((float) $item['percent'], 1) }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p><strong>C.2 Rata-Rata Capaian per Komponen</strong></p>
            <table class="doc-table">
                <caption>Tabel 9. Rata-rata capaian per komponen supervisi</caption>
                <colgroup>
                    <col style="width: 55%">
                    <col style="width: 25%">
                    <col style="width: 20%">
                </colgroup>
                <thead>
                    <tr>
                        <th scope="col">Komponen</th>
                        <th scope="col">Capaian</th>
                        <th scope="col">Jumlah Aspek</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($analysis['aspect_analysis']['component_averages'] as $item)
                        <tr>
                            <td>{{ $item['label'] }}</td>
                            <td class="num">{{ number_format((float) $item['percent'], 1) }}%</td>
                            <td class="num">{{ $item['aspects_count'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p><strong>C.3 Aspek Kuat dan Area Perbaikan</strong></p>
            <table class="doc-table">
                <caption>Tabel 10. Lima aspek terkuat hasil supervisi</caption>
                <colgroup>
                    <col style="width: 6%">
                    <col style="width: 34%">
                    <col style="width: 26%">
                    <col style="width: 18%">
                    <col style="width: 16%">
                </colgroup>
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Aspek</th>
                        <th scope="col">Instrumen</th>
                        <th scope="col">Komponen</th>
                        <th scope="col">Capaian</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($analysis['aspect_analysis']['top_strongest'] as $idx => $item)
                        <tr>
                            <td class="num">{{ $idx + 1 }}</td>
                            <td>{{ $item['nama_aspek'] }}</td>
                            <td>{{ $item['jenis_nama'] }}</td>
                            <td>{{ $item['komponen'] }}</td>
                            <td class="num">{{ number_format((float) $item['percent'], 1) }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="num">Belum ada data aspek.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <table class="doc-table">
                <caption>Tabel 11. Lima aspek prioritas perbaikan</caption>
                <colgroup>
                    <col style="width: 6%">
                    <col style="width: 34%">
                    <col style="width: 26%">
                    <col style="width: 18%">
                    <col style="width: 16%">
                </colgroup>
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Aspek</th>
                        <th scope="col">Instrumen</th>
                        <th scope="col">Komponen</th>
                        <th scope="col">Capaian</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($analysis['aspect_analysis']['top_weakest'] as $idx => $item)
                        <tr>
                            <td class="num">{{ $idx + 1 }}</td>
                            <td>{{ $item['nama_aspek'] }}</td>
                            <td>{{ $item['jenis_nama'] }}</td>
                            <td>{{ $item['komponen'] }}</td>
                            <td class="num">{{ number_format((float) $item['percent'], 1) }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="num">Belum ada data aspek.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @else
            <p class="doc-note">Analisis hasil belum tersedia untuk periode ini.</p>
        @endif

        <h3 class="doc-subsection-title">D. Tindak Lanjut dan Rekomendasi</h3>
        @if($analysis)
            <table class="doc-table">
                <caption>Tabel 12. Klaster tindak lanjut hasil supervisi</caption>
                <colgroup>
                    <col style="width: 18%">
                    <col style="width: 8%">
                    <col style="width: 40%">
                    <col style="width: 34%">
                </colgroup>
                <thead>
                    <tr>
                        <th scope="col">Kelompok</th>
                        <th scope="col">Jumlah</th>
                        <th scope="col">Nama Guru</th>
                        <th scope="col">Rekomendasi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($clusterLabels as $key => $label)
                        @php
                            $clusterItems = $analysis['clusters'][$key] ?? [];
                            $clusterNames = collect($clusterItems)
                                ->map(fn (array $item): string => $item['nilai'] !== null
                                    ? $item['name'].' ('.number_format((float) $item['nilai'], 1).')'
                                    : $item['name'])
                                ->implode(', ');
                        @endphp
                        <tr>
                            <td>{{ $label }}</td>
                            <td class="num">{{ count($clusterItems) }}</td>
                            <td>{{ $clusterNames ?: '-' }}</td>
                            <td>{{ $clusterRecommendations[$key] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="doc-note">Tindak lanjut belum dapat disusun karena analisis belum tersedia.</p>
        @endif

        <h3 class="doc-subsection-title">E. Kesimpulan</h3>
        @if($analysis)
            <p>{{ $analysis['default_conclusion'] }}</p>
            <p>Rekomendasi umum: melengkapi penilaian dan dokumentasi supervisi yang belum selesai, menguatkan aspek prioritas melalui KKG dan coaching TIRTA, serta menindaklanjuti hasil pembinaan pada siklus supervisi berikutnya.</p>
        @else
            <p class="doc-note">Kesimpulan akan tampil setelah tahun pelajaran dan data penilaian tersedia.</p>
        @endif

        <h3 class="doc-subsection-title">F. Lampiran</h3>
        <table class="doc-table">
            <caption>Tabel 13. Daftar lampiran dokumen</caption>
            <colgroup>
                <col style="width: 6%">
                <col style="width: 54%">
                <col style="width: 40%">
            </colgroup>
            <thead>
                <tr>
                    <th scope="col">No</th>
                    <th scope="col">Jenis Lampiran</th>
                    <th scope="col">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="num">1</td>
                    <td>SK Tim Supervisor</td>
                    <td>{{ $supervisors->count() }} supervisor aktif</td>
                </tr>
                <tr>
                    <td class="num">2</td>
                    <td>Instrumen Supervisi</td>
                    <td>{{ $instrumen->count() }} instrumen aktif</td>
                </tr>
                <tr>
                    <td class="num">3</td>
                    <td>Jadwal Supervisi</td>
                    <td>{{ $stats['total_jadwal'] }} kegiatan</td>
                </tr>
                <tr>
                    <td class="num">4</td>
                    <td>Lembar Hasil Supervisi</td>
                    <td>{{ $stats['selesai'] }} selesai, {{ $stats['belum_selesai'] }} belum selesai</td>
                </tr>
                <tr>
                    <td class="num">5</td>
                    <td>Dokumentasi Foto</td>
                    <td>{{ $stats['foto_count'] }} berkas</td>
                </tr>
                <tr>
                    <td class="num">6</td>
                    <td>Rencana Tindak Lanjut / Coaching TIRTA</td>
                    <td>{{ $stats['coaching_count'] }} sesi</td>
                </tr>
            </tbody>
        </table>

        @unless($isPolos)
            <div class="doc-signature" data-testid="signature-block">
                <div>
                    <p>&nbsp;</p>
                    <p>Koordinator Tim Supervisi,</p>
                    <div class="signature-space"></div>
                    <p class="name">{{ $namaKoordinator }}</p>
                    <p>NIP. {{ $nipKoordinator }}</p>
                </div>
                <div>
                    <p>{{ $kotaMadrasah }}, <span class="js-print-date">{{ now()->translatedFormat('d F Y') }}</span></p>
                    <p>Mengetahui, Kepala Madrasah</p>
                    <div class="signature-space"></div>
                    <p class="name">{{ $namaKepala }}</p>
                    <p>NIP. {{ $nipKepala }}</p>
                </div>
            </div>
        @endunless
    </div>
</x-print-preview-layout>
