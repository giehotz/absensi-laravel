@extends('layouts.admin')

@section('title', 'Daftar Siswa Kelas ' . $class->name)
@section('page-title', 'Rombel: ' . $class->name)

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Back Action -->
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.classes.index') }}" class="neo-btn bg-white hover:bg-slate-100 text-black px-3.5 py-2 text-xs uppercase flex items-center gap-2 cursor-pointer font-heading">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Daftar Kelas</span>
        </a>

        <div class="flex items-center gap-2">
            <span class="neo-badge bg-[#E7F5FF] text-blue-900 font-mono text-xs">
                T.A: {{ $class->academicYear->name ?? '-' }} ({{ ucfirst($class->academicYear->semester ?? '') }})
            </span>
        </div>
    </div>

    <!-- Class Header & Info Banner -->
    <div class="bg-[#FFF9DB] neo-box-lg p-6 sm:p-7 relative overflow-hidden flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
        <div class="space-y-2 z-10">
            <div class="flex items-center gap-2">
                <span class="neo-badge bg-[#5294FF] text-white">{{ $class->level }}</span>
                <span class="text-xs font-mono font-bold bg-white px-2 py-0.5 border border-black text-black">
                    Wali Kelas: {{ $class->homeroomTeacher->user->name ?? 'Belum Ditentukan' }}
                </span>
            </div>
            <h1 class="font-heading text-2xl sm:text-3xl font-black text-black tracking-tight">
                {{ $class->name }}
            </h1>
            <p class="text-xs font-semibold text-slate-700 max-w-xl">
                Daftar siswa resmi terdaftar pada rombel ini. Anda dapat menginput siswa satu-per-satu atau mengimpor data sekaligus dari Excel.
            </p>
        </div>

        <!-- Quick Statistics Badges -->
        <div class="flex flex-wrap gap-3 z-10">
            <div class="bg-white text-black neo-box px-4 py-2.5 text-center min-w-[90px]">
                <div class="text-[10px] uppercase font-bold text-slate-500">Total Siswa</div>
                <div class="text-xl font-heading font-black text-black">{{ $studentsTotal }}</div>
            </div>
            <div class="bg-[#D0EBFF] text-blue-950 neo-box px-3.5 py-2.5 text-center min-w-[75px]">
                <div class="text-[10px] uppercase font-bold text-blue-800">Laki-laki</div>
                <div class="text-xl font-heading font-black text-blue-950">{{ $maleCount }}</div>
            </div>
            <div class="bg-[#FCC2D7] text-rose-950 neo-box px-3.5 py-2.5 text-center min-w-[75px]">
                <div class="text-[10px] uppercase font-bold text-rose-800">Perempuan</div>
                <div class="text-xl font-heading font-black text-rose-950">{{ $femaleCount }}</div>
            </div>
        </div>
    </div>

    <!-- Action Bar & Controls -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white neo-box p-4">
        <div class="flex items-center gap-2">
            <span class="text-sm font-bold text-black font-heading flex items-center gap-1.5">
                <span>👥</span> Daftar Anggota Rombel
            </span>
            <span class="neo-badge bg-slate-100 text-black text-[10px] font-mono">
                {{ $students->count() }} Data
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Unduh Template Excel -->
            <a href="{{ route('admin.classes.students.template', $class) }}" class="neo-btn bg-[#FFF9DB] hover:bg-[#ffec99] text-black px-3.5 py-2 text-xs uppercase flex items-center gap-1.5 cursor-pointer font-heading" title="Unduh Template Excel Khusus Kelas Ini">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Unduh Template</span>
            </a>

            <!-- Upload Excel Siswa -->
            <button onclick="openModal('importStudentModal')" class="neo-btn bg-[#FFD43B] hover:bg-[#fcc419] text-black px-3.5 py-2 text-xs uppercase flex items-center gap-1.5 cursor-pointer font-heading">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                </svg>
                <span>Upload Excel</span>
            </button>

            <!-- Shortcut Pindah Siswa -->
            <a href="{{ route('admin.classes.transfer', ['from_class_id' => $class->id]) }}" class="neo-btn bg-[#E7F5FF] hover:bg-[#d0ebff] text-blue-950 px-3.5 py-2 text-xs uppercase flex items-center gap-1.5 cursor-pointer font-heading" title="Pindahkan Siswa dari Kelas Ini ke Kelas Lain">
                <span>⇄</span>
                <span>Pindah Siswa</span>
            </a>

            <!-- Tambah Siswa Manual -->
            <button onclick="openModal('createStudentModal')" class="neo-btn bg-[#20C997] hover:bg-[#12b886] text-black px-4 py-2 text-xs uppercase flex items-center gap-1.5 cursor-pointer font-heading">
                <span>+</span> Tambah Siswa Manual
            </button>
        </div>
    </div>

    <!-- Student Table -->
    <div class="bg-white neo-box overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
            <table class="no-responsive-table w-full text-left text-sm">
                <thead class="bg-[#FFF9DB] border-b-2 border-black text-xs font-black uppercase tracking-wider">
                    <tr>
                        <th class="p-3.5 border-r border-black">No</th>
                        <th class="p-3.5 border-r border-black">NIS / NISN</th>
                        <th class="p-3.5 border-r border-black">
                            <div class="flex items-center gap-1.5">
                                <span>Nama Siswa & Email Akun</span>
                                <span class="text-[9px] bg-black text-[#FFD43B] px-1.5 py-0.5 rounded font-mono font-bold tracking-wider inline-flex items-center gap-0.5" title="Diurutkan A-Z">
                                    <span>A-Z</span>
                                    <span>↓</span>
                                </span>
                            </div>
                        </th>
                        <th class="p-3.5 border-r border-black text-center">L/P</th>
                        <th class="p-3.5 border-r border-black">No. Kontak</th>
                        <th class="p-3.5 border-r border-black">QR Identifier</th>
                        <th class="p-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-black">
                    @forelse($students as $index => $student)
                    <tr class="hover:bg-slate-50 font-medium">
                        <td class="p-3.5 font-bold text-center border-r border-black tabular-nums">
                            {{ $loop->iteration }}
                        </td>
                        <td class="p-3.5 border-r border-black font-mono text-xs tabular-nums">
                            <span class="font-bold text-black">{{ $student->nis }}</span>
                            @if($student->nisn)
                                <span class="text-slate-400 block text-[11px]">{{ $student->nisn }}</span>
                            @endif
                        </td>
                        <td class="p-3.5 border-r border-black">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 border-2 border-black overflow-hidden shrink-0 bg-slate-100 flex items-center justify-center font-bold text-xs shadow-[1px_1px_0px_0px_#000]">
                                    @if($student->photo)
                                        <img src="{{ $student->photo_url }}" alt="{{ $student->user->name ?? 'Siswa' }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-slate-500 font-mono text-[10px]">{{ strtoupper(substr($student->user->name ?? 'S', 0, 2)) }}</span>
                                    @endif
                                </div>
                                <div>
                                    <div class="font-bold text-black">{{ $student->user->name ?? '-' }}</div>
                                    <div class="text-xs text-slate-500 font-mono">{{ $student->user->email ?? '-' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="p-3.5 border-r border-black text-center">
                            @if($student->gender === 'L')
                                <span class="neo-badge bg-[#D0EBFF] text-blue-900 text-[10px]">Laki-laki</span>
                            @else
                                <span class="neo-badge bg-[#FCC2D7] text-rose-900 text-[10px]">Perempuan</span>
                            @endif
                        </td>
                        <td class="p-3.5 border-r border-black font-mono text-xs tabular-nums">
                            {{ $student->phone ?? '-' }}
                        </td>
                        <td class="p-3.5 border-r border-black">
                            <div class="flex items-center gap-2.5">
                                <button type="button" 
                                        onclick="previewCardBack({{ json_encode([
                                            'id' => $student->id,
                                            'name' => $student->user->name ?? '-',
                                            'nis' => $student->nis,
                                            'class' => $class->name,
                                            'qr' => $student->qr_code_identifier,
                                            'qr_image' => $student->back_qr_data_uri,
                                            'card_url' => route('admin.students.card.single', $student),
                                        ]) }})" 
                                        class="p-1 bg-white border-2 border-black rounded shadow-[1.5px_1.5px_0px_#000] hover:bg-[#FFF9DB] shrink-0 cursor-pointer transition-transform hover:scale-105"
                                        title="Klik untuk melihat pratinjau QR kartu belakang">
                                    <img src="{{ $student->back_qr_data_uri }}" alt="QR {{ $student->nis }}" class="w-8 h-8 object-contain">
                                </button>
                                <div>
                                    <button type="button" 
                                            onclick="previewCardBack({{ json_encode([
                                                'id' => $student->id,
                                                'name' => $student->user->name ?? '-',
                                                'nis' => $student->nis,
                                                'class' => $class->name,
                                                'qr' => $student->qr_code_identifier,
                                                'qr_image' => $student->back_qr_data_uri,
                                                'card_url' => route('admin.students.card.single', $student),
                                            ]) }})"
                                            class="font-mono font-bold text-xs text-black block hover:underline text-left cursor-pointer">
                                        {{ $student->qr_code_identifier }}
                                    </button>
                                    <span class="text-[10px] text-slate-500 font-semibold flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block"></span> Siap Scan
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td class="p-3.5 text-center">
                            <form action="{{ route('admin.students.destroy', $student) }}" method="POST" onsubmit="return confirm('Hapus siswa {{ $student->user->name ?? '' }} dari kelas dan sistem?')">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="redirect_to" value="{{ route('admin.classes.students', $class) }}">
                                <button type="submit" class="neo-btn bg-[#FF6B6B] hover:bg-[#ff5252] text-white px-2.5 py-1 text-xs cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="p-8 text-center text-slate-500 font-semibold space-y-2">
                            <div class="text-3xl">📭</div>
                            <div class="font-bold text-black">Belum ada siswa di kelas {{ $class->name }}</div>
                            <div class="text-xs text-slate-500">Silakan tambahkan siswa manual atau upload template file Excel.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Compact Card-Stack (< md) -->
        <div class="md:hidden p-3 space-y-3" id="classStudentsMobileList">
            @forelse($students as $index => $student)
                @php
                    $studentName = $student->user->name ?? '-';
                    $studentEmail = $student->user->email ?? '-';
                    $cardBackPayload = [
                        'id' => $student->id,
                        'name' => $studentName,
                        'nis' => $student->nis,
                        'class' => $class->name,
                        'qr' => $student->qr_code_identifier,
                        'qr_image' => $student->back_qr_data_uri,
                        'card_url' => route('admin.students.card.single', $student),
                    ];
                @endphp

                <x-ui.mobile-card>
                    <x-slot:header>
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                <div class="w-10 h-10 rounded-lg border-2 border-black bg-slate-100 inline-flex items-center justify-center font-extrabold text-sm shrink-0 overflow-hidden shadow-[1.5px_1.5px_0px_#000]">
                                    @if($student->photo)
                                        <img src="{{ $student->photo_url }}" alt="{{ $studentName }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-slate-700 font-mono leading-none">{{ strtoupper(substr($studentName, 0, 2)) }}</span>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="font-extrabold text-sm text-slate-900 leading-tight truncate">
                                        {{ $studentName }}
                                    </div>
                                    <div class="text-xs text-slate-600 truncate mt-0.5 font-mono">
                                        {{ $studentEmail }}
                                    </div>
                                </div>
                            </div>

                            <span class="px-2 py-0.5 rounded border border-black font-extrabold text-[11px] leading-tight shrink-0 {{ $student->gender === 'L' ? 'bg-[#D0EBFF] text-blue-950' : 'bg-[#FCC2D7] text-rose-950' }}">
                                {{ $student->gender === 'L' ? 'L' : 'P' }}
                            </span>
                        </div>
                    </x-slot:header>

                    <x-slot:meta>
                        <div class="min-w-0">
                            <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">NIS / NISN &amp; Kontak</div>
                            <div class="font-mono text-xs font-bold text-slate-900 tabular-nums mt-0.5 truncate">{{ $student->nis }}</div>
                            @if($student->nisn)
                                <div class="text-[11px] text-slate-600 font-mono tabular-nums truncate">NISN: {{ $student->nisn }}</div>
                            @endif
                            <div class="text-[11px] text-slate-600 font-mono tabular-nums truncate">Telp: {{ $student->phone ?? '-' }}</div>
                        </div>

                        <div class="min-w-0">
                            <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">QR PRESENSI</div>
                            <div class="flex items-center gap-2 mt-0.5 min-w-0">
                                <button type="button"
                                        onclick="previewCardBack({{ json_encode($cardBackPayload) }})"
                                        class="p-0.5 bg-white border border-black rounded shrink-0 cursor-pointer hover:bg-[#FFF9DB]"
                                        title="Klik untuk melihat pratinjau QR kartu belakang"
                                        aria-label="Pratinjau QR {{ $studentName }}">
                                    <img src="{{ $student->back_qr_data_uri }}" alt="QR {{ $student->nis }}" class="w-7 h-7 object-contain block">
                                </button>
                                <div class="min-w-0 flex-1">
                                    <div class="text-[11px] text-emerald-700 font-semibold flex items-center gap-1 leading-tight">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 inline-block shrink-0"></span>
                                        <span>Siap Scan</span>
                                    </div>
                                    <div class="font-mono text-[11px] font-bold text-slate-800 truncate">{{ $student->qr_code_identifier }}</div>
                                </div>
                            </div>
                        </div>
                    </x-slot:meta>

                    <x-slot:actions>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button"
                                    onclick="previewCardBack({{ json_encode($cardBackPayload) }})"
                                    class="w-full min-h-[44px] px-2.5 py-2 rounded-lg bg-white border border-slate-300 text-slate-800 hover:bg-slate-100 font-bold text-xs inline-flex items-center justify-center gap-1.5 cursor-pointer"
                                    title="Lihat Pratinjau Kartu QR">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                </svg>
                                <span>Kartu QR</span>
                            </button>

                            <form action="{{ route('admin.students.destroy', $student) }}"
                                  method="POST"
                                  onsubmit="return confirm('Hapus siswa {{ $student->user->name ?? '' }} dari kelas dan sistem?')">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="redirect_to" value="{{ route('admin.classes.students', $class) }}">
                                <button type="submit"
                                        class="w-full min-h-[44px] px-2.5 py-2 rounded-lg bg-rose-50 border border-rose-300 text-rose-700 hover:bg-rose-100 font-bold text-xs inline-flex items-center justify-center gap-1.5 cursor-pointer"
                                        title="Hapus Siswa">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </div>
                    </x-slot:actions>
                </x-ui.mobile-card>
            @empty
                <div class="p-6 text-center text-slate-500 font-semibold space-y-2 bg-slate-50 border-2 border-dashed border-slate-300 rounded-xl">
                    <div class="text-3xl">📭</div>
                    <div class="font-bold text-black">Belum ada siswa di kelas {{ $class->name }}</div>
                    <div class="text-xs text-slate-500">Silakan tambahkan siswa manual atau upload template file Excel.</div>
                </div>
            @endforelse
        </div>


    </div>
