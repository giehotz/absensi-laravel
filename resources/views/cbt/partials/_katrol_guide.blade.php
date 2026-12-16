@php
    $guideMode = $mode ?? 'full';
    $defaultKkm = (float) ($kkm ?? 75);
@endphp

<div id="katrolMethodInfo"
     data-mode="{{ $guideMode }}"
     data-kkm="{{ $defaultKkm }}"
     class="bg-white border-2 border-black rounded-lg p-3.5 text-xs space-y-2.5 shadow-[2px_2px_0px_0px_#000]">
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 bg-[#E7F5FF] border border-black rounded text-[10px] font-black uppercase text-blue-950">
                    Cara Hitung Aktif
                </span>
                <strong id="katrolGuideTitle" class="text-xs font-black text-slate-900">
                    {{ $guideMode === 'linear_only' ? 'Linear (Min–Max)' : 'Flooring KKTP Proporsional' }}
                </strong>
            </div>
            <p id="katrolGuideDesc" class="text-[11px] font-medium text-slate-700 leading-relaxed">
                {{ $guideMode === 'linear_only'
                    ? 'Memetakan seluruh nilai dari skala 0–100 ke rentang target [Min Baru – Max Baru] secara proporsional sehingga urutan peringkat siswa tetap terjaga.'
                    : 'Mengangkat nilai terendah kelas tepat ke Batas Minimal KKTP, lalu mendorong nilai di atasnya secara proporsional menuju 100 agar peringkat tetap terjaga.' }}
            </p>
        </div>

        <div class="bg-slate-50 border border-black rounded px-3 py-2 shrink-0 sm:max-w-sm">
            <div class="text-[10px] font-black uppercase text-slate-500">Rumus Perhitungan</div>
            <div id="katrolGuideFormula" class="font-mono text-[11px] font-bold text-indigo-900 mt-0.5">
                ((Max Baru − Min Baru) / 100) × Nilai Asli + Min Baru
            </div>
            <div id="katrolGuideExample" class="text-[11px] font-semibold text-emerald-900 mt-1">
                Contoh: asli 50 → 85.00 · asli 80 → 91.00
            </div>
        </div>
    </div>

    @if($guideMode === 'full')
        <details class="border-t border-slate-200 pt-2">
            <summary class="cursor-pointer text-[11px] font-black text-indigo-900 hover:underline select-none">
                📘 Lihat perbandingan rumus ke-4 metode katrol
            </summary>
            <div class="mt-2.5 grid grid-cols-1 md:grid-cols-2 gap-2 text-[11px]">
                <div class="p-2.5 bg-slate-50 border border-slate-300 rounded space-y-1">
                    <div class="font-black text-slate-900">1. Linear (Min–Max)</div>
                    <div class="font-mono text-[10px] text-indigo-800">((Max − Min) / 100) × Nilai Asli + Min</div>
                    <p class="text-slate-600">Cocok saat ingin seluruh nilai masuk rentang aman (mis. 75–95) dengan menjaga jarak peringkat tetap proporsional.</p>
                </div>
                <div class="p-2.5 bg-slate-50 border border-slate-300 rounded space-y-1">
                    <div class="font-black text-slate-900">2. Tambah Poin (+N)</div>
                    <div class="font-mono text-[10px] text-indigo-800">min(100, max(0, Nilai Asli + N))</div>
                    <p class="text-slate-600">Menambah/mengurangi poin tetap ke semua siswa (dijepit batas 0–100). Cocok untuk kompensasi soal sulit merata.</p>
                </div>
                <div class="p-2.5 bg-slate-50 border border-slate-300 rounded space-y-1">
                    <div class="font-black text-slate-900">3. Akar Kuadrat (10×√nilai)</div>
                    <div class="font-mono text-[10px] text-indigo-800">min(100, 10 × √Nilai Asli)</div>
                    <p class="text-slate-600">Mengangkat nilai rendah jauh lebih besar (36 → 60.00, 64 → 80.00) namun melandai mendekati 100.</p>
                </div>
                <div class="p-2.5 bg-slate-50 border border-slate-300 rounded space-y-1">
                    <div class="font-black text-slate-900">4. Flooring KKTP Proporsional</div>
                    <div class="font-mono text-[10px] text-indigo-800">Batas + ((100 − Batas) / (100 − Min_Asli)) × (Nilai Asli − Min_Asli)</div>
                    <p class="text-slate-600">Mengangkat nilai terendah ke Batas Minimal KKTP dan mendorong nilai lain secara proporsional menuju 100 agar peringkat tetap adil (jika Min_Asli ≥ Batas, nilai tidak berubah).</p>
                </div>
            </div>
        </details>
    @endif
</div>

<script>
    (function () {
        const box = document.getElementById('katrolMethodInfo');
        if (!box) return;

        const titleEl = document.getElementById('katrolGuideTitle');
        const descEl = document.getElementById('katrolGuideDesc');
        const formulaEl = document.getElementById('katrolGuideFormula');
        const exampleEl = document.getElementById('katrolGuideExample');

        const clamp = (val, min, max) => Math.min(max, Math.max(min, val));
        const fmt = (num) => Number(num).toFixed(2);

        function refreshKatrolGuide() {
            const methodEl = document.getElementById('katrol_method');
            const method = box.dataset.mode === 'linear_only'
                ? 'linear'
                : (methodEl ? methodEl.value : 'floor');

            const minVal = parseFloat(document.getElementById('target_min')?.value ?? '75');
            const maxVal = parseFloat(document.getElementById('target_max')?.value ?? '95');
            const pointsVal = parseFloat(document.getElementById('katrol_points')?.value ?? '10');
            const floorVal = clamp(
                parseFloat(document.getElementById('katrol_floor_min')?.value ?? box.dataset.kkm ?? '75') || 0,
                0,
                100
            );

            if (method === 'add') {
                const pts = isNaN(pointsVal) ? 0 : pointsVal;
                const ex1 = clamp(50 + pts, 0, 100);
                const ex2 = clamp(92 + pts, 0, 100);
                const sign = pts >= 0 ? `+${pts}` : `${pts}`;
                titleEl.textContent = 'Tambah Poin (+N)';
                descEl.textContent = 'Menambah atau mengurangi nilai asli seluruh siswa dengan besar poin yang sama, dibatasi antara 0 sampai 100.';
                formulaEl.textContent = `min(100, max(0, Nilai Asli ${pts >= 0 ? '+' : '−'} ${Math.abs(pts)}))`;
                exampleEl.textContent = `Contoh (${sign}): asli 50 → ${fmt(ex1)} · asli 92 → ${fmt(ex2)}`;
                return;
            }

            if (method === 'sqrt') {
                const ex1 = clamp(10 * Math.sqrt(36), 0, 100);
                const ex2 = clamp(10 * Math.sqrt(64), 0, 100);
                titleEl.textContent = 'Akar Kuadrat (10×√nilai)';
                descEl.textContent = 'Memberi dorongan lebih besar pada nilai rendah sambil menjaga nilai tinggi tidak melampaui 100 (tanpa parameter tambahan).';
                formulaEl.textContent = 'min(100, 10 × √(Nilai Asli))';
                exampleEl.textContent = `Contoh: asli 36 → ${fmt(ex1)} · asli 64 → ${fmt(ex2)}`;
                return;
            }

            if (method === 'floor') {
                const sampleMin = 38;
                const scale = (raw) => sampleMin >= floorVal
                    ? raw
                    : floorVal + ((100 - floorVal) / (100 - sampleMin)) * (raw - sampleMin);
                const ex1 = clamp(scale(38), 0, 100);
                const ex2 = clamp(scale(54), 0, 100);
                const ex3 = clamp(scale(86), 0, 100);
                titleEl.textContent = 'Flooring KKTP Proporsional';
                descEl.textContent = 'Mengangkat nilai terendah kelas tepat ke Batas Minimal KKTP, lalu mendorong nilai di atasnya secara proporsional menuju 100 agar peringkat tetap terjaga.';
                formulaEl.textContent = `Jika Min_Asli < ${floorVal}: ${floorVal} + ((100 − ${floorVal}) / (100 − Min_Asli)) × (Asli − Min_Asli)`;
                exampleEl.textContent = `Contoh (Min_Asli=38, batas=${floorVal}): 38 → ${fmt(ex1)} · 54 → ${fmt(ex2)} · 86 → ${fmt(ex3)}`;
                return;
            }

            const tMin = isNaN(minVal) ? 75 : minVal;
            const tMax = isNaN(maxVal) ? 95 : maxVal;
            const ex1 = ((tMax - tMin) / 100) * 50 + tMin;
            const ex2 = ((tMax - tMin) / 100) * 80 + tMin;
            titleEl.textContent = 'Linear (Min–Max)';
            descEl.textContent = 'Memetakan nilai dari skala 0–100 ke rentang [Min Baru – Max Baru] secara proporsional sehingga urutan peringkat tetap terjaga.';
            formulaEl.textContent = `((${tMax} − ${tMin}) / 100) × Nilai Asli + ${tMin}`;
            exampleEl.textContent = `Contoh: asli 50 → ${fmt(ex1)} · asli 80 → ${fmt(ex2)}`;
        }

        ['katrol_method', 'target_min', 'target_max', 'katrol_points', 'katrol_floor_min'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', refreshKatrolGuide);
                el.addEventListener('change', refreshKatrolGuide);
            }
        });

        document.addEventListener('DOMContentLoaded', refreshKatrolGuide);
        refreshKatrolGuide();
    })();
</script>
