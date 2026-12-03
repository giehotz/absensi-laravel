<?php

namespace App\Http\Requests\Supervisi;

use Illuminate\Foundation\Http\FormRequest;

class StoreSupervisiProgramRequest extends FormRequest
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
            'nomor_dokumen' => ['nullable', 'string', 'max:100'],
            'judul' => ['required', 'string', 'max:255'],
            'dasar_hukum' => ['required', 'string'],
            'latar_belakang' => ['required', 'string'],
            'tujuan' => ['required', 'string'],
            'ruang_lingkup' => ['required', 'string'],
            'sasaran' => ['required', 'string'],
            'pendekatan_metode' => ['required', 'string'],
            'prinsip_supervisi' => ['required', 'string'],
            'indikator_keberhasilan' => ['required', 'string'],
            'jadwal_rencana' => ['nullable', 'array'],
            'jadwal_rencana.*.tahap' => ['nullable', 'string', 'max:255'],
            'jadwal_rencana.*.waktu' => ['nullable', 'string', 'max:120'],
            'jadwal_rencana.*.penanggung_jawab' => ['nullable', 'string', 'max:150'],
            'penutup' => ['nullable', 'string'],
            'pengawas_nama' => ['nullable', 'string', 'max:150'],
            'pengawas_nip' => ['nullable', 'string', 'max:50'],
            'komite_nama' => ['nullable', 'string', 'max:150'],
            'tanggal_penetapan' => ['nullable', 'date'],
        ];
    }
}