</div>

<!-- Modal Tambah Siswa Manual -->
<div id="createStudentModal" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white neo-box-lg max-w-lg w-full p-6 space-y-5 relative max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b-2 border-black pb-3">
            <div>
                <h3 class="font-heading font-black text-lg text-black flex items-center gap-2">
                    <span>➕</span> Tambah Siswa ke Kelas {{ $class->name }}
                </h3>
                <p class="text-xs font-semibold text-slate-600 mt-0.5">
                    Data siswa dan QR Code absensi akan dibuat otomatis.
                </p>
            </div>
            <button onclick="closeModal('createStudentModal')" class="text-black font-black text-xl hover:opacity-75 cursor-pointer">✕</button>
        </div>

        <form action="{{ route('admin.students.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <input type="hidden" name="school_class_id" value="{{ $class->id }}">
            <input type="hidden" name="redirect_to" value="{{ route('admin.classes.students', $class) }}">

            <div>
                <label class="block font-heading font-bold text-xs text-black mb-1">Nama Lengkap Siswa *</label>
                <input type="text" name="name" required placeholder="Contoh: Muhammad Rizki" class="w-full px-3 py-2 neo-input text-sm bg-slate-50">
            </div>

            <div>
                <label class="block font-heading font-bold text-xs text-black mb-1">Foto Siswa (Opsional)</label>
                <div class="flex items-center gap-3">
                    <div class="w-12 h-14 border-2 border-black bg-slate-100 flex items-center justify-center overflow-hidden shrink-0 shadow-[2px_2px_0px_0px_#000]">
                        <span id="class_student_photo_placeholder" class="text-[9px] text-slate-400 font-bold uppercase">3×4</span>
                        <img id="class_student_photo_preview" src="" alt="Preview" class="w-full h-full object-cover hidden">
                    </div>
                    <div class="flex-1">
                        <input type="file" name="photo" id="class_student_photo_input" accept="image/jpeg,image/png,image/jpg,image/webp" class="w-full text-xs file:mr-3 file:py-1.5 file:px-3 file:border-2 file:border-black file:text-xs file:font-heading file:font-bold file:bg-[#FFD43B] file:text-black hover:file:bg-[#fcc419] cursor-pointer" onchange="previewClassStudentImage(this)">
                        <span class="text-[10px] text-slate-500 font-semibold block mt-0.5">Format: JPG, PNG, WEBP. Maks 2MB.</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-heading font-bold text-xs text-black mb-1">NIS (Nomor Induk Siswa) *</label>
                    <input type="text" name="nis" required placeholder="Contoh: 10291" class="w-full px-3 py-2 neo-input text-sm bg-slate-50 font-mono">
                </div>
                <div>
                    <label class="block font-heading font-bold text-xs text-black mb-1">NISN (Opsional)</label>
                    <input type="text" name="nisn" placeholder="0081234567" class="w-full px-3 py-2 neo-input text-sm bg-slate-50 font-mono">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-heading font-bold text-xs text-black mb-1">Jenis Kelamin *</label>
                    <select name="gender" required class="w-full px-3 py-2 neo-input text-sm bg-slate-50 font-medium">
                        <option value="L">Laki-laki (L)</option>
                        <option value="P">Perempuan (P)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-heading font-bold text-xs text-black mb-1">Tanggal Lahir</label>
                    <input type="date" name="birth_date" class="w-full px-3 py-2 neo-input text-sm bg-slate-50 font-medium">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-heading font-bold text-xs text-black mb-1">No. WhatsApp / HP</label>
                    <input type="text" name="phone" placeholder="08..." class="w-full px-3 py-2 neo-input text-sm bg-slate-50 font-mono">
                </div>
                <div>
                    <label class="block font-heading font-bold text-xs text-black mb-1">Email Akun (Opsional)</label>
                    <input type="email" name="email" placeholder="Otomatis jika kosong" class="w-full px-3 py-2 neo-input text-sm bg-slate-50">
                </div>
            </div>

            <div class="pt-3 border-t-2 border-slate-200 flex items-center justify-end gap-3">
                <button type="button" onclick="closeModal('createStudentModal')" class="neo-btn bg-white text-black px-4 py-2 text-xs cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="neo-btn bg-[#20C997] hover:bg-[#12b886] text-black px-5 py-2 text-xs font-heading cursor-pointer">
                    Simpan Data Siswa
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Upload Excel Siswa -->
<div id="importStudentModal" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white neo-box-lg max-w-lg w-full p-6 space-y-5 relative">
        <div class="flex items-center justify-between border-b-2 border-black pb-3">
            <h3 class="font-heading font-black text-lg text-black flex items-center gap-2">
                <span>📑</span> Import Siswa ke Kelas {{ $class->name }}
            </h3>
            <button onclick="closeModal('importStudentModal')" class="text-black font-black text-xl hover:opacity-75 cursor-pointer">✕</button>
        </div>

        <div class="bg-[#E7F5FF] border-2 border-black p-3.5 text-xs text-blue-950 space-y-1.5 font-medium shadow-[2px_2px_0px_#000]">
            <div class="font-bold flex items-center gap-1.5 font-heading">
                <span>💡</span> Petunjuk Pengisian File:
            </div>
            <ul class="list-disc list-inside space-y-0.5 text-slate-700 pl-1">
                <li>Gunakan template resmi 24 kolom standar (No, NIS, NISN, Nama, JK, Tgl Lahir, dsb).</li>
                <li>Kolom <b>NAMA</b> dan <b>NIS</b> wajib terisi pada setiap baris data.</li>
                <li>Jika kolom <b>Password</b> kosong, sistem akan otomatis menggunakan NIS sebagai kata sandi.</li>
                <li>Format file yang didukung: <b>.xlsx, .xls, .csv</b> (Maksimal 5MB).</li>
            </ul>
            <div class="pt-1">
                <a href="{{ route('admin.classes.students.template', $class) }}" class="inline-flex items-center gap-1.5 text-blue-700 font-bold underline hover:text-blue-900">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    Unduh file template siswa {{ $class->name }} (.xlsx)
                </a>
            </div>
        </div>

        <form action="{{ route('admin.classes.students.import', $class) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="block font-heading font-bold text-xs text-black mb-1.5">Pilih File Excel / CSV *</label>
                <div class="border-2 border-dashed border-black rounded-lg p-5 bg-slate-50 text-center hover:bg-slate-100 transition-all cursor-pointer relative">
                    <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="absolute inset-0 opacity-0 cursor-pointer w-full h-full" onchange="document.getElementById('fileNameDisplay').textContent = this.files[0] ? this.files[0].name : 'Belum ada file dipilih'">
                    <div class="space-y-1.5 pointer-events-none">
                        <div class="text-3xl">📊</div>
                        <div class="text-xs font-bold text-black font-heading">Tarik & Lepas File ke Sini atau Klik untuk Memilih</div>
                        <div id="fileNameDisplay" class="text-[11px] font-mono text-slate-500 font-semibold truncate max-w-xs mx-auto">
                            Format .xlsx, .xls, .csv (Maks 5MB)
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-[#FFF9DB] border-2 border-black p-3 flex items-start gap-2.5">
                <input type="checkbox" name="upsert" id="class_student_upsert_check" value="1" checked class="mt-0.5 border-2 border-black text-black focus:ring-0 cursor-pointer">
                <label for="class_student_upsert_check" class="text-xs font-semibold text-black cursor-pointer leading-tight">
                    <span class="font-bold block">Perbarui data jika NIS sudah terdaftar (Upsert)</span>
                    <span class="text-[11px] text-slate-600 block mt-0.5">Jika dicentang, siswa dengan NIS yang sama akan diperbarui biodatanya, bukan dilewati.</span>
                </label>
            </div>

            <div class="pt-3 border-t-2 border-slate-200 flex items-center justify-end gap-3">
                <button type="button" onclick="closeModal('importStudentModal')" class="neo-btn bg-white text-black px-4 py-2 text-xs cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="neo-btn bg-[#FFD43B] hover:bg-[#fcc419] text-black px-5 py-2 text-xs font-heading flex items-center gap-1.5 cursor-pointer shadow-[2px_2px_0px_#000]">
                    <span>🚀</span> Upload & Proses Data Siswa
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Preview Kartu QR Siswa (Sisi Belakang Kartu Pelajar) -->
<div id="qrPreviewModal" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white neo-box-lg max-w-md w-full p-5 space-y-4 text-center relative max-h-[95vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b-2 border-black pb-2.5">
            <span class="neo-badge bg-[#FFD43B] text-black flex items-center gap-1.5">
                <span>🪪</span> SISI BELAKANG KARTU • SCAN PRESENSI
            </span>
            <button onclick="closeModal('qrPreviewModal')" class="text-black font-black text-xl hover:opacity-75 cursor-pointer">✕</button>
        </div>

        <!-- Kartu Sisi Belakang Format Resmi Studio Kartu (8.7 x 5.4 cm) -->
        <div class="flex justify-center my-2">
            <div class="student-card-side card-back bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] overflow-hidden text-left relative select-none"
                 style="width: 8.7cm; max-width: 100%; height: 5.4cm; box-sizing: border-box;">
                <div class="p-3.5 flex items-center justify-between gap-3 h-full">
                    <!-- Sisi Kiri: Biodata Singkat & Petunjuk -->
                    <div class="flex-1 min-w-0 space-y-1 leading-tight flex flex-col justify-between h-full">
                        <div>
                            <div id="qr_preview_name" class="font-heading font-black text-xs uppercase text-black border-b-2 border-black pb-1 truncate">
                                Nama Siswa
                            </div>
                            <div class="text-[9px] font-mono font-bold text-slate-700 mt-1 flex items-center gap-1.5">
                                <span>NIS: <strong id="qr_preview_nis" class="text-black">-</strong></span>
                                <span>•</span>
                                <span id="qr_preview_class" class="text-slate-600">Kelas -</span>
                            </div>
                            <div class="bg-amber-50 border border-black p-1.5 rounded text-[8px] leading-relaxed text-slate-800 mt-1.5">
                                {{ $cardSetting->resolved_card_back_instructions }}
                            </div>
                        </div>

                        @if($cardSetting->card_show_signature && !empty($cardSetting->card_principal_name))
                            <div class="pt-1 text-[7.5px] leading-tight text-right font-medium">
                                <div>Mengetahui, Kepala Madrasah</div>
                                @if($cardSetting->card_signature_url)
                                    <div class="h-6 flex justify-end items-center my-0.5">
                                        <img src="{{ $cardSetting->card_signature_url }}" alt="TTD" class="h-full object-contain">
                                    </div>
                                @else
                                    <div class="h-2"></div>
                                @endif
                                <div class="font-bold underline text-black">{{ $cardSetting->card_principal_name }}</div>
                                <div class="text-[6.5px] font-mono">NIP. {{ $cardSetting->card_principal_nip ?? '-' }}</div>
                            </div>
                        @else
                            <div class="text-[7.5px] font-mono text-slate-500 font-semibold uppercase">
                                {{ $cardSetting->resolved_card_school_name }}
                            </div>
                        @endif
                    </div>

                    <!-- Sisi Kanan: Real QR Code Presensi Besar & Token -->
                    <div class="flex flex-col items-center justify-center shrink-0">
                        <div class="bg-white p-1 border-2 border-black rounded shadow-[2px_2px_0px_#000]">
                            <img id="qr_preview_image" 
                                 src="" 
                                 alt="QR Presensi Masuk" 
                                 class="w-[28mm] h-[28mm] object-contain">
                        </div>
                        <div id="qr_preview_code" class="mt-1 bg-amber-100 border border-black px-1.5 py-0.5 rounded text-[8px] font-mono font-black text-black">
                            -
                        </div>
                        <span class="text-[7px] font-black uppercase text-black tracking-wider mt-0.5">
                            SCAN PRESENSI MASUK
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between pt-2 border-t border-slate-200">
            <a href="{{ route('admin.students.cards', ['class_id' => $class->id]) }}" class="text-xs font-bold text-blue-700 hover:underline flex items-center gap-1">
                <span>🪪</span> Studio Kartu
            </a>
            <div class="flex items-center gap-2">
                <a id="qr_print_single_btn" href="#" target="_blank" class="neo-btn bg-[#20C997] hover:bg-[#12b886] text-black px-4 py-2 text-xs font-heading font-bold flex items-center gap-1.5 cursor-pointer shadow-[2px_2px_0px_0px_#000]">
                    <span>🖨️</span> Cetak Kartu Siswa
                </a>
                <button onclick="closeModal('qrPreviewModal')" class="neo-btn bg-white text-black px-4 py-2 text-xs cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function previewClassStudentImage(input) {
        const previewImg = document.getElementById('class_student_photo_preview');
        const placeholder = document.getElementById('class_student_photo_placeholder');
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                previewImg.classList.remove('hidden');
                if (placeholder) placeholder.classList.add('hidden');
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function previewCardBack(data) {
        document.getElementById('qr_preview_name').innerText = data.name;
        document.getElementById('qr_preview_nis').innerText = data.nis;
        document.getElementById('qr_preview_class').innerText = data.class;
        document.getElementById('qr_preview_code').innerText = data.qr;
        document.getElementById('qr_preview_image').src = data.qr_image || '';
        document.getElementById('qr_print_single_btn').href = data.card_url || '#';
        openModal('qrPreviewModal');
    }

    function previewQr(data) {
        previewCardBack(data);
    }
</script>
@endpush

@endsection
