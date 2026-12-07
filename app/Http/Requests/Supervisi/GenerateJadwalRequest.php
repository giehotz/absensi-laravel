<?php

namespace App\Http\Requests\Supervisi;

use Illuminate\Foundation\Http\FormRequest;

class GenerateJadwalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'supervisor_teacher_ids' => ['required', 'array', 'min:1'],
            'supervisor_teacher_ids.*' => ['integer', 'exists:teachers,id'],
            'teacher_ids' => ['required', 'array', 'min:1'],
            'teacher_ids.*' => ['integer', 'exists:teachers,id'],
            'hari_aktif' => ['required', 'array', 'min:1'],
            'hari_aktif.*' => ['integer', 'between:1,6'],
            'max_per_day' => ['nullable', 'integer', 'between:1,6'],
            'indikator_pmm_id' => ['nullable', 'exists:supervisi_jenis_penilaian,id'],
            'pendekatan' => ['nullable', 'in:direktif,non_direktif,kolaboratif'],
            'teknik_supervisi' => ['nullable', 'in:kunjungan_kelas,observasi_kelas,pertemuan_individual,kkg'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'academic_year_id.required' => 'Tahun ajaran wajib dipilih.',
            'academic_year_id.exists' => 'Tahun ajaran tidak valid.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_mulai.date' => 'Format tanggal mulai tidak valid.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.date' => 'Format tanggal selesai tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'supervisor_teacher_ids.required' => 'Minimal pilih 1 Supervisor Penilai (pastikan sudah ada supervisor aktif di menu Kelola Supervisor).',
            'supervisor_teacher_ids.array' => 'Format supervisor tidak valid.',
            'supervisor_teacher_ids.min' => 'Minimal pilih 1 Supervisor Penilai.',
            'teacher_ids.required' => 'Minimal pilih 1 Guru yang akan dijadwalkan.',
            'teacher_ids.array' => 'Format guru tidak valid.',
            'teacher_ids.min' => 'Minimal pilih 1 Guru yang akan dijadwalkan.',
            'hari_aktif.required' => 'Minimal pilih 1 Hari Kerja Aktif.',
            'hari_aktif.array' => 'Format hari kerja aktif tidak valid.',
            'hari_aktif.min' => 'Minimal pilih 1 Hari Kerja Aktif.',
            'max_per_day.integer' => 'Maksimal supervisi per hari harus berupa angka.',
            'max_per_day.between' => 'Maksimal supervisi per hari harus antara 1 sampai 6.',
            'indikator_pmm_id.exists' => 'Mode instrumen PMM yang dipilih tidak valid.',
            'pendekatan.in' => 'Pilihan pendekatan tidak valid.',
            'teknik_supervisi.in' => 'Pilihan teknik supervisi tidak valid.',
        ];
    }
}
