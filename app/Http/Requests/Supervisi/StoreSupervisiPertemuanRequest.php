<?php

namespace App\Http\Requests\Supervisi;

use App\Models\Supervisi\SupervisiPertemuan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupervisiPertemuanRequest extends FormRequest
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
            'jadwal_id' => ['nullable', 'exists:supervisi_jadwal,id'],
            'jenis_pertemuan' => ['required', Rule::in(array_keys(SupervisiPertemuan::JENIS_OPTIONS))],
            'nomor_surat' => ['nullable', 'string', 'max:100'],
            'perihal' => ['required', 'string', 'max:255'],
            'tanggal' => ['required', 'date'],
            'waktu_mulai' => ['nullable', 'string', 'max:10'],
            'waktu_selesai' => ['nullable', 'string', 'max:10'],
            'tempat' => ['nullable', 'string', 'max:255'],
            'pimpinan_rapat' => ['nullable', 'string', 'max:150'],
            'notulis' => ['nullable', 'string', 'max:150'],
            'perwakilan_guru' => ['nullable', 'string', 'max:150'],
            'agenda' => ['required', 'string'],
            'susunan_acara' => ['nullable', 'string'],
            'notulen' => ['nullable', 'string'],
            'kesepakatan' => ['nullable', 'string'],
            'daftar_hadir' => ['nullable', 'array'],
            'daftar_hadir.*.nama' => ['nullable', 'string', 'max:150'],
            'daftar_hadir.*.nip' => ['nullable', 'string', 'max:50'],
            'daftar_hadir.*.jabatan' => ['nullable', 'string', 'max:150'],
            'daftar_hadir.*.hadir' => ['nullable', 'boolean'],
        ];
    }
}
