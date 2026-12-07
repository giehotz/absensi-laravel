@extends('layouts.admin')

@section('title', 'Pengaturan Desain Kartu Siswa')
@section('page-title', 'Studio Desain & Pengaturan Kartu Pelajar')

@section('content')
<div class="space-y-6 pb-12">
    {{-- Header Banner & Tombol Kembali --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border-2 border-black p-5 rounded-lg shadow-[4px_4px_0px_0px_#000]">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">
                <a href="{{ route('admin.students.cards') }}" class="hover:text-black">Kartu Siswa</a>
                <span>/</span>
                <span class="text-black">Pengaturan Desain</span>
            </div>
            <h2 class="font-heading font-black text-2xl text-black">Studio Desain Kartu Tanda Pelajar</h2>
            <p class="text-xs text-slate-600 mt-0.5">
                Sesuaikan preset bentuk kartu CR80 (8,56 × 5,40 cm), orientasi, warna tema, QR presensi, dan pengesahan tanda tangan.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.students.cards') }}" 
               class="neo-btn bg-slate-100 hover:bg-slate-200 text-black px-4 py-2 text-xs font-bold flex items-center gap-1.5 shadow-[2px_2px_0px_#000]">
                <span>←</span>
                <span>Kembali ke Studio Kartu</span>
            </a>
        </div>
    </div>

    {{-- Alert Pesan Sukses / Error --}}
    @if(session('success'))
        <div class="bg-[#D3F9D8] border-2 border-black p-4 rounded-lg shadow-[3px_3px_0px_#000] flex items-center gap-2.5 text-xs font-bold text-emerald-950">
            <span class="text-lg">✅</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-[#FFE3E3] border-2 border-black p-4 rounded-lg shadow-[3px_3px_0px_#000] text-xs font-bold text-rose-950 space-y-1">
            <div class="flex items-center gap-2 font-black">
                <span>⚠️</span> Terdapat beberapa kesalahan input:
            </div>
            <ul class="list-disc list-inside pl-4 font-normal">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-[1fr_420px] gap-6 items-start">
        {{-- KOLOM KIRI: Form Pengaturan Desain Kartu --}}
        <div class="bg-white border-2 border-black p-5 rounded-xl shadow-[4px_4px_0px_0px_#000] space-y-5">
            <div class="border-b-2 border-black pb-3">
                <h3 class="font-heading font-black text-base text-black flex items-center gap-2">
                    <span class="w-3 h-3 bg-[#FFD43B] border border-black inline-block"></span>
                    Konfigurasi Template Kartu Fisik &amp; Digital
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pengaturan di bawah ini menjadi <b>sumber tunggal (Single Source of Truth)</b> untuk seluruh kartu di portal Admin, Siswa, dan Lembar Cetak.
                </p>
            </div>

            <form action="{{ route('admin.students.cards.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                @php
                    $selectedTemplate = old('card_template', $setting->resolved_card_template);
                    $selectedOrientation = old('card_orientation', $setting->resolved_card_orientation);
                @endphp

                {{-- Grup 0: Preset Bentuk & Orientasi Kartu --}}
                <div class="space-y-3 p-3.5 bg-slate-50 border-2 border-black rounded-lg">
                    <div class="text-xs font-black uppercase text-black flex items-center gap-1.5">
                        <span>🎨</span> 1. Bentuk &amp; Preset Kartu (Standar CR80)
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <label class="cursor-pointer rounded-lg border-2 border-black bg-white p-3 space-y-1 transition hover:bg-[#FFF9DB] has-[:checked]:bg-[#E7F5FF] has-[:checked]:shadow-[2px_2px_0px_#000]">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-black text-black">Modern Landscape</span>
                                <input type="radio" name="card_template" value="modern_landscape" @checked($selectedTemplate === 'modern_landscape') onchange="syncTemplatePreset(this.value)" class="accent-black">
                            </div>
                            <p class="text-[10px] text-slate-600 leading-snug">Horizontal 85.6×54mm untuk PVC &amp; card holder.</p>
                        </label>

                        <label class="cursor-pointer rounded-lg border-2 border-black bg-white p-3 space-y-1 transition hover:bg-[#FFF9DB] has-[:checked]:bg-[#E7F5FF] has-[:checked]:shadow-[2px_2px_0px_#000]">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-black text-black">Lanyard Portrait</span>
                                <input type="radio" name="card_template" value="lanyard_portrait" @checked($selectedTemplate === 'lanyard_portrait') onchange="syncTemplatePreset(this.value)" class="accent-black">
                            </div>
                            <p class="text-[10px] text-slate-600 leading-snug">Vertikal 54×85.6mm, siap dikalungkan untuk siswa MI.</p>
                        </label>

                        <label class="cursor-pointer rounded-lg border-2 border-black bg-white p-3 space-y-1 transition hover:bg-[#FFF9DB] has-[:checked]:bg-[#E7F5FF] has-[:checked]:shadow-[2px_2px_0px_#000]">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-black text-black">Minimalis Hemat Tinta</span>
                                <input type="radio" name="card_template" value="minimalist" @checked($selectedTemplate === 'minimalist') onchange="syncTemplatePreset(this.value)" class="accent-black">
                            </div>
                            <p class="text-[10px] text-slate-600 leading-snug">90% putih bersih untuk cetak massal A4 hemat tinta.</p>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <div>
                            <label for="card_orientation" class="block text-xs font-bold text-black uppercase mb-1">Orientasi Kartu</label>
                            <select id="card_orientation" name="card_orientation" class="w-full bg-white border-2 border-black px-3 py-2 text-xs font-bold">
                                <option value="landscape" @selected($selectedOrientation === 'landscape')>Landscape (Horizontal)</option>
                                <option value="portrait" @selected($selectedOrientation === 'portrait')>Portrait (Vertikal)</option>
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button type="button" onclick="applyCr80StandardDimensions()" class="w-full px-3 py-2 bg-white hover:bg-slate-100 border-2 border-black rounded text-xs font-black cursor-pointer">
                                📐 Set Ukuran Presisi CR80 (8.56 × 5.40 cm)
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Grup 1: Identitas Header Kartu --}}
                <div class="space-y-3 p-3.5 bg-slate-50 border-2 border-black rounded-lg">
                    <div class="text-xs font-black uppercase text-black flex items-center gap-1.5">
                        <span>🏫</span> Identitas Header Bagian Depan
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-black uppercase mb-1">
                            Nama Madrasah / Sekolah di Kartu <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               id="card_school_name"
                               name="card_school_name"
                               value="{{ old('card_school_name', $setting->card_school_name ?: $setting->school_name) }}"
                               placeholder="Contoh: MIN 2 TANGGAMUS"
                               required
                               class="w-full bg-white border-2 border-black px-3 py-2 text-xs font-bold focus:outline-hidden focus:ring-2 focus:ring-black">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-black uppercase mb-1">
                                Judul / Jenis Kartu <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   id="card_title"
                                   name="card_title"
                                   value="{{ old('card_title', $setting->resolved_card_title) }}"
                                   placeholder="Contoh: KARTU SISWA"
                                   required
                                   class="w-full bg-white border-2 border-black px-3 py-2 text-xs font-bold focus:outline-hidden focus:ring-2 focus:ring-black">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-black uppercase mb-1">
                                Teks Masa Berlaku (Footer Depan) <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   id="card_validity_text"
                                   name="card_validity_text"
                                   value="{{ old('card_validity_text', $setting->resolved_card_validity_text) }}"
                                   placeholder="Contoh: BERLAKU SELAMA MENJADI SISWA"
                                   required
                                   class="w-full bg-white border-2 border-black px-3 py-2 text-xs font-bold focus:outline-hidden focus:ring-2 focus:ring-black">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-black uppercase mb-1">
                            Logo Header Kartu (Opsional, timpa logo sekolah utama)
                        </label>
                        <input type="file"
                               id="card_logo_input"
                               name="card_logo"
                               accept="image/png,image/jpeg,image/svg+xml,image/webp"
                               class="w-full bg-white border-2 border-black px-3 py-1.5 text-xs font-bold">
                        <span class="text-[10px] text-slate-500 block mt-1">Format: PNG, JPG, SVG, WebP. Maks 2MB. Disarankan logo transparan.</span>
                    </div>
                </div>

                {{-- Grup 2: Dimensi & Warna Tema --}}
                <div class="space-y-3 p-3.5 bg-slate-50 border-2 border-black rounded-lg">
                    <div class="text-xs font-black uppercase text-black flex items-center gap-1.5">
                        <span>📏</span> Dimensi Fisik & Warna Aksen Kartu
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-black uppercase mb-1">
                                Lebar Kartu (cm) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number"
                                   step="0.01"
                                   id="card_width_cm"
                                   name="card_width_cm"
                                   value="{{ old('card_width_cm', $setting->card_width_cm ?: 8.56) }}"
                                   required
                                   class="w-full bg-white border-2 border-black px-3 py-2 text-xs font-mono font-bold focus:outline-hidden focus:ring-2 focus:ring-black">
                            <span class="text-[10px] text-slate-500">Standar CR80: 8.56 cm</span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-black uppercase mb-1">
                                Tinggi Kartu (cm) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number"
                                   step="0.01"
                                   id="card_height_cm"
                                   name="card_height_cm"
                                   value="{{ old('card_height_cm', $setting->card_height_cm ?: 5.40) }}"
                                   required
                                   class="w-full bg-white border-2 border-black px-3 py-2 text-xs font-mono font-bold focus:outline-hidden focus:ring-2 focus:ring-black">
                            <span class="text-[10px] text-slate-500">Standar CR80: 5.40 cm</span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-black uppercase mb-1">
                                Warna Aksen Tema <span class="text-rose-500">*</span>
                            </label>
                            <div class="flex items-center gap-2">
                                <input type="color" 
                                       id="themeColorPicker"
                                       name="card_theme_color" 
                                       value="{{ old('card_theme_color', $setting->card_theme_color ?: '#20C997') }}" 
                                       class="w-10 h-9 p-0.5 border-2 border-black rounded cursor-pointer shrink-0">
                                <input type="text" 
                                       id="themeColorText"
                                       value="{{ old('card_theme_color', $setting->card_theme_color ?: '#20C997') }}" 
                                       readonly
                                       class="w-full bg-white border-2 border-black px-2 py-2 text-xs font-mono font-bold text-center">
                            </div>
                        </div>
                    </div>

                    {{-- Chips Pilihan Warna Populer --}}
                    <div class="flex flex-wrap items-center gap-2 pt-1 text-[11px] font-bold">
                        <span class="text-slate-500 text-[10px] uppercase">Palet Cepat:</span>
                        <button type="button" onclick="setPresetColor('#047857')" class="px-2 py-0.5 bg-[#047857] text-white border border-black rounded text-[10px] font-bold cursor-pointer">Emerald Kemenag</button>
                        <button type="button" onclick="setPresetColor('#20C997')" class="px-2 py-0.5 bg-[#20C997] text-black border border-black rounded text-[10px] font-bold cursor-pointer">Hijau Mint</button>
                        <button type="button" onclick="setPresetColor('#1D4ED8')" class="px-2 py-0.5 bg-[#1D4ED8] text-white border border-black rounded text-[10px] font-bold cursor-pointer">Biru Madrasah</button>
                        <button type="button" onclick="setPresetColor('#D97706')" class="px-2 py-0.5 bg-[#D97706] text-white border border-black rounded text-[10px] font-bold cursor-pointer">Emas</button>
                        <button type="button" onclick="setPresetColor('#0F172A')" class="px-2 py-0.5 bg-[#0F172A] text-white border border-black rounded text-[10px] font-bold cursor-pointer">Slate Gelap</button>
                    </div>
                </div>

                {{-- Grup 3: Sisi Belakang (Scan Presensi) --}}
                <div class="space-y-3 p-3.5 bg-slate-50 border-2 border-black rounded-lg">
                    <div class="text-xs font-black uppercase text-black flex items-center gap-1.5">
                        <span>📲</span> Konfigurasi Sisi Belakang (Scan Presensi)
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-black uppercase mb-1">
                            Petunjuk / Instruksi Scan di Bawah QR
                        </label>
                        <textarea id="card_back_instructions"
                                  name="card_back_instructions"
                                  rows="2"
                                  class="w-full bg-white border-2 border-black px-3 py-2 text-xs font-medium focus:outline-hidden focus:ring-2 focus:ring-black">{{ old('card_back_instructions', $setting->resolved_card_back_instructions) }}</textarea>
                    </div>

                    <div class="flex items-center gap-3">
                        <label class="flex items-center gap-2 text-xs font-bold text-black cursor-pointer select-none">
                            <input type="checkbox"
                                   id="card_show_back_token"
                                   name="card_show_back_token"
                                   value="1"
                                   {{ old('card_show_back_token', $setting->card_show_back_token ?? true) ? 'checked' : '' }}
                                   class="w-4 h-4 border-2 border-black rounded text-black cursor-pointer">
                            <span>Tampilkan Kotak Token / Identifier Siswa di Bawah QR</span>
                        </label>
                    </div>
                </div>

                {{-- Grup 4: Tanda Tangan / Kepala Madrasah (Opsional) --}}
                <div class="space-y-3 p-3.5 bg-slate-50 border-2 border-black rounded-lg">
                    <div class="flex items-center justify-between">
                        <div class="text-xs font-black uppercase text-black flex items-center gap-1.5">
                            <span>✍️</span> Pengesahan Kepala Madrasah / Sekolah (Opsional)
                        </div>
                        <label class="flex items-center gap-1.5 text-xs font-bold text-black cursor-pointer">
                            <input type="checkbox" 
                                   id="toggleSignature"
                                   name="card_show_signature" 
                                   value="1" 
                                   {{ old('card_show_signature', $setting->card_show_signature) ? 'checked' : '' }}
                                   onchange="toggleSignatureFields(this.checked)"
                                   class="w-4 h-4 border-2 border-black rounded text-black cursor-pointer">
                            <span>Aktifkan</span>
                        </label>
                    </div>

                    <div id="signatureFieldsContainer" class="{{ old('card_show_signature', $setting->card_show_signature) ? '' : 'hidden' }} space-y-3 pt-2 border-t border-slate-200">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-black uppercase mb-1">
                                    Nama Kepala Madrasah <span class="text-[10px] text-slate-500 font-normal lowercase">(sinkron dengan Profil Lembaga)</span>
                                </label>
                                <input type="text"
                                       id="card_principal_name"
                                       name="card_principal_name"
                                       value="{{ old('card_principal_name', $setting->card_principal_name) }}"
                                       placeholder="Contoh: Drs. H. Ahmad Subarjo, M.Pd."
                                       class="w-full bg-white border-2 border-black px-3 py-2 text-xs font-bold">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-black uppercase mb-1">
                                    NIP Kepala Madrasah <span class="text-[10px] text-slate-500 font-normal lowercase">(sinkron dengan Profil Lembaga)</span>
                                </label>
                                <input type="text"
                                       id="card_principal_nip"
                                       name="card_principal_nip"
                                       value="{{ old('card_principal_nip', $setting->card_principal_nip) }}"
                                       placeholder="Contoh: 19750812 200003 1 002"
                                       class="w-full bg-white border-2 border-black px-3 py-2 text-xs font-mono font-bold">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-black uppercase mb-1">
                                Gambar Tanda Tangan / Stempel Digital (Transparan PNG)
                            </label>
                            <input type="file"
                                   id="card_signature_image_input"
                                   name="card_signature_image"
                                   accept="image/png,image/webp"
                                   class="w-full bg-white border-2 border-black px-3 py-1.5 text-xs font-bold">
                        </div>
                    </div>
                </div>

                {{-- Tombol Aksi Simpan --}}
                <div class="pt-2 flex items-center justify-end gap-3 border-t-2 border-black">
                    <a href="{{ route('admin.students.cards') }}" class="neo-btn bg-slate-100 hover:bg-slate-200 text-black px-4 py-2 text-xs font-bold">
                        Batal
                    </a>
                    <button type="submit" 
                            class="neo-btn bg-[#20C997] hover:bg-[#1bb386] text-black px-6 py-2.5 text-xs font-black flex items-center gap-2 shadow-[3px_3px_0px_#000] cursor-pointer">
                        <span>💾</span>
                        <span>Simpan Perubahan Desain Kartu</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- KOLOM KANAN: Live Interactive Preview 2 Sisi --}}
        <div class="space-y-4 lg:sticky lg:top-4">
            <div class="bg-white border-2 border-black p-5 rounded-xl shadow-[4px_4px_0px_0px_#000] space-y-4">
                <div class="flex items-center justify-between border-b-2 border-black pb-2.5 gap-2">
                    <div>
                        <h3 class="font-heading font-black text-sm uppercase text-black flex items-center gap-1.5">
                            <span>👁️</span> Pratinjau Real-Time
                        </h3>
                        <p id="livePreviewMetaText" class="text-[11px] text-slate-500 font-medium tabular-nums">
                            {{ number_format((float) ($setting->card_width_cm ?: 8.56), 2) }} × {{ number_format((float) ($setting->card_height_cm ?: 5.40), 2) }} cm
                        </p>
                    </div>
                    <div class="inline-flex p-0.5 bg-slate-100 border border-black rounded-lg">
                        <button type="button" data-preview-side-btn="front" onclick="setSettingsPreviewSide('front')"
                                class="px-2.5 py-1 text-[11px] font-black rounded bg-white text-black shadow-xs cursor-pointer">
                            Depan
                        </button>
                        <button type="button" data-preview-side-btn="back" onclick="setSettingsPreviewSide('back')"
                                class="px-2.5 py-1 text-[11px] font-black rounded text-slate-600 hover:text-black cursor-pointer">
                            Belakang
                        </button>
                    </div>
                </div>

                {{-- Komponen Kartu Siswa (Semua kombinasi preset & orientasi untuk live preview instan) --}}
                @php
                    $previewVariants = [
                        ['key' => 'modern_landscape_landscape', 'template' => 'modern_landscape', 'orientation' => 'landscape'],
                        ['key' => 'modern_landscape_portrait', 'template' => 'modern_landscape', 'orientation' => 'portrait'],
                        ['key' => 'lanyard_portrait_portrait', 'template' => 'lanyard_portrait', 'orientation' => 'portrait'],
                        ['key' => 'minimalist_landscape', 'template' => 'minimalist', 'orientation' => 'landscape'],
                        ['key' => 'minimalist_portrait', 'template' => 'minimalist', 'orientation' => 'portrait'],
                    ];
                @endphp
                <div id="liveSettingsPreviewBox" class="p-3 bg-slate-100 border-2 border-black rounded-lg flex flex-col items-center justify-center min-h-[280px] overflow-x-auto">
                    @foreach($previewVariants as $variant)
                        <div data-preview-slot="{{ $variant['key'] }}" class="hidden">
                            <x-student-card
                                :student="$sampleStudent"
                                :setting="$setting"
                                side="both"
                                :interactive="false"
                                :template="$variant['template']"
                                :orientation="$variant['orientation']"
                                :cardId="'preview_' . $variant['key']"
                            />
                        </div>
                    @endforeach
                </div>

                {{-- Info Fitur QR --}}
                <div class="space-y-2 text-xs bg-[#E7F5FF] border-2 border-black p-3.5 rounded-lg text-blue-950 font-medium">
                    <div class="font-heading font-black text-xs uppercase flex items-center gap-1.5">
                        <span>💡</span> Mekanisme Dua QR Code:
                    </div>
                    <ul class="space-y-1 text-[11px] list-disc list-inside">
                        <li><b>QR Bagian Depan (Validasi):</b> Saat di-scan menggunakan kamera HP publik, otomatis membuka tautan verifikasi keabsahan data siswa di portal madrasah.</li>
                        <li><b>QR Bagian Belakang (Presensi):</b> Digunakan siswa untuk di-scan pada scanner gerbang/kios presensi sekolah saat datang dan pulang.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let currentPreviewSide = 'front';

    function setSettingsPreviewSide(side) {
        currentPreviewSide = side === 'back' ? 'back' : 'front';
        document.querySelectorAll('[data-preview-side-btn]').forEach((btn) => {
            const active = btn.dataset.previewSideBtn === currentPreviewSide;
            btn.classList.toggle('bg-white', active);
            btn.classList.toggle('text-black', active);
            btn.classList.toggle('shadow-xs', active);
            btn.classList.toggle('text-slate-600', !active);
        });
        updateLiveCardPreview();
    }

    function setPresetColor(hex) {
        document.getElementById('themeColorPicker').value = hex;
        document.getElementById('themeColorText').value = hex;
        updateLiveCardPreview();
    }

    function applyCr80StandardDimensions() {
        const w = document.getElementById('card_width_cm');
        const h = document.getElementById('card_height_cm');
        if (w) w.value = '8.56';
        if (h) h.value = '5.40';
        updateLiveCardPreview();
    }

    function syncTemplatePreset(template) {
        const orient = document.getElementById('card_orientation');
        if (orient) {
            if (template === 'lanyard_portrait') {
                orient.value = 'portrait';
            } else if (template === 'modern_landscape') {
                orient.value = 'landscape';
            }
        }
        updateLiveCardPreview();
    }

    function toggleSignatureFields(show) {
        const container = document.getElementById('signatureFieldsContainer');
        if (container) {
            container.classList.toggle('hidden', !show);
        }
        updateLiveCardPreview();
    }

    function updateLiveCardPreview() {
        const templateRadio = document.querySelector('input[name="card_template"]:checked');
        const template = templateRadio ? templateRadio.value : 'modern_landscape';
        const orientEl = document.getElementById('card_orientation');
        let orientation = orientEl ? orientEl.value : 'landscape';
        if (template === 'lanyard_portrait') {
            orientation = 'portrait';
            if (orientEl) orientEl.value = 'portrait';
        }

        const slotKey = `${template}_${orientation}`;
        document.querySelectorAll('[data-preview-slot]').forEach((slot) => {
            const isMatch = slot.dataset.previewSlot === slotKey;
            slot.classList.toggle('hidden', !isMatch);
            if (isMatch && typeof setCardSide === 'function') {
                setCardSide(`preview_${slotKey}`, currentPreviewSide);
            }
        });

        const rawW = parseFloat(document.getElementById('card_width_cm')?.value || '8.56') || 8.56;
        const rawH = parseFloat(document.getElementById('card_height_cm')?.value || '5.40') || 5.40;
        const longSide = Math.max(rawW, rawH);
        const shortSide = Math.min(rawW, rawH);
        const effectiveW = orientation === 'portrait' ? shortSide : longSide;
        const effectiveH = orientation === 'portrait' ? longSide : shortSide;

        const metaEl = document.getElementById('livePreviewMetaText');
        if (metaEl) {
            metaEl.textContent = `${effectiveW.toFixed(2)} × ${effectiveH.toFixed(2)} cm (${orientation === 'portrait' ? 'Portrait' : 'Landscape'})`;
        }

        const box = document.getElementById('liveSettingsPreviewBox');
        if (!box) return;

        box.querySelectorAll('[data-card-box]').forEach((el) => {
            const boxIsPortrait = el.dataset.cardBox === 'portrait';
            const w = boxIsPortrait ? shortSide : longSide;
            const h = boxIsPortrait ? longSide : shortSide;
            el.style.width = `${w}cm`;
            el.style.minWidth = `${w}cm`;
            el.style.height = `${h}cm`;
            el.style.minHeight = `${h}cm`;
        });

        const color = document.getElementById('themeColorPicker')?.value || '#047857';
        box.querySelectorAll('[data-card-theme-bg]').forEach((el) => { el.style.backgroundColor = color; });
        box.querySelectorAll('[data-card-theme-gradient]').forEach((el) => { el.style.background = `linear-gradient(135deg, ${color}, ${color}dd)`; });
        box.querySelectorAll('[data-card-theme-text]').forEach((el) => { el.style.color = color; });
        box.querySelectorAll('[data-card-theme-border]').forEach((el) => { el.style.borderColor = color; });
        box.querySelectorAll('[data-card-theme-bottom-border]').forEach((el) => { el.style.borderBottom = `2px solid ${color}`; });
        box.querySelectorAll('[data-card-theme-top-border]').forEach((el) => { el.style.borderTop = `2.5px solid ${color}`; });

        const schoolName = document.getElementById('card_school_name')?.value || 'MIN 2 TANGGAMUS';
        const cardTitle = document.getElementById('card_title')?.value || 'KARTU SISWA';
        const validity = document.getElementById('card_validity_text')?.value || 'BERLAKU SELAMA MENJADI SISWA';
        const instructions = document.getElementById('card_back_instructions')?.value || '';
        const showToken = Boolean(document.getElementById('card_show_back_token')?.checked);
        const showSig = Boolean(document.getElementById('toggleSignature')?.checked);
        const principalName = document.getElementById('card_principal_name')?.value?.trim() || '';
        const principalNip = document.getElementById('card_principal_nip')?.value?.trim() || '';

        box.querySelectorAll('[data-card-school-name]').forEach((el) => { el.textContent = schoolName; });
        box.querySelectorAll('[data-card-title]').forEach((el) => { el.textContent = cardTitle; });
        box.querySelectorAll('[data-card-validity]').forEach((el) => { el.textContent = validity; });
        box.querySelectorAll('[data-card-instructions]').forEach((el) => { el.textContent = instructions; });
        box.querySelectorAll('[data-card-token-box]').forEach((el) => { el.classList.toggle('hidden', !showToken); });
        box.querySelectorAll('[data-card-signature-box]').forEach((el) => {
            el.classList.toggle('hidden', !(showSig && principalName !== ''));
        });
        box.querySelectorAll('[data-card-principal-name]').forEach((el) => { el.textContent = principalName || '-'; });
        box.querySelectorAll('[data-card-principal-nip]').forEach((el) => {
            el.classList.toggle('hidden', principalNip === '');
            el.textContent = el.tagName === 'SPAN' ? ` · NIP ${principalNip}` : `NIP. ${principalNip}`;
        });
    }

    document.getElementById('themeColorPicker')?.addEventListener('input', function(e) {
        document.getElementById('themeColorText').value = e.target.value;
        updateLiveCardPreview();
    });

    [
        'card_orientation',
        'card_school_name',
        'card_title',
        'card_validity_text',
        'card_width_cm',
        'card_height_cm',
        'card_back_instructions',
        'card_show_back_token',
        'card_principal_name',
        'card_principal_nip',
    ].forEach((id) => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', updateLiveCardPreview);
            el.addEventListener('change', updateLiveCardPreview);
        }
    });

    document.getElementById('card_logo_input')?.addEventListener('change', function(e) {
        const file = e.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            document.querySelectorAll('#liveSettingsPreviewBox [data-card-logo-img]').forEach((img) => {
                img.src = ev.target.result;
            });
        };
        reader.readAsDataURL(file);
    });

    document.getElementById('card_signature_image_input')?.addEventListener('change', function(e) {
        const file = e.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            document.querySelectorAll('#liveSettingsPreviewBox [data-card-signature-img]').forEach((img) => {
                img.src = ev.target.result;
            });
        };
        reader.readAsDataURL(file);
    });

    document.addEventListener('DOMContentLoaded', () => {
        setSettingsPreviewSide('front');
    });
</script>
@endpush
@endsection
