@extends('layouts.supervisi')
@section('title', $isEdit ? 'Edit Dokumen Pertemuan' : 'Buat Dokumen Pertemuan')
@section('page_title', $isEdit ? 'Edit Dokumen Pertemuan Supervisi' : 'Buat Dokumen Pertemuan Supervisi')

@section('content')
<form method="POST" action="{{ $isEdit ? route('supervisi.pertemuan.update', $pertemuan) : route('supervisi.pertemuan.store') }}" class="space-y-4">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="bg-white border-2 border-black rounded-xl p-5 shadow-[4px_4px_0px_0px_#000] space-y-4 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b-2 border-slate-200">
            <div>
                <h2 class="font-heading font-black text-sm">Data Umum Pertemuan</h2>
                <p class="text-[11px] text-slate-600">Data ini digunakan sekaligus untuk Undangan, Daftar Hadir, Notulen, dan Berita Acara.</p>
            </div>
            <a href="{{ route('supervisi.pertemuan.index') }}" class="px-3 py-1.5 bg-white border-2 border-black rounded-lg font-black">← Kembali</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block font-black mb-1">Tahun Ajaran *</label>
                <select name="academic_year_id" required class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white font-bold">
                    @foreach($academicYears as $yr)
                        <option value="{{ $yr->id }}" {{ (int) old('academic_year_id', $pertemuan->academic_year_id) === (int) $yr->id ? 'selected' : '' }}>
                            {{ $yr->name }} ({{ ucfirst($yr->semester) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-black mb-1">Jenis Pertemuan *</label>
                <select name="jenis_pertemuan" required class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white font-bold">
                    @foreach(\App\Models\Supervisi\SupervisiPertemuan::JENIS_OPTIONS as $key => $label)
                        <option value="{{ $key }}" {{ old('jenis_pertemuan', $pertemuan->jenis_pertemuan) === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-black mb-1">Tautkan Jadwal Guru (Opsional)</label>
                <select name="jadwal_id" class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">
                    <option value="">-- Pertemuan Kolektif / Umum --</option>
                    @foreach($jadwals as $j)
                        <option value="{{ $j->id }}" {{ (int) old('jadwal_id', $pertemuan->jadwal_id) === (int) $j->id ? 'selected' : '' }}>
                            {{ $j->teacher?->user?->name }} ({{ $j->tanggal?->format('d/m/Y') }} - {{ $j->subject?->name ?? '-' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-black mb-1">Nomor Surat Undangan</label>
                <input type="text" name="nomor_surat" value="{{ old('nomor_surat', $pertemuan->nomor_surat) }}" class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white font-mono">
            </div>
            <div class="md:col-span-2">
                <label class="block font-black mb-1">Perihal / Judul Pertemuan *</label>
                <input type="text" name="perihal" required value="{{ old('perihal', $pertemuan->perihal) }}" class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white font-bold">
            </div>
            <div>
                <label class="block font-black mb-1">Tanggal *</label>
                <input type="date" name="tanggal" required value="{{ old('tanggal', $pertemuan->tanggal?->format('Y-m-d')) }}" class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">
            </div>
            <div>
                <label class="block font-black mb-1">Waktu Mulai</label>
                <input type="text" name="waktu_mulai" value="{{ old('waktu_mulai', $pertemuan->waktu_mulai) }}" placeholder="09:00" class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">
            </div>
            <div>
                <label class="block font-black mb-1">Waktu Selesai</label>
                <input type="text" name="waktu_selesai" value="{{ old('waktu_selesai', $pertemuan->waktu_selesai) }}" placeholder="10:30" class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">
            </div>
            <div>
                <label class="block font-black mb-1">Tempat</label>
                <input type="text" name="tempat" value="{{ old('tempat', $pertemuan->tempat) }}" class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">
            </div>
            <div>
                <label class="block font-black mb-1">Pimpinan Rapat</label>
                <input type="text" name="pimpinan_rapat" value="{{ old('pimpinan_rapat', $pertemuan->pimpinan_rapat) }}" class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">
            </div>
            <div>
                <label class="block font-black mb-1">Notulis</label>
                <input type="text" name="notulis" value="{{ old('notulis', $pertemuan->notulis) }}" class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">
            </div>
            <div class="md:col-span-3">
                <label class="block font-black mb-1">Perwakilan Guru (Penandatangan Berita Acara)</label>
                <input type="text" name="perwakilan_guru" value="{{ old('perwakilan_guru', $pertemuan->perwakilan_guru) }}" class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">
            </div>
        </div>

        <div>
            <label class="block font-black mb-1">Agenda Pertemuan *</label>
            <textarea name="agenda" rows="2" required class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">{{ old('agenda', $pertemuan->agenda) }}</textarea>
        </div>
        <div>
            <label class="block font-black mb-1">Susunan Acara</label>
            <textarea name="susunan_acara" rows="3" class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">{{ old('susunan_acara', $pertemuan->susunan_acara) }}</textarea>
        </div>
        <div>
            <label class="block font-black mb-1">Notulen / Jalannya Pertemuan</label>
            <textarea name="notulen" rows="3" class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">{{ old('notulen', $pertemuan->notulen) }}</textarea>
        </div>
        <div>
            <label class="block font-black mb-1">Kesepakatan / Poin Berita Acara</label>
            <textarea name="kesepakatan" rows="3" class="w-full px-3 py-2 border-2 border-black rounded-lg bg-white">{{ old('kesepakatan', $pertemuan->kesepakatan) }}</textarea>
        </div>
    </div>

    <div class="bg-white border-2 border-black rounded-xl p-5 shadow-[4px_4px_0px_0px_#000] space-y-3 text-xs">
        <div class="flex items-center justify-between">
            <h2 class="font-heading font-black text-sm">Daftar Hadir Peserta</h2>
            <button type="button" id="btn-add-peserta-row" class="px-3 py-1 bg-[#FFD43B] border-2 border-black rounded-lg font-black cursor-pointer">+ Tambah Peserta</button>
        </div>
        <div id="daftar-hadir-rows" class="space-y-2">
            @php $pesertaList = old('daftar_hadir', $pertemuan->daftar_hadir ?? []); @endphp
            @foreach($pesertaList as $idx => $ps)
                <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center">
                    <input type="text" name="daftar_hadir[{{ $idx }}][nama]" value="{{ $ps['nama'] ?? '' }}" placeholder="Nama Lengkap" class="md:col-span-4 px-2.5 py-1.5 border-2 border-black rounded-lg bg-white">
                    <input type="text" name="daftar_hadir[{{ $idx }}][nip]" value="{{ $ps['nip'] ?? '' }}" placeholder="NIP" class="md:col-span-3 px-2.5 py-1.5 border-2 border-black rounded-lg bg-white">
                    <input type="text" name="daftar_hadir[{{ $idx }}][jabatan]" value="{{ $ps['jabatan'] ?? '' }}" placeholder="Jabatan / Mapel" class="md:col-span-3 px-2.5 py-1.5 border-2 border-black rounded-lg bg-white">
                    <label class="md:col-span-2 inline-flex items-center gap-1.5 font-bold">
                        <input type="checkbox" name="daftar_hadir[{{ $idx }}][hadir]" value="1" {{ !empty($ps['hadir']) ? 'checked' : '' }} class="w-4 h-4 accent-black">
                        <span>Hadir</span>
                    </label>
                </div>
            @endforeach
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t-2 border-slate-200">
            <a href="{{ route('supervisi.pertemuan.index') }}" class="px-4 py-2 bg-white border-2 border-black rounded-lg font-black">Batal</a>
            <button type="submit" class="px-5 py-2 bg-[#5294FF] hover:bg-[#3b82f6] text-white border-2 border-black rounded-lg font-black shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Dokumen Pertemuan' }}
            </button>
        </div>
    </div>
</form>

@push('scripts')
<script>
(() => {
    const container = document.getElementById('daftar-hadir-rows');
    const addBtn = document.getElementById('btn-add-peserta-row');
    let nextIdx = container ? container.children.length : 0;

    addBtn?.addEventListener('click', () => {
        if (!container) return;
        const row = document.createElement('div');
        row.className = 'grid grid-cols-1 md:grid-cols-12 gap-2 items-center';
        row.innerHTML = `
            <input type="text" name="daftar_hadir[${nextIdx}][nama]" placeholder="Nama Lengkap" class="md:col-span-4 px-2.5 py-1.5 border-2 border-black rounded-lg bg-white">
            <input type="text" name="daftar_hadir[${nextIdx}][nip]" placeholder="NIP" class="md:col-span-3 px-2.5 py-1.5 border-2 border-black rounded-lg bg-white">
            <input type="text" name="daftar_hadir[${nextIdx}][jabatan]" placeholder="Jabatan / Mapel" class="md:col-span-3 px-2.5 py-1.5 border-2 border-black rounded-lg bg-white">
            <label class="md:col-span-2 inline-flex items-center gap-1.5 font-bold">
                <input type="checkbox" name="daftar_hadir[${nextIdx}][hadir]" value="1" checked class="w-4 h-4 accent-black">
                <span>Hadir</span>
            </label>
        `;
        container.appendChild(row);
        nextIdx++;
    });
})();
</script>
@endpush
@endsection
