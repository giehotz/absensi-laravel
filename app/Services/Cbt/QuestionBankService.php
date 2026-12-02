<?php

namespace App\Services\Cbt;

use App\Models\AcademicYear;
use App\Models\Cbt\CbtQuestion;
use App\Models\Cbt\CbtQuestionBank;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Ujian\UjianJenis;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuestionBankService
{
    /**
     * @var array<int, string>
     */
    public const LEVELS = ['SD', 'MI', 'SMP', 'MTs', 'SMA', 'MA', 'SMK'];

    /**
     * @var array<int, array{type: int, field: string, label: string}>
     */
    public const TYPE_FIELDS = [
        ['type' => CbtQuestion::TYPE_PG, 'field' => 'pg', 'label' => 'Pilihan Ganda'],
        ['type' => CbtQuestion::TYPE_PG_KOMPLEKS, 'field' => 'kompleks', 'label' => 'PG Kompleks'],
        ['type' => CbtQuestion::TYPE_MENJODOHKAN, 'field' => 'jodohkan', 'label' => 'Menjodohkan'],
        ['type' => CbtQuestion::TYPE_ISIAN, 'field' => 'isian', 'label' => 'Isian Singkat'],
        ['type' => CbtQuestion::TYPE_ESAI, 'field' => 'esai', 'label' => 'Esai / Uraian'],
    ];

    public function __construct(
        private readonly QuestionMediaService $media,
    ) {}

    public function defaultOptionCount(?string $level): int
    {
        $level = Str::upper((string) $level);

        return match ($level) {
            'SD', 'MI', 'SMP', 'MTS' => 4,
            'SMA', 'MA', 'SMK' => 5,
            default => 5,
        };
    }

    public function create(array $data, User $user): CbtQuestionBank
    {
        $academicYear = AcademicYear::activeSemester();

        if (! $academicYear) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'Belum ada tahun ajaran/semester aktif. Aktifkan terlebih dahulu di menu Akademik.',
            ]);
        }

        $teacher = $this->resolveTeacher($data, $user);
        $subject = Subject::findOrFail((int) $data['subject_id']);
        $ujianJenis = UjianJenis::findOrFail((int) $data['ujian_jenis_id']);
        $targetClassIds = collect($data['target_class_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values()->all();

        $optionCount = (int) ($data['option_count'] ?? $this->defaultOptionCount((string) $data['level']));
        $optionCount = max(2, min(5, $optionCount));

        return DB::transaction(function () use ($data, $academicYear, $teacher, $subject, $ujianJenis, $targetClassIds, $optionCount): CbtQuestionBank {
            $bank = CbtQuestionBank::create([
                'academic_year_id' => $academicYear->id,
                'ujian_jenis_id' => $ujianJenis->id,
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'bank_code' => $this->generateBankCode($subject, $ujianJenis, (string) $data['level'], $targetClassIds),
                'level' => (string) $data['level'],
                'target_class_ids' => $targetClassIds,
                'option_count' => $optionCount,
                'religion_filter' => $data['religion_filter'] ?? '-',
                'kkm' => $data['kkm'] ?? 75,
                'is_active' => (bool) ($data['is_active'] ?? true),
                ...$this->quotaPayload($data),
            ]);

            return $this->syncCounters($bank);
        });
    }

    public function update(CbtQuestionBank $bank, array $data, User $user): CbtQuestionBank
    {
        $teacher = $this->resolveTeacher($data, $user);

        return DB::transaction(function () use ($bank, $data, $teacher): CbtQuestionBank {
            $optionCount = (int) ($data['option_count'] ?? $bank->option_count);
            $optionCount = max(2, min(5, $optionCount));

            $bank->update([
                'ujian_jenis_id' => (int) $data['ujian_jenis_id'],
                'subject_id' => (int) $data['subject_id'],
                'teacher_id' => $teacher->id,
                'level' => (string) $data['level'],
                'target_class_ids' => collect($data['target_class_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values()->all(),
                'option_count' => $optionCount,
                'religion_filter' => $data['religion_filter'] ?? '-',
                'kkm' => $data['kkm'] ?? $bank->kkm,
                'is_active' => (bool) ($data['is_active'] ?? $bank->is_active),
                ...$this->quotaPayload($data),
            ]);

            return $this->syncCounters($bank);
        });
    }

    public function storeQuestion(CbtQuestionBank $bank, array $data): CbtQuestion
    {
        $type = (int) $data['question_type'];
        $number = (int) $bank->questions()->where('question_type', $type)->max('question_number') + 1;

        return DB::transaction(function () use ($bank, $data, $type, $number): CbtQuestion {
            [$options, $answerKey] = $this->normalizeQuestionPayload($bank, $type, $number, $data);

            $question = $bank->questions()->create([
                'question_type' => $type,
                'question_number' => $number,
                'question_html' => $this->media->processHtml($data['question_html'] ?? '', $bank->id, $type, $number),
                'options' => $options,
                'answer_key' => $answerKey,
                'attachments' => $this->storeAttachments($bank, $data['attachments'] ?? []),
                'difficulty' => (int) ($data['difficulty'] ?? 5),
                'timer_enabled' => (bool) ($data['timer_enabled'] ?? false),
                'timer_minutes' => (int) ($data['timer_minutes'] ?? 0),
                'is_displayed' => (bool) ($data['is_displayed'] ?? true),
            ]);

            $this->syncCounters($bank);

            return $question;
        });
    }

    public function updateQuestion(CbtQuestion $question, array $data): CbtQuestion
    {
        $bank = $question->questionBank;
        $type = $question->question_type;
        $number = $question->question_number;

        return DB::transaction(function () use ($question, $data, $bank, $type, $number): CbtQuestion {
            [$options, $answerKey] = $this->normalizeQuestionPayload($bank, $type, $number, $data);

            $existingAttachments = $question->attachments ?? [];
            $keptPaths = collect($data['existing_attachments'] ?? array_column($existingAttachments, 'path'))
                ->filter()
                ->all();

            foreach ($existingAttachments as $attachment) {
                if (! in_array($attachment['path'] ?? null, $keptPaths, true)) {
                    $this->media->deleteFile($attachment['path'] ?? null);
                }
            }

            $question->update([
                'question_html' => $this->media->processHtml($data['question_html'] ?? '', $bank->id, $type, $number),
                'options' => $options,
                'answer_key' => $answerKey,
                'attachments' => $this->mergeAttachments($existingAttachments, $keptPaths, $this->storeAttachments($bank, $data['attachments'] ?? [])),
                'difficulty' => (int) ($data['difficulty'] ?? $question->difficulty),
                'timer_enabled' => (bool) ($data['timer_enabled'] ?? $question->timer_enabled),
                'timer_minutes' => (int) ($data['timer_minutes'] ?? $question->timer_minutes),
                'is_displayed' => (bool) ($data['is_displayed'] ?? $question->is_displayed),
            ]);

            $this->syncCounters($bank);

            return $question->refresh();
        });
    }

    public function deleteQuestion(CbtQuestion $question): void
    {
        $bank = $question->questionBank;

        DB::transaction(function () use ($question, $bank): void {
            $this->media->deleteHtmlMedia($question->question_html, $bank->id);

            foreach ($this->questionHtmlFields($question) as $html) {
                $this->media->deleteHtmlMedia($html, $bank->id);
            }

            $this->media->deleteAttachments($question->attachments);

            $question->delete();
            $this->syncCounters($bank);
        });
    }

    public function deleteBank(CbtQuestionBank $bank): void
    {
        DB::transaction(function () use ($bank): void {
            $this->media->deleteBankMedia($bank->id);
            $bank->delete();
        });
    }

    public function syncCounters(CbtQuestionBank $bank): CbtQuestionBank
    {
        $counts = $bank->questions()
            ->selectRaw('question_type, COUNT(*) as total')
            ->groupBy('question_type')
            ->pluck('total', 'question_type');

        $payload = [];

        foreach (self::TYPE_FIELDS as $definition) {
            $payload[$definition['field'].'_total'] = (int) ($counts[$definition['type']] ?? 0);
        }

        $payload['is_questions_ready'] = $bank->is_questions_ready && $this->meetsRequirements($bank);

        $bank->update($payload);

        return $bank->refresh();
    }

    public function publish(CbtQuestionBank $bank): CbtQuestionBank
    {
        $bank->refresh();

        $errors = $this->requirementErrors($bank);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $bank->update(['is_questions_ready' => true]);

        return $bank->refresh();
    }

    /**
     * @return array<string, string>
     */
    public function requirementErrors(CbtQuestionBank $bank): array
    {
        $errors = [];
        $totalWeight = 0.0;
        $totalDisplay = 0;

        foreach (self::TYPE_FIELDS as $definition) {
            $field = $definition['field'];
            $quota = (int) $bank->{"{$field}_display"};
            $weight = (float) $bank->{"{$field}_weight"};
            $totalDisplay += $quota;
            $totalWeight += $weight;

            if ($quota === 0) {
                continue;
            }

            $available = $bank->questions()
                ->where('question_type', $definition['type'])
                ->where('is_displayed', true)
                ->count();

            if ($available < $quota) {
                $errors["{$field}_display"] = "Butir {$definition['label']} yang ditampilkan baru {$available}, sedangkan kuota tampil {$quota}.";
            }
        }

        if ($totalDisplay === 0) {
            $errors['pg_display'] = 'Isi minimal satu kuota tampil soal sebelum mempublikasikan bank soal.';
        }

        if (abs($totalWeight - 100) > 0.01) {
            $errors['weights'] = 'Total bobot seluruh tipe soal harus tepat 100%. Saat ini '.number_format($totalWeight, 2, ',', '.').'%.';
        }

        return $errors;
    }

    public function meetsRequirements(CbtQuestionBank $bank): bool
    {
        return $this->requirementErrors($bank) === [];
    }

    public function validateQuestionPayload(CbtQuestionBank $bank, int $type, int $number, array $data): void
    {
        $this->normalizeQuestionPayload($bank, $type, $number, $data);
    }

    /**
     * @return array<int, string>
     */
    public function questionHtmlFields(CbtQuestion $question): array
    {
        $html = [];
        $options = $question->options ?? [];

        if (is_array($options)) {
            foreach (['rows', 'cols'] as $listKey) {
                foreach ((array) Arr::get($options, $listKey, []) as $item) {
                    if (is_array($item) && isset($item['html'])) {
                        $html[] = (string) $item['html'];
                    }
                }
            }

            foreach (['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'] as $key) {
                if (isset($options[$key]) && is_string($options[$key])) {
                    $html[] = $options[$key];
                }
            }
        }

        $rubric = Arr::get($question->answer_key ?? [], 'rubric_html');

        if (is_string($rubric) && $rubric !== '') {
            $html[] = $rubric;
        }

        return $html;
    }

    private function resolveTeacher(array $data, ?User $user): Teacher
    {
        $teacherId = $data['teacher_id'] ?? null;

        if ($user && $user->isGuru() && ! $user->isPanitiaUjian()) {
            $teacherId = $user->teacher?->id;
        }

        $teacher = $teacherId ? Teacher::with('user')->find($teacherId) : null;

        if (! $teacher) {
            throw ValidationException::withMessages([
                'teacher_id' => 'Guru pengampu tidak ditemukan atau akun Anda belum terhubung dengan data guru.',
            ]);
        }

        return $teacher;
    }

    /**
     * @return array<string, int|float|bool|string>
     */
    private function quotaPayload(array $data): array
    {
        $payload = [];

        foreach (self::TYPE_FIELDS as $definition) {
            $field = $definition['field'];
            $payload["{$field}_display"] = (int) ($data["{$field}_display"] ?? 0);
            $payload["{$field}_weight"] = (float) ($data["{$field}_weight"] ?? 0);
        }

        return $payload;
    }

    /**
     * @param  array<int, int>  $targetClassIds
     */
    private function generateBankCode(Subject $subject, UjianJenis $ujianJenis, string $level, array $targetClassIds = []): string
    {
        $baseCode = sprintf(
            '%s-%s-%s',
            $this->resolveSubjectShortCode($subject),
            $this->resolveJenisShortCode($ujianJenis),
            $this->resolveLevelShortCode($level, $targetClassIds),
        );

        $candidate = $baseCode;
        $suffix = 2;

        while (CbtQuestionBank::withTrashed()->where('bank_code', $candidate)->exists()) {
            $candidate = "{$baseCode}-{$suffix}";
            $suffix++;
        }

        return $candidate;
    }

    private function resolveSubjectShortCode(Subject $subject): string
    {
        $rawCode = preg_replace('/[^A-Z0-9]/', '', Str::upper((string) $subject->code)) ?? '';

        if ($rawCode !== '') {
            return Str::substr($rawCode, 0, 6);
        }

        $words = preg_split('/\s+/', trim((string) $subject->name)) ?: [];
        $words = array_values(array_filter($words, fn (string $word): bool => preg_replace('/[^A-Za-z0-9]/', '', $word) !== ''));

        if (count($words) >= 2) {
            $initials = collect($words)
                ->map(fn (string $word): string => Str::upper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $word) ?? '', 0, 1)))
                ->implode('');

            return Str::substr($initials, 0, 6) ?: 'MP';
        }

        $single = preg_replace('/[^A-Z0-9]/', '', Str::upper((string) $subject->name)) ?? '';

        return Str::substr($single, 0, 3) ?: 'MP';
    }

    private function resolveJenisShortCode(UjianJenis $ujianJenis): string
    {
        $raw = preg_replace('/[^A-Z0-9]/', '', Str::upper((string) $ujianJenis->kode_jenis)) ?? '';

        if ($raw !== '') {
            $short = match (true) {
                (bool) preg_match('/^SAS(\d+)$/', $raw, $m) => 'S'.$m[1],
                (bool) preg_match('/^STS(\d+)$/', $raw, $m) => 'T'.$m[1],
                (bool) preg_match('/^PAS(\d+)$/', $raw, $m) => 'P'.$m[1],
                (bool) preg_match('/^PTS(\d+)$/', $raw, $m) => 'PT'.$m[1],
                default => Str::substr($raw, 0, 4),
            };

            return $short;
        }

        $words = preg_split('/\s+/', trim((string) $ujianJenis->nama_jenis)) ?: [];
        $initials = collect($words)
            ->map(fn (string $word): string => Str::upper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $word) ?? '', 0, 1)))
            ->filter()
            ->implode('');

        return Str::substr($initials, 0, 4) ?: 'UJ';
    }

    /**
     * @param  array<int, int>  $targetClassIds
     */
    private function resolveLevelShortCode(string $level, array $targetClassIds = []): string
    {
        if ($targetClassIds !== []) {
            $grades = SchoolClass::query()
                ->whereIn('id', $targetClassIds)
                ->ordered()
                ->pluck('name')
                ->map(function (string $name): ?string {
                    if (preg_match('/\b(\d{1,2})\b/', $name, $matches) || preg_match('/^(\d{1,2})/', trim($name), $matches)) {
                        return $matches[1];
                    }

                    return null;
                })
                ->filter()
                ->unique()
                ->values();

            if ($grades->isNotEmpty()) {
                return $grades->implode('');
            }
        }

        if (preg_match('/(\d+)/', $level, $matches)) {
            return $matches[1];
        }

        $clean = preg_replace('/[^A-Z0-9]/', '', Str::upper($level)) ?? '';

        return Str::substr($clean, 0, 4) ?: '0';
    }

    /**
     * @return array{0: array<string, mixed>|null, 1: array<string, mixed>}
     */
    private function normalizeQuestionPayload(CbtQuestionBank $bank, int $type, int $number, array $data): array
    {
        $options = $data['options'] ?? null;
        $answerKey = $data['answer_key'] ?? [];

        return match ($type) {
            CbtQuestion::TYPE_PG => $this->normalizeSingleChoice($bank, $number, $options, $answerKey),
            CbtQuestion::TYPE_PG_KOMPLEKS => $this->normalizeComplexChoice($bank, $number, $options, $answerKey),
            CbtQuestion::TYPE_MENJODOHKAN => $this->normalizeMatching($bank, $number, $options, $answerKey),
            CbtQuestion::TYPE_ISIAN => $this->normalizeShortAnswer($answerKey),
            CbtQuestion::TYPE_ESAI => $this->normalizeEssay($bank, $number, $answerKey),
            default => throw ValidationException::withMessages(['question_type' => 'Tipe soal tidak dikenal.']),
        };
    }

    /**
     * @return array{0: array<string, string>, 1: array{correct: string}}
     */
    private function normalizeSingleChoice(CbtQuestionBank $bank, int $number, mixed $options, array $answerKey): array
    {
        $options = is_array($options) ? array_change_key_case($options, CASE_LOWER) : [];
        $count = max(2, min(5, (int) $bank->option_count));
        $normalized = [];

        for ($index = 0; $index < $count; $index++) {
            $key = chr(97 + $index);
            $html = (string) ($options[$key] ?? $options[$index] ?? '');

            if (trim($html) === '') {
                throw ValidationException::withMessages([
                    "options.{$key}" => 'Opsi '.Str::upper($key).' wajib diisi.',
                ]);
            }

            $normalized[$key] = $this->media->processHtml($html, $bank->id, CbtQuestion::TYPE_PG, $number);
        }

        $correct = Str::lower(trim((string) ($answerKey['correct'] ?? '')));

        if (! array_key_exists($correct, $normalized)) {
            throw ValidationException::withMessages([
                'answer_key.correct' => 'Kunci jawaban harus salah satu opsi yang tersedia.',
            ]);
        }

        return [$normalized, ['correct' => Str::upper($correct)]];
    }

    /**
     * @return array{0: array<string, string>, 1: array{correct: array<int, string>}}
     */
    private function normalizeComplexChoice(CbtQuestionBank $bank, int $number, mixed $options, array $answerKey): array
    {
        $options = is_array($options) ? array_values($options) : [];

        if (count($options) < 2) {
            throw ValidationException::withMessages(['options' => 'Minimal dua opsi jawaban untuk soal PG kompleks.']);
        }

        if (count($options) > 26) {
            throw ValidationException::withMessages(['options' => 'Maksimal 26 opsi jawaban.']);
        }

        $normalized = [];

        foreach ($options as $index => $html) {
            $html = (string) $html;

            if (trim($html) === '') {
                throw ValidationException::withMessages(["options.{$index}" => 'Setiap opsi jawaban wajib diisi.']);
            }

            $normalized[chr(97 + $index)] = $this->media->processHtml($html, $bank->id, CbtQuestion::TYPE_PG_KOMPLEKS, $number);
        }

        $correct = collect((array) ($answerKey['correct'] ?? []))
            ->map(fn ($value) => Str::lower(trim((string) $value)))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        if ($correct === []) {
            throw ValidationException::withMessages(['answer_key.correct' => 'Pilih minimal satu kunci jawaban benar.']);
        }

        if (array_diff($correct, array_keys($normalized)) !== []) {
            throw ValidationException::withMessages(['answer_key.correct' => 'Kunci jawaban harus berasal dari opsi yang tersedia.']);
        }

        return [$normalized, ['correct' => $correct]];
    }

    /**
     * @return array{0: array{model: string, type: string, rows: array<int, array{key: string, html: string}>, cols: array<int, array{key: string, html: string}>}, 1: array{pairs: array<string, array<int, string>>}}
     */
    private function normalizeMatching(CbtQuestionBank $bank, int $number, mixed $options, array $answerKey): array
    {
        $options = is_array($options) ? $options : [];
        $model = (string) ($options['model'] ?? '1');
        $type = (string) ($options['type'] ?? '2');

        if (! in_array($model, ['1', '2'], true) || ! in_array($type, ['1', '2'], true)) {
            throw ValidationException::withMessages(['options.model' => 'Model atau tipe menjodohkan tidak valid.']);
        }

        $rows = $this->normalizePairItems($options['rows'] ?? [], 'r', $bank, $number);
        $cols = $this->normalizePairItems($options['cols'] ?? [], 'c', $bank, $number);

        if (count($rows) < 2 || count($cols) < 2) {
            throw ValidationException::withMessages(['options.rows' => 'Minimal dua baris dan dua kolom untuk soal menjodohkan.']);
        }

        $pairsInput = $answerKey['pairs'] ?? [];
        $pairsInput = is_array($pairsInput) ? $pairsInput : [];
        $rowKeys = array_column($rows, 'key');
        $colKeys = array_column($cols, 'key');
        $pairs = [];

        foreach ($rowKeys as $rowKey) {
            $selected = collect((array) ($pairsInput[$rowKey] ?? []))
                ->map(fn ($value) => (string) $value)
                ->filter(fn ($value) => in_array($value, $colKeys, true))
                ->unique()
                ->values()
                ->all();

            if ($selected === []) {
                throw ValidationException::withMessages([
                    "answer_key.pairs.{$rowKey}" => 'Setiap baris menjodohkan wajib memiliki pasangan jawaban.',
                ]);
            }

            if ($type === '2' && count($selected) !== 1) {
                throw ValidationException::withMessages([
                    "answer_key.pairs.{$rowKey}" => 'Mode satu jawaban per baris hanya boleh memiliki satu pasangan.',
                ]);
            }

            $pairs[$rowKey] = $selected;
        }

        return [
            ['model' => $model, 'type' => $type, 'rows' => $rows, 'cols' => $cols],
            ['pairs' => $pairs],
        ];
    }

    /**
     * @return array{0: null, 1: array{exact: string, case_sensitive: bool, alternatives: array<int, string>}}
     */
    private function normalizeShortAnswer(array $answerKey): array
    {
        $exact = trim((string) ($answerKey['exact'] ?? ''));

        if ($exact === '') {
            throw ValidationException::withMessages(['answer_key.exact' => 'Kunci jawaban isian singkat wajib diisi.']);
        }

        $alternatives = $answerKey['alternatives'] ?? [];

        if (is_string($alternatives)) {
            $alternatives = preg_split('/[\r\n,;]+/', $alternatives) ?: [];
        }

        $alternatives = collect(is_array($alternatives) ? $alternatives : [])
            ->map(fn ($value) => trim((string) $value))
            ->filter(fn ($value) => $value !== '' && $value !== $exact)
            ->unique()
            ->take(20)
            ->values()
            ->all();

        return [null, [
            'exact' => $exact,
            'case_sensitive' => (bool) ($answerKey['case_sensitive'] ?? false),
            'alternatives' => $alternatives,
        ]];
    }

    /**
     * @return array{0: null, 1: array{rubric_html: string}}
     */
    private function normalizeEssay(CbtQuestionBank $bank, int $number, array $answerKey): array
    {
        $rubric = (string) ($answerKey['rubric_html'] ?? '');

        return [null, [
            'rubric_html' => $this->media->processHtml($rubric, $bank->id, CbtQuestion::TYPE_ESAI, $number),
        ]];
    }

    /**
     * @return array<int, array{key: string, html: string}>
     */
    private function normalizePairItems(mixed $items, string $prefix, CbtQuestionBank $bank, int $number): array
    {
        $normalized = [];
        $usedKeys = [];

        foreach ((array) $items as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $key = preg_replace('/[^a-z0-9_]/i', '', Str::lower((string) ($item['key'] ?? ''))) ?: $prefix.($index + 1);

            if (in_array($key, $usedKeys, true)) {
                $key = $prefix.(count($usedKeys) + 1);
            }

            $html = $this->media->processHtml((string) ($item['html'] ?? ''), $bank->id, CbtQuestion::TYPE_MENJODOHKAN, $number);

            if (trim($html) === '') {
                $listName = $prefix === 'r' ? 'rows' : 'cols';

                throw ValidationException::withMessages([
                    "options.{$listName}.{$index}.html" => 'Isi pasangan menjodohkan wajib diisi.',
                ]);
            }

            $usedKeys[] = $key;
            $normalized[] = ['key' => $key, 'html' => $html];
        }

        return $normalized;
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @return array<int, array{name: string, path: string, mime: string|null, size: int}>
     */
    private function storeAttachments(CbtQuestionBank $bank, array $files): array
    {
        $attachments = [];

        foreach ($files as $file) {
            if ($file instanceof UploadedFile) {
                $attachments[] = $this->media->storeAttachment($file, $bank->id);
            }
        }

        return $attachments;
    }

    /**
     * @param  array<int, array{name?: string, path?: string, mime?: string|null, size?: int}>  $existing
     * @param  array<int, string>  $keptPaths
     * @param  array<int, array{name: string, path: string, mime: string|null, size: int}>  $new
     * @return array<int, array{name: string, path: string, mime: string|null, size: int}>
     */
    private function mergeAttachments(array $existing, array $keptPaths, array $new): array
    {
        $kept = array_values(array_filter(
            $existing,
            fn (array $attachment) => in_array($attachment['path'] ?? null, $keptPaths, true)
        ));

        return array_merge($kept, $new);
    }
}
