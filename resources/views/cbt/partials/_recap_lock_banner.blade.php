@php
    $canManageLock = (bool) ($lockContext['can_manage_lock'] ?? false);
    $hasRecapSnapshot = (bool) ($lockContext['has_recap_snapshot'] ?? false);
    $wasUnlocked = (bool) ($lockContext['was_unlocked'] ?? false);
    $rekapUrl = (string) ($lockContext['rekap_url'] ?? route('cbt.manage.rekap.index'));
@endphp

@if($schedule->is_recapped)
    <div class="p-3.5 bg-indigo-100 border-2 border-black rounded-lg shadow-[3px_3px_0px_0px_#000] flex flex-col lg:flex-row lg:items-center justify-between gap-3 text-xs text-indigo-950">
        <div class="font-black leading-snug">
            🔒 Jadwal ini sudah direkap/dikunci (<code>is_recapped</code>). Perubahan koreksi, katrol, dan hitung ulang dinonaktifkan.
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if($canManageLock)
                <form method="POST" action="{{ route('cbt.manage.rekap.unlock', $schedule) }}" class="flex flex-wrap items-center gap-1.5">
                    @csrf
                    <input type="hidden" name="redirect_to" value="{{ request()->fullUrl() }}">
                    <input type="text"
                           name="reason"
                           required
                           minlength="3"
                           maxlength="255"
                           placeholder="Alasan buka kunci (min. 3 huruf)..."
                           aria-label="Alasan buka kunci rekap"
                           class="neo-input text-xs bg-white w-52 sm:w-56 py-1.5">
                    <button type="submit"
                            class="px-3 py-1.5 bg-[#FFD43B] hover:bg-amber-300 text-black border-2 border-black rounded font-black cursor-pointer shadow-[2px_2px_0px_0px_#000]">
                        🔓 Buka Kembali Kunci
                    </button>
                </form>
            @else
                <span class="px-2.5 py-1 bg-white/80 border border-indigo-400 rounded text-[11px] font-bold">
                    Hubungi Admin / Panitia Ujian untuk membuka kunci.
                </span>
            @endif

            <a href="{{ $rekapUrl }}"
               class="px-3 py-1.5 bg-white hover:bg-slate-100 text-black border-2 border-black rounded font-black shadow-[2px_2px_0px_0px_#000]">
                📊 Kelola di Arsip Rekap &rarr;
            </a>
        </div>
    </div>
@elseif($hasRecapSnapshot || $wasUnlocked)
    <div class="p-3.5 bg-amber-50 border-2 border-black rounded-lg shadow-[3px_3px_0px_0px_#000] flex flex-col lg:flex-row lg:items-center justify-between gap-3 text-xs text-amber-950">
        <div class="font-bold leading-snug">
            🔓 Kunci rekap sedang terbuka untuk revisi. Snapshot arsip lama tetap tersimpan; setelah koreksi/katrol selesai, kunci kembali atau buat snapshot terbaru.
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if($canManageLock)
                <form method="POST" action="{{ route('cbt.manage.rekap.lock', $schedule) }}" class="inline">
                    @csrf
                    <input type="hidden" name="redirect_to" value="{{ request()->fullUrl() }}">
                    <button type="submit"
                            class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white border-2 border-black rounded font-black cursor-pointer shadow-[2px_2px_0px_0px_#000]">
                        🔒 Kunci Kembali (Final)
                    </button>
                </form>
            @endif

            <a href="{{ $rekapUrl }}"
               class="px-3 py-1.5 bg-[#FFD43B] hover:bg-amber-300 text-black border-2 border-black rounded font-black shadow-[2px_2px_0px_0px_#000]">
                📊 Arsip Rekap &amp; Snapshot &rarr;
            </a>
        </div>
    </div>
@endif
