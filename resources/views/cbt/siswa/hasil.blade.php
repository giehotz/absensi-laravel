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
            <div class="p-4 bg-slate-50 border-2 border-black rounded-lg text-xs space-y-1">
                <div>Peserta: <strong>{{ $student->user?->name }}</strong></div>
                <div>Waktu Selesai: <strong>{{ $duration->finished_at?->format('d/m/Y H:i:s') ?? '-' }}</strong></div>
                <div>Durasi Digunakan: <strong class="font-mono">{{ $duration->elapsed_time ?? '-' }}</strong></div>
            </div>

            @if($schedule->show_result && $score)
                <div class="p-5 bg-[#FFF9DB] border-2 border-black rounded-xl shadow-[3px_3px_0px_0px_#000]">
                    <div class="text-xs font-black uppercase text-slate-600">Nilai Akhir Anda</div>
                    <div class="text-4xl font-black text-black mt-1 font-mono">{{ number_format((float) $score->final_score, 2) }}</div>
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
