<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Konfirmasi Peserta Ujian - {{ $schedule->questionBank?->subject?->name }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-[#F0F3F8] text-slate-900 antialiased p-4 sm:p-6 flex items-center justify-center">
    <div class="w-full max-w-xl bg-white border-4 border-black rounded-xl shadow-[8px_8px_0px_0px_#000] overflow-hidden">
        <div class="bg-[#FFD43B] border-b-4 border-black p-5 flex items-center justify-between">
            <div>
                <div class="text-[11px] font-black uppercase tracking-wider text-black/75">Konfirmasi Data Ujian</div>
                <h1 class="text-xl font-black text-black">{{ $schedule->questionBank?->subject?->name ?? 'Ujian CBT' }}</h1>
            </div>
            <a href="{{ route('cbt.siswa.index') }}" class="px-3 py-1.5 bg-white text-black text-xs font-black border-2 border-black rounded-lg shadow-[2px_2px_0px_0px_#000]">
                ← Kembali
            </a>
        </div>

        <div class="p-6 space-y-5">
            @if(session('error'))
                <div class="p-3 bg-[#FFE3E3] border-2 border-black rounded-lg text-xs font-black text-rose-950">
                    ⚠️ {{ session('error') }}
                </div>
            @endif

            <div id="validateErrorBox" class="hidden p-3 bg-[#FFE3E3] border-2 border-black rounded-lg text-xs font-black text-rose-950"></div>

            <div class="border-2 border-black rounded-lg overflow-hidden text-xs">
                <table class="w-full">
                    <tbody class="divide-y-2 divide-black/10">
                        <tr>
                            <td class="p-3 font-bold text-slate-600 w-40 bg-slate-50">Nama Peserta</td>
                            <td class="p-3 font-black text-black">{{ $student->user?->name ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="p-3 font-bold text-slate-600 bg-slate-50">NIS / No. Peserta</td>
                            <td class="p-3 font-mono font-bold">{{ $student->nis }} / {{ $peserta?->nomor_peserta ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="p-3 font-bold text-slate-600 bg-slate-50">Kelas / Ruang</td>
                            <td class="p-3 font-bold">{{ $student->schoolClass?->name ?? '-' }} · {{ $peserta?->ruang?->nama_ruang ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="p-3 font-bold text-slate-600 bg-slate-50">Durasi Pengerjaan</td>
                            <td class="p-3 font-black text-black">{{ $schedule->duration_minutes }} Menit (Minimal selesai: {{ $schedule->min_finish_minutes }} menit)</td>
                        </tr>
                        @if(!empty($pengawasNames))
                            <tr>
                                <td class="p-3 font-bold text-slate-600 bg-slate-50">Pengawas Ruang</td>
                                <td class="p-3 font-bold">{{ implode(', ', $pengawasNames) }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            <form id="confirmExamForm" onsubmit="return submitValidation(event)" class="space-y-4">
                @if($schedule->require_token)
                    <div>
                        <label for="examTokenInput" class="block text-xs font-black uppercase mb-1.5">Token Ujian (Dari Pengawas) *</label>
                        <input id="examTokenInput"
                               type="text"
                               name="token"
                               maxlength="10"
                               required
                               autocomplete="off"
                               placeholder="CONTOH: ABCDEF"
                               class="w-full px-4 py-3 text-center font-mono text-xl font-black uppercase tracking-[0.25em] border-2 border-black rounded-lg bg-[#FFFDF5]">
                    </div>
                @endif

                <button id="startExamBtn"
                        type="submit"
                        class="w-full py-3.5 bg-[#20C997] hover:bg-[#12b886] text-black text-sm font-black border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] cursor-pointer">
                    🚀 Mulai Kerjakan Ujian
                </button>
            </form>
        </div>
    </div>

    <script>
        async function submitValidation(event) {
            event.preventDefault();
            const btn = document.getElementById('startExamBtn');
            const errBox = document.getElementById('validateErrorBox');
            const tokenInput = document.getElementById('examTokenInput');

            errBox.classList.add('hidden');
            btn.disabled = true;
            btn.textContent = '⏳ Memvalidasi Sesi...';

            try {
                const response = await fetch(@json(route('cbt.siswa.ujian.validate', $schedule)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        token: tokenInput ? tokenInput.value.trim() : null,
                    }),
                });

                const data = await response.json();
                if (!response.ok || !data.ok) {
                    throw new Error(data.message || 'Gagal memulai ujian.');
                }

                window.location.href = data.redirect_url;
            } catch (err) {
                errBox.textContent = '⚠️ ' + err.message;
                errBox.classList.remove('hidden');
                btn.disabled = false;
                btn.textContent = '🚀 Mulai Kerjakan Ujian';
            }

            return false;
        }
    </script>
</body>
</html>
