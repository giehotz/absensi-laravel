@extends('layouts.cbt')

@section('title', 'Import Soal')
@section('heading', 'Import Soal CBT')

@php
    $hasErrors = ($preview['errors'] ?? []) !== []
        || collect($preview['rows'] ?? [])->contains(fn (array $row) => ($row['errors'] ?? []) !== []);
    $rows = $preview['rows'] ?? [];
@endphp

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div>
        <a href="{{ route('cbt.manage.bank-soal.show', $bank) }}" class="text-xs font-bold text-blue-700 hover:underline">&larr; Kembali ke detail bank soal</a>
        <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight mt-1">Import Soal</h1>
        <p class="text-sm font-medium text-slate-600 mt-1">{{ $bank->bank_code }} · {{ $bank->subject?->name }} · {{ $bank->level }} — soal akan ditambahkan ke bank ini.</p>
    </div>

    <section class="bg-[#FFF9DB] border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="text-xs font-semibold text-amber-950 space-y-1">
            <div>Gunakan template resmi agar urutan kolom sesuai:</div>
            <div>&bull; <strong>Excel:</strong> No, Jenis (1-5), Soal, Opsi A-E, Kunci, Kesulitan, Tampilkan.</div>
            <div>&bull; <strong>Word (.docx):</strong> Tabel standar GarudaCBT (5 Tipe Soal atau Klasik PG &amp; Esai).</div>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('cbt.manage.bank-soal.template', $bank) }}" class="neo-btn bg-white px-3.5 py-2 text-xs">Unduh Template Excel</a>
            <a href="{{ route('cbt.manage.bank-soal.template-word', [$bank, 'variant' => 'lengkap']) }}" class="neo-btn bg-[#FFD43B] text-black px-3.5 py-2 text-xs">Unduh Template Word (5 Tipe Soal)</a>
            <a href="{{ route('cbt.manage.bank-soal.template-word', [$bank, 'variant' => 'klasik']) }}" class="neo-btn bg-white px-3.5 py-2 text-xs">Unduh Template Word (PG &amp; Esai)</a>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-5 space-y-3">
            <h2 class="font-heading font-black text-sm uppercase tracking-wide">1. Import dari Excel</h2>
            <p class="text-xs font-semibold text-slate-600">Unggah berkas <strong>.xlsx</strong> berisi tabel soal. Gambar di dalam sheet akan ikut diekstrak sebagai lampiran soal.</p>
            <form action="{{ route('cbt.manage.bank-soal.import.preview', $bank) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <input type="file" name="file" accept=".xlsx" required class="neo-input w-full text-xs bg-white">
                <button type="submit" class="neo-btn w-full bg-[#20C997] text-white px-4 py-2.5 text-sm">Pratinjau Excel</button>
            </form>
        </section>

        <section class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-5 space-y-3">
            <h2 class="font-heading font-black text-sm uppercase tracking-wide">2. Import dari Word</h2>
            <p class="text-xs font-semibold text-slate-600">Pilih berkas <strong>.docx</strong> yang berisi tabel soal. Dokumen dikonversi di browser, lalu dipratinjau sebelum disimpan.</p>
            <form id="wordImportForm" action="{{ route('cbt.manage.bank-soal.import.preview', $bank) }}" method="POST" class="space-y-3">
                @csrf
                <input type="hidden" name="document_html" id="documentHtml">
                <input type="file" id="wordFile" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required class="neo-input w-full text-xs bg-white">
                <button type="submit" class="neo-btn w-full bg-[#5294FF] text-white px-4 py-2.5 text-sm">Pratinjau Word</button>
            </form>
        </section>
    </div>

    @if($preview)
        <section class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-hidden">
            <div class="p-4 flex flex-wrap items-center justify-between gap-3 border-b-2 border-black bg-slate-50">
                <div>
                    <h2 class="font-heading font-black text-sm uppercase tracking-wide">Pratinjau Import ({{ strtoupper($preview['source'] ?? '-') }})</h2>
                    <p class="text-[11px] font-semibold text-slate-500 mt-0.5">{{ count($rows) }} baris terbaca · dibuat {{ $preview['created_at'] ?? '-' }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form action="{{ route('cbt.manage.bank-soal.import.cancel', $bank) }}" method="POST"
                          data-confirm="Batalkan sesi pratinjau ini? Berkas sementara akan dihapus." data-confirm-tone="danger">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="neo-btn bg-white px-3 py-2 text-xs">Batalkan</button>
                    </form>
                    <form action="{{ route('cbt.manage.bank-soal.import.publish', $bank) }}" method="POST"
                          data-confirm="Simpan seluruh baris pratinjau ke bank soal?" data-confirm-title="Simpan ke Bank Soal" data-confirm-ok="Ya, Simpan Semua" data-confirm-tone="primary">
                        @csrf
                        <button type="submit" class="neo-btn bg-[#20C997] text-white px-4 py-2 text-xs" @disabled($hasErrors || $rows === [])>
                            Publikasikan {{ count($rows) }} Soal
                        </button>
                    </form>
                </div>
            </div>

            @if(($preview['errors'] ?? []) !== [] || $hasErrors)
                <div class="p-4 bg-[#FFE3E3] border-b-2 border-black">
                    <div class="text-xs font-black text-red-900 uppercase tracking-wide mb-1">Perlu diperbaiki</div>
                    <ul class="list-disc pl-5 text-xs font-semibold text-red-900 space-y-1">
                        @foreach($preview['errors'] ?? [] as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                        @foreach($rows as $row)
                            @foreach($row['errors'] ?? [] as $error)
                                <li>Baris {{ $row['row'] }}: {{ $error }}</li>
                            @endforeach
                        @endforeach
                    </ul>
                    <p class="text-[11px] font-semibold text-red-800 mt-2">Perbaiki berkas lalu unggah ulang. Tombol publikasi dinonaktifkan selama masih ada kesalahan.</p>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-[#0F172A] text-white">
                        <tr class="text-left text-[11px] uppercase tracking-wider">
                            <th class="px-3 py-2 font-black">Baris</th>
                            <th class="px-3 py-2 font-black">Jenis</th>
                            <th class="px-3 py-2 font-black">Soal</th>
                            <th class="px-3 py-2 font-black">Opsi / Kunci</th>
                            <th class="px-3 py-2 font-black text-center">Kesulitan</th>
                            <th class="px-3 py-2 font-black text-center">Tampil</th>
                            <th class="px-3 py-2 font-black">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y-2 divide-slate-200">
                        @forelse($rows as $row)
                            <tr class="align-top {{ ($row['errors'] ?? []) !== [] ? 'bg-[#FFF5F5]' : '' }}">
                                <td class="px-3 py-2 font-black text-slate-700">{{ $row['row'] }}</td>
                                <td class="px-3 py-2">
                                    <span class="neo-badge bg-slate-100 text-slate-800">{{ $row['type_label'] ?? '-' }}</span>
                                </td>
                                <td class="px-3 py-2 max-w-md">
                                    <div class="cbt-prose text-xs cbt-clamp">{!! $row['question_html'] ?? '' !!}</div>
                                </td>
                                <td class="px-3 py-2 text-xs font-semibold text-slate-600">
                                    @if(in_array($row['type'] ?? 0, [1, 2], true))
                                        {{ count($row['options'] ?? []) }} opsi ·
                                        kunci {{ is_array($row['answer_key']['correct'] ?? null) ? implode(', ', array_map('strtoupper', $row['answer_key']['correct'])) : strtoupper((string) ($row['answer_key']['correct'] ?? '-')) }}
                                    @elseif(($row['type'] ?? 0) === 3)
                                        {{ count($row['options']['rows'] ?? []) }} baris / {{ count($row['options']['cols'] ?? []) }} kolom
                                    @elseif(($row['type'] ?? 0) === 4)
                                        kunci: {{ $row['answer_key']['exact'] ?? '-' }}
                                    @elseif(($row['type'] ?? 0) === 5)
                                        rubrik {{ empty($row['answer_key']['rubric_html']) ? 'kosong' : 'terisi' }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-center font-bold text-slate-700">{{ $row['difficulty'] ?? '-' }}</td>
                                <td class="px-3 py-2 text-center">
                                    @if($row['is_displayed'] ?? false)
                                        <span class="neo-badge bg-[#D3F9D8] text-emerald-950">Ya</span>
                                    @else
                                        <span class="neo-badge bg-slate-200 text-slate-700">Tidak</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    @if(($row['errors'] ?? []) === [])
                                        <span class="neo-badge bg-[#D3F9D8] text-emerald-950">Valid</span>
                                    @else
                                        <span class="neo-badge bg-[#FFE3E3] text-red-950">Error</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-sm font-bold text-slate-500">Tidak ada baris soal pada pratinjau.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/mammoth/mammoth.browser.min.js') }}"></script>
<script>
(function () {
    const form = document.getElementById('wordImportForm');
    const fileInput = document.getElementById('wordFile');
    const documentHtml = document.getElementById('documentHtml');

    if (!form || !fileInput || !documentHtml) {
        return;
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        const file = fileInput.files && fileInput.files[0];
        if (!file) {
            neoAlert('Pilih berkas Word terlebih dahulu.');
            return;
        }

        if (typeof window.mammoth === 'undefined') {
            neoAlert('Konverter Word gagal dimuat. Muat ulang halaman lalu coba lagi.', 'error');
            return;
        }

        try {
            const arrayBuffer = await file.arrayBuffer();
            const result = await window.mammoth.convertToHtml(
                { arrayBuffer: arrayBuffer },
                { styleMap: ['u => u', 'strike => del'] }
            );
            documentHtml.value = result.value || '';
            form.submit();
        } catch (error) {
            neoAlert('Gagal membaca dokumen Word: ' + error.message, 'error');
        }
    });
})();
</script>
@endpush
