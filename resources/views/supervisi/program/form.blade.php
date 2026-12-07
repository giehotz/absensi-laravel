@extends('layouts.supervisi')
@section('title', $isEdit ? 'Edit Program Pengawasan' : 'Buat Program Pengawasan')
@section('page_title', $isEdit ? 'Edit Program Pengawasan Pembelajaran' : 'Buat Program Pengawasan Pembelajaran')

@section('content')
<form method="POST" action="{{ $isEdit ? route('supervisi.program.update', $program) : route('supervisi.program.store') }}" class="space-y-4">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="bg-white border-2 border-black rounded-xl p-5 shadow-[4px_4px_0px_0px_#000] space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b-2 border-slate-200">
            <div>
                <h2 class="font-heading font-black text-sm">Identitas &amp; Pengesahan Program</h2>
                <p class="text-[11px] text-slate-600">Template otomatis terisi sesuai standar KMA 624/2021 &amp; SK Dirjen Pendis 6334/2021 — silakan sesuaikan bila perlu.</p>
            </div>
            <a href="{{ route('supervisi.program.index') }}" class="px-3 py-1.5 bg-white border-2 border-black rounded-lg text-xs font-black">← Kembali</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            <div>
                <label class="block font-black mb-1">Tahun Ajaran / Semester *</label>
                <select name="academic_year_id" required class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white font-bold">
                    @foreach($academicYears as $yr)
                        <option value="{{ $yr->id }}" {{ (int) old('academic_year_id', $program->academic_year_id) === (int) $yr->id ? 'selected' : '' }}>
                            {{ $yr->name }} ({{ ucfirst($yr->semester) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-black mb-1">Nomor Dokumen</label>
                <input type="text" name="nomor_dokumen" value="{{ old('nomor_dokumen', $program->nomor_dokumen) }}"
                    class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white font-mono">
            </div>
            <div>
                <label class="block font-black mb-1">Tanggal Penetapan</label>
                <input type="date" name="tanggal_penetapan" value="{{ old('tanggal_penetapan', $program->tanggal_penetapan?->format('Y-m-d')) }}"
                    class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">
            </div>
            <div class="md:col-span-3">
                <label class="block font-black mb-1">Judul Program Pengawasan *</label>
                <input type="text" name="judul" required value="{{ old('judul', $program->judul) }}"
                    class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white font-bold">
            </div>
            <div>
                <label class="block font-black mb-1">Nama Pengawas Pembina</label>
                <input type="text" name="pengawas_nama" value="{{ old('pengawas_nama', $program->pengawas_nama) }}" placeholder="Opsional"
                    class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">
            </div>
            <div>
                <label class="block font-black mb-1">NIP Pengawas Pembina</label>
                <input type="text" name="pengawas_nip" value="{{ old('pengawas_nip', $program->pengawas_nip) }}" placeholder="Opsional"
                    class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">
            </div>
            <div>
                <label class="block font-black mb-1">Ketua Komite Madrasah</label>
                <input type="text" name="komite_nama" value="{{ old('komite_nama', $program->komite_nama) }}" placeholder="Opsional"
                    class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">
            </div>
        </div>
    </div>

    <div class="bg-white border-2 border-black rounded-xl p-5 shadow-[4px_4px_0px_0px_#000] space-y-4 text-xs">
        <h2 class="font-heading font-black text-sm pb-2 border-b-2 border-slate-200">Isi Program (BAB I – BAB IV)</h2>

        @foreach([
            'dasar_hukum' => ['label' => 'Dasar Hukum *', 'rows' => 4],
            'latar_belakang' => ['label' => 'BAB I.A — Latar Belakang *', 'rows' => 3],
            'tujuan' => ['label' => 'BAB I.B — Tujuan *', 'rows' => 4],
            'ruang_lingkup' => ['label' => 'BAB I.C — Ruang Lingkup *', 'rows' => 3],
            'sasaran' => ['label' => 'BAB I.D — Sasaran Supervisi *', 'rows' => 2],
            'pendekatan_metode' => ['label' => 'BAB II.A — Pendekatan, Metode & Teknik Supervisi *', 'rows' => 3],
            'prinsip_supervisi' => ['label' => 'BAB II.B — Prinsip-Prinsip Supervisi *', 'rows' => 2],
            'indikator_keberhasilan' => ['label' => 'BAB II.C — Target & Indikator Keberhasilan *', 'rows' => 3],
            'penutup' => ['label' => 'BAB IV — Penutup', 'rows' => 2],
        ] as $field => $cfg)
            <div>
                <label class="block font-black mb-1">{{ $cfg['label'] }}</label>
                <textarea name="{{ $field }}" rows="{{ $cfg['rows'] }}" {{ str_contains($cfg['label'], '*') ? 'required' : '' }}
                    class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">{{ old($field, $program->{$field}) }}</textarea>
            </div>
        @endforeach

        <div class="space-y-2">
            <label class="block font-black">BAB III — Matriks Rencana Tahapan Pelaksanaan</label>
            @php $rencanaRows = old('jadwal_rencana', $program->jadwal_rencana ?? []); @endphp
            @for($idx = 0; $idx < max(5, count($rencanaRows)); $idx++)
                <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
                    <input type="text" name="jadwal_rencana[{{ $idx }}][tahap]" value="{{ $rencanaRows[$idx]['tahap'] ?? '' }}" placeholder="Tahap kegiatan"
                        class="px-2.5 py-1.5 border-2 border-black rounded-lg bg-white">
                    <input type="text" name="jadwal_rencana[{{ $idx }}][waktu]" value="{{ $rencanaRows[$idx]['waktu'] ?? '' }}" placeholder="Waktu pelaksanaan"
                        class="px-2.5 py-1.5 border-2 border-black rounded-lg bg-white">
                    <input type="text" name="jadwal_rencana[{{ $idx }}][penanggung_jawab]" value="{{ $rencanaRows[$idx]['penanggung_jawab'] ?? '' }}" placeholder="Penanggung jawab"
                        class="px-2.5 py-1.5 border-2 border-black rounded-lg bg-white">
                </div>
            @endfor
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <a href="{{ route('supervisi.program.index') }}" class="px-4 py-2 bg-white border-2 border-black rounded-lg font-black">Batal</a>
            <button type="submit" class="px-5 py-2 bg-[#5294FF] hover:bg-[#3b82f6] text-white border-2 border-black rounded-lg font-black shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Program Pengawasan' }}
            </button>
        </div>
    </div>
</form>
@endsection
