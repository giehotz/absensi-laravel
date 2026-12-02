@extends('layouts.cbt')
@section('title', 'Token Ujian CBT')
@section('heading', 'Token Ujian CBT')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight">Token Ujian CBT</h1>
            <p class="text-sm font-medium text-slate-600 mt-1">Kelola token 6 huruf untuk autentikasi masuk peserta ujian CBT.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('cbt.manage.token.index') }}" class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-72">
            <label for="ujian_periode_id" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Periode Ujian</label>
            <select id="ujian_periode_id" name="ujian_periode_id" onchange="this.form.submit()" class="neo-input w-full text-sm bg-white">
                <option value="">Token Global (Tanpa Periode)</option>
                @foreach($periodes as $p)
                    <option value="{{ $p->id }}" @selected((int) $selectedPeriodeId === (int) $p->id)>
                        {{ $p->nama_periode }} {{ $p->is_active ? '(Aktif)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-[#FFF9DB] border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-6 space-y-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-black uppercase tracking-wider text-slate-700">Token Aktif Saat Ini</span>
                <span class="neo-badge {{ $token->is_auto ? 'bg-[#20C997] text-black' : 'bg-white text-black' }}">
                    {{ $token->is_auto ? "Auto {$token->interval_minutes} Menit" : 'Manual' }}
                </span>
            </div>

            <div class="bg-white border-2 border-black rounded-lg p-6 text-center shadow-[2px_2px_0px_0px_#000]">
                <div class="font-mono text-4xl sm:text-5xl font-black tracking-[0.35em] text-black select-all">
                    {{ $token->token }}
                </div>
                <div class="mt-3 text-xs font-semibold text-slate-500">
                    Diperbarui: {{ $token->refreshed_at?->format('d/m/Y H:i:s') ?? '-' }}
                </div>
            </div>

            @if($canManage)
                <form method="POST" action="{{ route('cbt.manage.token.generate') }}">
                    @csrf
                    <input type="hidden" name="ujian_periode_id" value="{{ $selectedPeriodeId }}">
                    <input type="hidden" name="action_type" value="regenerate">
                    <input type="hidden" name="is_auto" value="{{ $token->is_auto ? 1 : 0 }}">
                    <input type="hidden" name="interval_minutes" value="{{ $token->interval_minutes }}">
                    <button type="submit" class="neo-btn w-full bg-[#5294FF] text-white py-3 text-sm font-black">
                        🔄 Generate Token Baru Sekarang
                    </button>
                </form>
            @endif
        </div>

        @if($canManage)
            <div class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-6 space-y-4">
                <h2 class="font-heading font-black text-base text-black">Pengaturan Auto-Refresh Token</h2>
                <form method="POST" action="{{ route('cbt.manage.token.generate') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="ujian_periode_id" value="{{ $selectedPeriodeId }}">
                    <input type="hidden" name="action_type" value="settings">

                    <label class="flex items-center gap-3 p-3 border-2 border-black rounded-lg bg-slate-50 cursor-pointer">
                        <input type="checkbox" name="is_auto" value="1" @checked($token->is_auto) class="w-4 h-4">
                        <div>
                            <div class="text-xs font-black text-black">Aktifkan Auto-Refresh Berkala</div>
                            <div class="text-[11px] font-medium text-slate-600">Token otomatis diperbarui secara atomik saat interval terlewati.</div>
                        </div>
                    </label>

                    <div>
                        <label for="interval_minutes" class="block text-xs font-black mb-1">Interval Refresh (Menit)</label>
                        <input id="interval_minutes" type="number" name="interval_minutes" value="{{ $token->interval_minutes }}" min="1" max="180" class="neo-input w-full text-sm">
                    </div>

                    <button type="submit" class="neo-btn bg-[#20C997] text-black px-5 py-2.5 text-xs font-black">
                        💾 Simpan Pengaturan Token
                    </button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
