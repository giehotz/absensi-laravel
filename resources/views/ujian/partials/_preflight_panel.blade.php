@if(! empty($preflight['has_periode']))
    <section aria-labelledby="preflight-heading"
             class="bg-white border-3 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-4 sm:p-5 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b-2 border-black pb-3">
            <div>
                <h2 id="preflight-heading" class="font-heading font-black text-sm sm:text-base text-black flex items-center gap-2">
                    <span>{{ $preflight['is_ready'] ? '✅' : '🩺' }}</span>
                    <span>Checklist Kesiapan Ujian &amp; CBT ({{ $preflight['periode']->nama_periode ?? 'Periode Aktif' }})</span>
                </h2>
                <p class="text-[11px] font-semibold text-slate-600 mt-0.5">
                    Deteksi otomatis prasyarat jadwal, bank soal, ruang/sesi peserta, dan pengawas sebelum hari-H.
                </p>
            </div>
            <span class="px-2.5 py-1 rounded border-2 border-black text-[11px] font-black uppercase self-start sm:self-center {{ $preflight['is_ready'] ? 'bg-[#D3F9D8] text-emerald-950' : 'bg-[#FFF3BF] text-amber-950' }}">
                {{ $preflight['is_ready'] ? 'Siap Dilaksanakan' : $preflight['issue_count'].' Perlu Tindak Lanjut' }}
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
            @foreach($preflight['checks'] as $chk)
                <div class="p-3 rounded-lg border-2 border-black flex items-center justify-between gap-3 {{ $chk['ok'] ? 'bg-emerald-50/70' : 'bg-amber-50' }}">
                    <div class="min-w-0">
                        <div class="text-xs font-black text-black flex items-center gap-1.5">
                            <span>{{ $chk['ok'] ? '✔' : '⚠' }}</span>
                            <span class="truncate">{{ $chk['label'] }}</span>
                        </div>
                        <p class="text-[11px] font-semibold mt-0.5 {{ $chk['ok'] ? 'text-emerald-900' : 'text-amber-950' }}">
                            {{ $chk['ok'] ? $chk['ok_text'] : $chk['fail_text'] }}
                        </p>
                    </div>
                    @if(! $chk['ok'])
                        <a href="{{ $chk['action_url'] }}"
                           class="px-2.5 py-1.5 bg-[#FFD43B] hover:bg-amber-300 text-black text-[11px] font-black rounded border-2 border-black shrink-0 shadow-[2px_2px_0px_0px_#000]">
                            {{ $chk['action_label'] }} &rarr;
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif
