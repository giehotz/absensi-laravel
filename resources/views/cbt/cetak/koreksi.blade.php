@php
    $customStyle = "
        .doc-body { font-family: 'Times New Roman', Times, serif; color: #000; font-size: 11pt; line-height: 1.35; }
        .doc-title { text-align: center; font-weight: bold; font-size: 13pt; text-transform: uppercase; margin: 10px 0 12px; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 10.5pt; }
        .meta-table td { padding: 2px 6px; vertical-align: top; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 9.5pt; }
        .data-table th, .data-table td { border: 1px solid #000; padding: 5px 6px; vertical-align: top; }
        .data-table th { background-color: #f3f4f6; text-align: center; font-weight: bold; }
        .data-table thead { display: table-header-group; }
        .data-table tr { page-break-inside: avoid; }
        .ttd-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 24px; font-size: 10.5pt; page-break-inside: avoid; }
    ";
@endphp

<x-print-preview-layout
    title="Lembar Koreksi CBT - {{ $student->user?->name }}"
    :backUrl="route('cbt.manage.koreksi.show', ['schedule' => $schedule->id, 'student' => $student->id])"
    paperSize="A4"
    orientation="portrait"
    :customStyle="$customStyle"
>
    <div class="doc-body">
        <x-kop-surat :useBase64="true" />

        <div class="doc-title">LEMBAR KOREKSI &amp; JAWABAN PESERTA CBT</div>

        <table class="meta-table">
            <tr>
                <td style="width: 18%;">Nama Siswa</td>
                <td style="width: 34%;">: <strong>{{ $student->user?->name ?? '-' }}</strong></td>
                <td style="width: 18%;">Mata Pelajaran</td>
                <td style="width: 30%;">: {{ $schedule->questionBank?->subject?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td>NISN / Kelas</td>
                <td>: {{ $student->nisn ?? '-' }} / {{ $student->schoolClass?->name ?? '-' }}</td>
                <td>Total Nilai</td>
                <td>: <strong>{{ $score ? number_format((float) $score->total_score, 2) : '-' }}</strong></td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 35px;">No</th>
                    <th style="width: 75px;">Tipe</th>
                    <th>Jawaban Siswa</th>
                    <th>Kunci Jawaban</th>
                    <th style="width: 65px;">Skor Manual</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $typeNames = [1 => 'PG', 2 => 'Kompleks', 3 => 'Jodoh', 4 => 'Isian', 5 => 'Esai'];
                @endphp
                @forelse($studentQuestions as $sq)
                    @php
                        $rawStudentAns = $sq->student_answer['text'] ?? $sq->student_answer['value'] ?? $sq->student_answer;
                        $studentAns = is_scalar($rawStudentAns) ? (string) $rawStudentAns : json_encode($rawStudentAns ?? '-', JSON_UNESCAPED_UNICODE);
                        $rawAnswerKey = $sq->answer_alias ?: ($sq->answer_key['text'] ?? $sq->answer_key['exact'] ?? $sq->answer_key['correct'] ?? $sq->answer_key);
                        $answerKey = is_scalar($rawAnswerKey) ? (string) $rawAnswerKey : json_encode($rawAnswerKey ?? '-', JSON_UNESCAPED_UNICODE);
                    @endphp
                    <tr>
                        <td style="text-align: center;">{{ $sq->original_number }}</td>
                        <td style="text-align: center;">{{ $typeNames[(int) $sq->question_type] ?? '-' }}</td>
                        <td>{{ $studentAns }}</td>
                        <td>{{ $answerKey }}</td>
                        <td style="text-align: right;">{{ $sq->corrected_score !== null ? number_format((float) $sq->corrected_score, 2) : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 14px;">Belum ada jawaban siswa.</td>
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
                <p>{{ $ttd['tempat'] }}, {{ $ttd['tanggal'] }}<br>Guru Pengoreksi</p>
                <div style="height: 60px;"></div>
                <p style="font-weight: bold; text-decoration: underline;">{{ $ttd['nama_guru'] }}</p>
                <p>NIP. {{ $ttd['nip_guru'] }}</p>
            </div>
        </div>
    </div>
</x-print-preview-layout>
