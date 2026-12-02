<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Ujian CBT Siswa - {{ config('app.name', 'Absensi Madrasah') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-[#F0F3F8] text-slate-900 antialiased p-4 sm:p-6">
    <div class="max-w-5xl mx-auto space-y-6">
        <header class="bg-white border-4 border-black rounded-xl p-4 sm:p-5 shadow-[6px_6px_0px_0px_#000] flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-black uppercase tracking-wider text-slate-500">Computer Based Test (CBT)</div>
                <h1 class="text-xl sm:text-2xl font-black text-black">{{ $student->user?->name ?? 'Siswa' }}</h1>
                <p class="text-xs font-bold text-slate-600">
                    NIS: {{ $student->nis }} · Kelas: {{ $student->schoolClass?->name ?? '-' }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('siswa.dashboard') }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-black text-xs font-black border-2 border-black rounded-lg shadow-[2px_2px_0px_0px_#000]">
                    ← Dashboard Siswa
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 bg-[#FF6B6B] text-white text-xs font-black border-2 border-black rounded-lg shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        @if(session('error'))
            <div class="p-4 bg-[#FFE3E3] border-2 border-black rounded-xl text-xs font-black text-rose-950 shadow-[3px_3px_0px_0px_#000]">
                ⚠️ {{ session('error') }}
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($examItems as $item)
                @php
                    $sch = $item['schedule'];
                    $state = $item['state'];
                    $peserta = $item['peserta'];
                    $sesi = $item['sesi'];
                @endphp
                <div class="bg-white border-2 border-black rounded-xl p-5 shadow-[4px_4px_0px_0px_#000] flex flex-col justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 text-[10px] font-black rounded border border-black bg-[#E7F5FF] text-blue-950">
                                {{ $sch->ujianJenis?->nama_jenis ?? 'Ujian CBT' }} · Jam ke-{{ $sch->jam_ke }}
                            </span>
                            <span class="px-2.5 py-0.5 text-[10px] font-black rounded border border-black {{ $state['badge_class'] }}">
                                {{ $state['label'] }}
                            </span>
                        </div>

                        <h2 class="text-lg font-black text-black">
                            {{ $sch->questionBank?->subject?->name ?? 'Mata Pelajaran' }}
                        </h2>

                        <div class="text-xs font-semibold text-slate-600 space-y-1">
                            <div>🗓️ {{ $sch->start_date?->format('d/m/Y H:i') }} s.d. {{ $sch->end_date?->format('d/m/Y H:i') }}</div>
                            <div>⏱️ Durasi: <strong>{{ $sch->duration_minutes }} Menit</strong> {{ $sch->require_token ? '· 🔑 Wajib Token' : '' }}</div>
                            @if($peserta)
                                <div>🪑 Ruang: {{ $peserta->ruang?->nama_ruang ?? '-' }} · Sesi {{ $peserta->sesi ?? '-' }} {{ $sesi ? "({$sesi->formatted_waktu})" : '' }}</div>
                            @endif
                        </div>

                        @if($state['reason'])
                            <div class="p-2.5 rounded-lg bg-slate-100 border border-black text-[11px] font-bold text-slate-700">
                                ℹ️ {{ $state['reason'] }}
                            </div>
                        @endif
                    </div>

                    <div>
                        @if($state['can_enter'])
                            <a href="{{ route('cbt.siswa.ujian.konfirmasi', $sch) }}"
                               class="block w-full text-center px-4 py-2.5 {{ $state['code'] === 'LANJUTKAN' ? 'bg-[#FFD43B]' : 'bg-[#20C997]' }} hover:brightness-95 text-black text-xs font-black border-2 border-black rounded-lg shadow-[3px_3px_0px_0px_#000]">
                                {{ $state['code'] === 'LANJUTKAN' ? '▶ Lanjutkan Ujian' : '🚀 Kerjakan Ujian' }}
                            </a>
                        @elseif($state['code'] === 'SUDAH_SELESAI')
                            <a href="{{ route('cbt.siswa.ujian.hasil', $sch) }}"
                               class="block w-full text-center px-4 py-2.5 bg-emerald-100 text-emerald-950 text-xs font-black border-2 border-black rounded-lg">
                                ✅ {{ $sch->show_result ? 'Lihat Hasil Ujian' : 'Sudah Diselesaikan' }}
                            </a>
                        @else
                            <button type="button" disabled class="w-full px-4 py-2.5 bg-slate-200 text-slate-500 text-xs font-black border-2 border-black rounded-lg cursor-not-allowed">
                                🔒 {{ $state['label'] }}
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 bg-white border-2 border-black rounded-xl p-8 text-center shadow-[4px_4px_0px_0px_#000]">
                    <div class="text-3xl mb-2">📭</div>
                    <div class="text-sm font-black text-black">Belum ada jadwal ujian CBT yang aktif untuk Anda saat ini.</div>
                </div>
            @endforelse
        </div>
    </div>
</body>
</html>
