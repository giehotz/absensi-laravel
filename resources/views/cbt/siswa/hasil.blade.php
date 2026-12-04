<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ujian Selesai - {{ $schedule->questionBank?->subject?->name }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-[#F0F3F8] text-slate-900 antialiased p-4 sm:p-6 flex items-center justify-center">
    <div class="w-full max-w-lg bg-white border-4 border-black rounded-xl shadow-[8px_8px_0px_0px_#000] overflow-hidden">
        <div class="bg-[#20C997] border-b-4 border-black p-6 text-center">
            <div class="text-4xl mb-2">🎉</div>
            <h1 class="text-xl font-black text-black">Ujian Telah Diselesaikan!</h1>
            <p class="text-xs font-bold text-black/80 mt-1">{{ $schedule->questionBank?->subject?->name }}</p>
        </div>

        <div class="p-6 space-y-5 text-center">
            <div class="p-4 bg-[#E6FCF5] border-2 border-black rounded-xl shadow-[3px_3px_0px_0px_#000] text-left space-y-2">
                <div class="flex items-center justify-between gap-2 border-b-2 border-black pb-2">
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-700">🧾 Resi Pengumpulan Ujian</span>
                    <span class="px-2 py-0.5 bg-[#20C997] text-black text-[10px] font-black border border-black rounded">Tersimpan di Server</span>
                </div>
                <div class="text-xs space-y-1">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-600">Nomor Resi:</span>
                        <strong class="font-mono text-black">{{ $duration->receipt_code ?? '-' }}</strong>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-600">Peserta:</span>
                        <strong>{{ $student->user?->name }}</strong>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-600">Jawaban Diterima Server:</span>
                        <strong class="font-mono">{{ $answeredCount ?? 0 }} / {{ $totalQuestions ?? 0 }} soal</strong>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-600">Waktu Selesai (Server):</span>
                        <strong>{{ $duration->finished_at?->format('d/m/Y H:i:s') ?? '-' }}</strong>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-600">Durasi Digunakan:</span>
                        <strong class="font-mono">{{ $duration->elapsed_time ?? '-' }}</strong>
                    </div>
                    @if(!empty($duration->receipt_hash))
                        <div class="flex justify-between gap-2 pt-1 border-t border-dashed border-slate-400">
                            <span class="text-slate-600">Kode Verifikasi:</span>
                            <strong class="font-mono text-[11px]">{{ strtoupper(substr((string) $duration->receipt_hash, 0, 12)) }}</strong>
                        </div>
                    @endif
                </div>
            </div>

            @if($schedule->show_result && $score)
                <div class="p-5 bg-[#FFF9DB] border-2 border-black rounded-xl shadow-[3px_3px_0px_0px_#000]">
                    <div class="text-xs font-black uppercase text-slate-600">Nilai Akhir Anda</div>
                    <div class="text-4xl font-black text-black mt-1 font-mono">{{ number_format((float) ($score->katrol_score ?? $score->total_score), 2) }}</div>
                </div>
            @elseif($schedule->show_result)
                <div class="p-3 bg-[#FFF9DB] border-2 border-black rounded-lg text-xs font-bold">
                    Nilai akhir sedang diproses oleh sistem / guru mata pelajaran.
                </div>
            @else
                <div class="p-3 bg-slate-100 border-2 border-black rounded-lg text-xs font-bold text-slate-600">
                    Hasil ujian akan diumumkan oleh panitia / guru mata pelajaran.
                </div>
            @endif

            <a href="{{ route('cbt.siswa.index') }}" class="inline-block w-full py-3 bg-[#5294FF] hover:bg-blue-600 text-white text-xs font-black border-2 border-black rounded-lg shadow-[3px_3px_0px_0px_#000]">
                ← Kembali ke Portal Ujian CBT
            </a>
        </div>
    </div>
</body>
</html>
