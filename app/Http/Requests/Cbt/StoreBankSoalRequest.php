<?php

namespace App\Http\Requests\Cbt;

use App\Models\AcademicYear;
use App\Models\Cbt\CbtQuestionBank;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Services\Cbt\QuestionBankService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBankSoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', CbtQuestionBank::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();

        if ($user?->isGuru() && ! $user->isPanitiaUjian()) {
            $this->merge(['teacher_id' => $user->teacher?->id]);
        }

        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'ujian_jenis_id' => [
                'required',
                'integer',
                Rule::exists('ujian_jenis', 'id')->where('status_aktif', true),
            ],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'level' => ['required', 'string', Rule::in(QuestionBankService::LEVELS)],
            'target_class_ids' => ['required', 'array', 'min:1'],
            'target_class_ids.*' => ['integer', 'distinct', 'exists:school_classes,id'],
            'option_count' => ['required', 'integer', 'between:2,5'],
            'religion_filter' => ['nullable', 'string', 'max:50'],
            'kkm' => ['required', 'numeric', 'between:0,100'],
            'is_active' => ['boolean'],
        ];

        foreach (QuestionBankService::TYPE_FIELDS as $definition) {
            $field = $definition['field'];
            $rules["{$field}_display"] = ['required', 'integer', 'between:0,500'];
            $rules["{$field}_weight"] = ['required', 'numeric', 'between:0,100'];
        }

        return $rules;
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['level', 'target_class_ids', 'target_class_ids.*', 'subject_id', 'teacher_id'])) {
                    return;
                }

                $level = Str::upper((string) $this->input('level'));
                $activeYear = AcademicYear::activeSemester();
                $classIds = collect((array) $this->input('target_class_ids'))->map(fn ($id) => (int) $id)->unique();
                $classes = SchoolClass::whereIn('id', $classIds)->get();

                if ($classes->count() !== $classIds->count()) {
                    $validator->errors()->add('target_class_ids', 'Sebagian kelas tujuan tidak ditemukan.');

                    return;
                }

                foreach ($classes as $class) {
                    if (! $this->isClassOnLevel($class, $level)) {
                        $validator->errors()->add('target_class_ids', "Kelas {$class->name} tidak berada pada jenjang {$level}.");

                        return;
                    }

                    if ($activeYear && (int) $class->academic_year_id !== (int) $activeYear->id) {
                        $validator->errors()->add('target_class_ids', 'Kelas tujuan harus berasal dari tahun ajaran aktif.');

                        return;
                    }
                }

                $teacher = Teacher::with('assignments')->find((int) $this->input('teacher_id'));

                if (! $teacher) {
                    return;
                }

                if ($teacher->isTu() || $teacher->isKepala()) {
                    $validator->errors()->add('teacher_id', 'Bank soal hanya dapat dimiliki oleh guru pengampu.');

                    return;
                }

                if ($teacher->hasTeachingRestrictions() && ! $teacher->assignments->contains('subject_id', (int) $this->input('subject_id'))) {
                    $validator->errors()->add('subject_id', 'Mata pelajaran tersebut tidak termasuk penugasan guru yang dipilih.');
                }
            },
        ];
    }

    private function isClassOnLevel(SchoolClass $class, string $level): bool
    {
        $classLevel = Str::upper(trim((string) $class->level));

        if ($classLevel === '' || $classLevel === $level) {
            return true;
        }

        if (ctype_digit($classLevel)) {
            $allowedGrades = match ($level) {
                'SD', 'MI' => ['1', '2', '3', '4', '5', '6'],
                'SMP', 'MTS' => ['7', '8', '9'],
                'SMA', 'MA', 'SMK' => ['10', '11', '12'],
                default => [],
            };

            return in_array($classLevel, $allowedGrades, true);
        }

        return false;
    }
}
