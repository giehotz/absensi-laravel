@extends('layouts.cbt')
@section('title', 'Jadwal CBT')
@section('heading', 'Jadwal CBT')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight">Jadwal Ujian CBT</h1>
            <p class="text-sm font-medium text-slate-600 mt-1">Atur jadwal pelaksanaan, durasi, acak soal/opsi, dan pengamanan sesi CBT.</p>
        </div>
        @if($canManage)
            <a href="{{ route('cbt.manage.jadwal.create') }}" class="neo-btn bg-[#20C997] text-black px-4 py-2.5 text-sm font-black">
                + Tambah Jadwal CBT
            </a>
        @endif
    </div>

    <form method="GET" action="{{ route('cbt.manage.jadwal.index') }}" class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 grid grid-cols-1 md:grid-cols-3 gap-3">
        <div>
            <label for="academic_year_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Tahun Pelajaran</label>
            <select id="academic_year_id" name="academic_year_id" class="neo-input w-full text-sm bg-white">
                <option value="">Semua Tahun</option>
                @foreach($academicYears as $yr)
                    <option value="{{ $yr->id }}" @selected((string) $selectedYearId === (string) $yr->id)>
                        {{ $yr->name }} — {{ ucfirst($yr->semester) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="ujian_periode_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Periode Ujian</label>
            <select id="ujian_periode_id" name="ujian_periode_id" class="neo-input w-full text-sm bg-white">
                <option value="">Semua Periode</option>
                @foreach($periodes as $p)
                    <option value="{{ $p->id }}" @selected((int) request('ujian_periode_id') === (int) $p->id)>{{ $p->nama_periode }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="neo-btn bg-[#5294FF] text-white px-4 py-2 text-sm flex-1">Filter</button>
            <a href="{{ route('cbt.manage.jadwal.index') }}" class="neo-btn bg-white px-3 py-2 text-sm">Reset</a>
        </div>
    </form>

    <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="bg-[#0F172A] text-white uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3 text-left">Bank Soal &amp; Mapel</th>
                        <th class="px-4 py-3 text-left">Jenis / Periode</th>
                        <th class="px-4 py-3 text-left">Waktu Pelaksanaan</th>
                        <th class="px-4 py-3 text-center">Durasi / Jam Ke</th>
                        <th class="px-4 py-3 text-center">Opsi Keamanan</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        @if($canManage)
                            <th class="px-4 py-3 text-center">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-black/10">
                    @forelse($schedules as $sch)
                        <tr class="hover:bg-[#FFF9DB]/50">
                            <td class="px-4 py-3">
                                <div class="font-black text-black text-sm">{{ $sch->questionBank?->subject?->name ?? '-' }}</div>
                                <div class="font-mono text-[11px] text-slate-600">{{ $sch->questionBank?->bank_code }} · {{ $sch->questionBank?->teacher?->user?->name ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-black">{{ $sch->ujianJenis?->nama_jenis ?? '-' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $sch->ujianPeriode?->nama_periode ?? 'Tanpa Periode' }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px]">
                                <div>Mulai: {{ $sch->start_date?->format('d/m/Y H:i') }}</div>
                                <div>Akhir: {{ $sch->end_date?->format('d/m/Y H:i') }}</div>
                            </td>
                            <td class="px-4 py-3 text-center font-bold">
                                <div>{{ $sch->duration_minutes }} Menit</div>
                                <div class="text-[10px] text-slate-500">Min {{ $sch->min_finish_minutes }}m · Jam ke-{{ $sch->jam_ke }}</div>
                            </td>
                            <td class="px-4 py-3 text-center space-x-1">
                                @if($sch->require_token) <span class="neo-badge bg-[#FFF3BF] text-black">Token</span> @endif
                                @if($sch->reset_login_lock) <span class="neo-badge bg-[#FFE3E3] text-rose-900">Lock</span> @endif
                                @if($sch->shuffle_questions) <span class="neo-badge bg-[#E7F5FF] text-blue-900">Acak</span> @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="neo-badge {{ $sch->is_active ? 'bg-[#20C997] text-black' : 'bg-slate-200 text-slate-700' }}">
                                    {{ $sch->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            @if($canManage)
                                <td class="px-4 py-3 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <form method="POST" action="{{ route('cbt.manage.jadwal.toggle', $sch) }}">
                                            @csrf
                                            <button type="submit" class="px-2 py-1 border border-black rounded bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">
                                                {{ $sch->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        <a href="{{ route('cbt.manage.jadwal.edit', $sch) }}" class="px-2 py-1 border border-black rounded bg-[#FFD43B] font-bold">Edit</a>
                                        <form method="POST" action="{{ route('cbt.manage.jadwal.destroy', $sch) }}" onsubmit="return confirm('Hapus jadwal CBT ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 border border-black rounded bg-[#FF6B6B] text-white font-bold cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500 font-bold">Belum ada jadwal CBT.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($schedules->hasPages())
            <div class="p-4 border-t-2 border-black">{{ $schedules->links() }}</div>
        @endif
    </div>
</div>
@endsection
