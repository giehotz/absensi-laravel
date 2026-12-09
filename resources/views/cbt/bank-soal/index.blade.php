@extends('layouts.cbt')

@section('title', 'Bank Soal CBT')
@section('heading', 'Bank Soal CBT')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight">Bank Soal</h1>
            <p class="text-sm font-medium text-slate-600 mt-1">Kelola kumpulan butir soal 5 tipe untuk ujian CBT madrasah.</p>
        </div>
        @if($canCreate)
            <a href="{{ route('cbt.manage.bank-soal.create') }}"
               class="neo-btn bg-[#20C997] text-white px-4 py-2.5 text-sm">
                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                Buat Bank Soal
            </a>
        @endif
    </div>

    <form method="GET" action="{{ route('cbt.manage.bank-soal.index') }}"
          class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 grid grid-cols-1 md:grid-cols-4 gap-3">
        <div>
            <label class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Tahun / Semester</label>
            <select name="academic_year_id" class="neo-input w-full text-sm bg-white">
                <option value="">Semua tahun</option>
                @foreach($academicYears as $year)
                    <option value="{{ $year->id }}" @selected((int) $filters['academic_year_id'] === $year->id)>
                        {{ $year->name }} — {{ ucfirst($year->semester) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Mata Pelajaran</label>
            <select name="subject_id" class="neo-input w-full text-sm bg-white">
                <option value="">Semua mapel</option>
                @foreach($subjects as $subject)
                    <option value="{{ $subject->id }}" @selected((int) $filters['subject_id'] === $subject->id)>{{ $subject->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Pencarian</label>
            <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Kode bank / mapel / guru"
                   class="neo-input w-full text-sm">
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="neo-btn bg-[#5294FF] text-white px-4 py-2 text-sm flex-1">Terapkan</button>
            <a href="{{ route('cbt.manage.bank-soal.index') }}" class="neo-btn bg-white px-3 py-2 text-sm">Reset</a>
        </div>
    </form>

    <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-[#0F172A] text-white">
                    <tr class="text-left text-[11px] uppercase tracking-wider">
                        <th class="px-4 py-3 font-black">Kode / Mata Pelajaran</th>
                        <th class="px-4 py-3 font-black">Jenjang & Kelas</th>
                        <th class="px-4 py-3 font-black">Jenis Ujian</th>
                        <th class="px-4 py-3 font-black">Guru</th>
                        <th class="px-4 py-3 font-black text-center">Butir</th>
                        <th class="px-4 py-3 font-black text-center">Status</th>
                        <th class="px-4 py-3 font-black text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-slate-200">
                    @forelse($banks as $bank)
                        <tr class="hover:bg-[#FFFBEB] transition-colors align-top">
                            <td class="px-4 py-3">
                                <div class="font-black text-slate-900">{{ $bank->subject?->name ?? '-' }}</div>
                                <div class="text-[11px] font-bold text-slate-500 mt-0.5">{{ $bank->bank_code }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="neo-badge bg-[#D0EBFF] text-blue-950">{{ $bank->level }}</span>
                                <div class="flex flex-wrap gap-1 mt-1.5">
                                    @forelse($bank->target_class_ids ?? [] as $classId)
                                        @if(isset($classMap[$classId]))
                                            <span class="px-1.5 py-0.5 border border-black rounded bg-slate-100 text-slate-900 text-[11px] font-bold">{{ $classMap[$classId] }}</span>
                                        @endif
                                    @empty
                                        <span class="text-xs font-semibold text-slate-500">Belum ada kelas</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-xs font-bold text-slate-700">{{ $bank->ujianJenis?->nama_jenis ?? '-' }}</div>
                                <div class="text-[11px] font-semibold text-slate-500">{{ $bank->academicYear?->name ?? '-' }} · {{ ucfirst($bank->academicYear?->semester ?? '-') }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs font-semibold text-slate-700">{{ $bank->teacher?->user?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-center">
                                <div class="font-black text-slate-900">{{ $bank->pg_total + $bank->kompleks_total + $bank->jodohkan_total + $bank->isian_total + $bank->esai_total }}</div>
                                <div class="text-[10px] font-semibold text-slate-500">PG {{ $bank->pg_total }} · K {{ $bank->kompleks_total }} · J {{ $bank->jodohkan_total }} · I {{ $bank->isian_total }} · E {{ $bank->esai_total }}</div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if($bank->is_questions_ready)
                                    <span class="neo-badge bg-[#D3F9D8] text-emerald-950">Siap</span>
                                @else
                                    <span class="neo-badge bg-[#FFF3BF] text-amber-950">Draft</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('cbt.manage.bank-soal.show', $bank) }}"
                                       class="neo-btn bg-[#5294FF] text-white px-3 py-1.5 text-xs whitespace-nowrap">Kelola</a>
                                    @can('update', $bank)
                                        <a href="{{ route('cbt.manage.bank-soal.edit', $bank) }}"
                                           class="neo-btn bg-white px-3 py-1.5 text-xs whitespace-nowrap">Edit</a>
                                        <form action="{{ route('cbt.manage.bank-soal.destroy', $bank) }}" method="POST"
                                              data-confirm="Hapus bank soal {{ $bank->bank_code }} beserta seluruh soal dan medianya?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="neo-btn bg-[#FF6B6B] text-white px-3 py-1.5 text-xs whitespace-nowrap">Hapus</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center">
                                <div class="text-sm font-bold text-slate-600">Belum ada bank soal.</div>
                                <div class="text-xs font-medium text-slate-500 mt-1">Mulai dengan membuat bank soal baru untuk mata pelajaran Anda.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $banks->links() }}</div>
</div>
@endsection
