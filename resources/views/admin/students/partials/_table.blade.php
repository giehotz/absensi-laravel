    <!-- Table Card -->
    <div class="bg-white neo-box overflow-hidden">
        <!-- Table Toolbar -->
        <div class="p-3.5 border-b-2 border-black bg-[#FFF9DB]/40 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-black uppercase tracking-wider font-heading text-black flex items-center gap-1.5">
                    <span>📋</span> Tabel Siswa
                </span>
                <span class="neo-badge bg-white text-black text-[11px] font-mono font-bold">
                    {{ $students->total() }} Data
                </span>
                @if(!empty($search))
                    <span class="neo-badge bg-[#FFD43B] text-black text-[11px] font-bold flex items-center gap-1">
                        <span>🔍</span> "{{ Str::limit($search, 20) }}"
                        <a href="{{ route('admin.students.index', array_filter(['academic_year' => $selectedAcademicYear != ($activeYearName ?? '') ? $selectedAcademicYear : null, 'class_id' => $selectedClassId, 'per_page' => $perPage != '25' ? $perPage : null])) }}" class="ml-1 text-black hover:text-rose-700 font-black" title="Hapus pencarian">✕</a>
                    </span>
                @endif
            </div>

            <!-- Form Pencarian & Filter Jumlah Tampilan -->
            <form method="GET" action="{{ route('admin.students.index') }}" class="flex flex-wrap items-center gap-2 w-full md:w-auto">
                @if(!empty($selectedAcademicYear))
                    <input type="hidden" name="academic_year" value="{{ $selectedAcademicYear }}">
                @endif
                @if(!empty($selectedClassId))
                    <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
                @endif
                @if(!empty($currentTab) && $currentTab != 'semua')
                    <input type="hidden" name="tab" value="{{ $currentTab }}">
                @endif
                @if(!empty($auditFilter) && $auditFilter != 'all')
                    <input type="hidden" name="audit_filter" value="{{ $auditFilter }}">
                @endif

                <!-- Input Pencarian Siswa -->
                <div class="relative flex-1 sm:w-64">
                    <input type="text" 
                           name="search" 
                           id="studentTableSearch"
                           value="{{ $search ?? '' }}" 
                           placeholder="Cari siswa (Nama, NIS, QR)..." 
                           autocomplete="off"
                           class="w-full pl-8 pr-7 py-1.5 text-xs font-bold text-black bg-white border-2 border-black shadow-[2px_2px_0px_#000] focus:outline-none focus:ring-2 focus:ring-[#FFD43B]">
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    @if(!empty($search))
                        <a href="{{ route('admin.students.index', array_filter(['academic_year' => $selectedAcademicYear != ($activeYearName ?? '') ? $selectedAcademicYear : null, 'class_id' => $selectedClassId, 'per_page' => $perPage != '25' ? $perPage : null])) }}" 
                           class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-black font-black text-xs" 
                           title="Hapus Pencarian">✕</a>
                    @endif
                </div>

                <button type="submit" class="neo-btn bg-[#FFD43B] hover:bg-[#fcc419] text-black px-3 py-1.5 text-xs font-bold shadow-[2px_2px_0px_#000] cursor-pointer">
                    Cari
                </button>

                @if(!empty($search))
                    <a href="{{ route('admin.students.index', array_filter(['academic_year' => $selectedAcademicYear != ($activeYearName ?? '') ? $selectedAcademicYear : null, 'class_id' => $selectedClassId, 'per_page' => $perPage != '25' ? $perPage : null])) }}" 
                       class="neo-btn bg-slate-100 hover:bg-slate-200 text-black px-2.5 py-1.5 text-xs font-bold shadow-[2px_2px_0px_#000] cursor-pointer"
                       title="Reset Pencarian">
                        Reset
                    </a>
                @endif

                <!-- Filter Jumlah Tampilan (25, 50, 100, Semua) -->
                <div class="flex items-center gap-1 bg-white border-2 border-black px-2.5 py-1.5 shadow-[2px_2px_0px_#000]">
                    <span class="text-[10px] font-black uppercase text-slate-600 font-heading">Tampil:</span>
                    <select name="per_page" onchange="this.form.submit()" class="bg-transparent text-xs font-bold text-black focus:outline-none cursor-pointer">
                        <option value="25" {{ $perPage == '25' ? 'selected' : '' }}>25</option>
                        <option value="50" {{ $perPage == '50' ? 'selected' : '' }}>50</option>
                        <option value="100" {{ $perPage == '100' ? 'selected' : '' }}>100</option>
                        <option value="semua" {{ $perPage == 'semua' || $perPage == 'all' ? 'selected' : '' }}>Semua</option>
                    </select>
                </div>
            </form>
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="no-responsive-table w-full text-left text-sm">
                <thead class="bg-[#FFF9DB] border-b-2 border-black text-xs font-black uppercase tracking-wider">
                    <tr>
                        <th class="p-3.5 border-r border-black">No</th>
                        <th class="p-3.5 border-r border-black">NIS / NISN</th>
                        <th class="p-3.5 border-r border-black">Nama Siswa & Email</th>
                        <th class="p-3.5 border-r border-black">Kelas</th>
                        <th class="p-3.5 border-r border-black">L/P</th>
                        <th class="p-3.5 border-r border-black">QR Identifier</th>
                        @if($currentTab === 'manual')
                            <th class="p-3.5 border-r border-black">Penginput & Waktu</th>
                            <th class="p-3.5 border-r border-black">Status Sinkron API</th>
                            <th class="p-3.5 border-r border-black">Status Audit</th>
                        @elseif($currentTab === 'inactive')
                            <th class="p-3.5 border-r border-black">Waktu Dinonaktifkan</th>
                            <th class="p-3.5 border-r border-black">Status Akun</th>
                        @endif
                        <th class="p-3.5 text-center w-48">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-black" id="studentsTableBody">
                    @forelse($students as $index => $student)
                    <tr class="student-row hover:bg-slate-50 font-medium" 
                        data-search="{{ strtolower(($student->nis ?? '') . ' ' . ($student->nisn ?? '') . ' ' . ($student->user->name ?? '') . ' ' . ($student->user->email ?? '') . ' ' . ($student->schoolClass->name ?? '') . ' ' . ($student->qr_code_identifier ?? '')) }}">
                        <td class="p-3.5 font-bold text-center border-r border-black tabular-nums">
                            {{ $students->firstItem() + $index }}
                        </td>
                        <td class="p-3.5 border-r border-black font-mono text-xs tabular-nums">
                            <span class="font-bold text-black">{{ $student->nis }}</span>
                            @if($student->nisn)
                                <span class="text-slate-400 block text-[10px]">NISN: {{ $student->nisn }}</span>
                            @endif
                        </td>
                        <td class="p-3.5 border-r border-black">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 border-2 border-black overflow-hidden shrink-0 bg-slate-100 flex items-center justify-center font-bold text-xs shadow-[1.5px_1.5px_0px_#000]">
                                    @if($student->photo)
                                        <img src="{{ $student->photo_url }}" alt="{{ $student->user->name ?? 'Siswa' }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-slate-500 font-mono text-xs">{{ strtoupper(substr($student->user->name ?? 'S', 0, 2)) }}</span>
                                    @endif
                                </div>
                                <div>
                                    <div class="font-bold text-black">{{ $student->user->name ?? '-' }}</div>
                                    <div class="text-xs text-slate-500 font-mono">{{ $student->user->email ?? '-' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="p-3.5 border-r border-black">
                            <span class="neo-badge bg-[#E7F5FF] text-blue-900 text-[10px]">
                                {{ $student->schoolClass->name ?? '-' }}
                            </span>
                        </td>
                        <td class="p-3.5 border-r border-black font-bold text-center">
                            <span class="px-2 py-0.5 border border-black text-xs {{ $student->gender == 'L' ? 'bg-[#D0EBFF]' : 'bg-[#FCC2D7]' }}">
                                {{ $student->gender }}
                            </span>
                        </td>
                        <td class="p-3.5 border-r border-black">
                            <div class="flex items-center gap-2.5">
                                <button type="button" 
                                        onclick="previewQr({{ json_encode([
                                            'id' => $student->id,
                                            'name' => $student->user->name ?? '',
                                            'nis' => $student->nis,
                                            'nisn' => $student->nisn ?? '-',
                                            'class_name' => $student->schoolClass->name ?? '-',
                                            'birth_date' => $student->birth_date ? $student->birth_date->format('d/m/Y') : '-',
                                            'gender' => $student->gender == 'L' ? 'LAKI-LAKI' : 'PEREMPUAN',
                                            'qr' => $student->qr_code_identifier,
                                            'qr_image' => $student->qr_data_uri,
                                            'photo_url' => $student->photo ? $student->photo_url : null,
                                        ]) }})" 
                                        class="p-1 bg-white border-2 border-black shadow-[1.5px_1.5px_0px_#000] hover:bg-[#FFF9DB] shrink-0 cursor-pointer transition-transform hover:scale-105"
                                        title="Klik untuk melihat pratinjau kartu & QR">
                                    <img src="{{ $student->qr_data_uri }}" alt="QR {{ $student->nis }}" class="w-8 h-8 object-contain">
                                </button>
                                <div>
                                    <span class="font-mono font-bold text-xs text-black block">{{ $student->qr_code_identifier }}</span>
                                    <span class="text-[10px] text-slate-500 font-semibold flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block"></span> Siap Scan
                                    </span>
                                </div>
                            </div>
                        </td>
                        @if($currentTab === 'manual')
                            <td class="p-3.5 border-r border-black text-xs">
                                <span class="font-bold text-black block">{{ $student->createdBy?->name ?? 'Admin / Sistem' }}</span>
                                <span class="text-slate-500 text-[10px]">{{ $student->created_at?->format('d/m/Y H:i') ?? '-' }}</span>
                            </td>
                            <td class="p-3.5 border-r border-black text-xs">
                                @if($student->last_synced_at)
                                    <span class="px-2 py-0.5 rounded border border-black bg-[#D3F9D8] text-emerald-900 font-bold text-[10px] inline-flex items-center gap-1">
                                        <span>🟢</span> Cocok API
                                    </span>
                                    <span class="text-slate-500 block text-[10px] mt-0.5">
                                        {{ $student->last_synced_at->format('d/m/Y H:i') }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded border border-black bg-[#FFF3BF] text-amber-900 font-bold text-[10px] inline-flex items-center gap-1">
                                        <span>🟡</span> Belum Cocok API
                                    </span>
                                    <span class="text-slate-400 block text-[10px] mt-0.5">Data lokal</span>
                                @endif
                            </td>
                            <td class="p-3.5 border-r border-black text-xs">
                                <div class="flex flex-col gap-1">
                                    @if($student->audit_status === 'verified')
                                        <span class="px-2 py-0.5 rounded border border-black bg-[#D0EBFF] text-blue-900 font-black text-[10px] inline-flex items-center gap-1 w-fit">
                                            <span>✅</span> Terverifikasi
                                        </span>
                                    @elseif($student->audit_status === 'flagged')
                                        <span class="px-2 py-0.5 rounded border border-black bg-[#FFC9C9] text-rose-900 font-black text-[10px] inline-flex items-center gap-1 w-fit">
                                            <span>🔴</span> Flagged / Perlu Dicek
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded border border-black bg-slate-100 text-slate-800 font-bold text-[10px] inline-flex items-center gap-1 w-fit">
                                            <span>⏳</span> Menunggu Audit
                                        </span>
                                    @endif

                                    @if($student->audit_note)
                                        <span class="text-[10px] text-slate-600 italic">"{{ Str::limit($student->audit_note, 30) }}"</span>
                                    @endif

                                    <button type="button"
                                            onclick="openAuditModal({{ json_encode([
                                                'id' => $student->id,
                                                'name' => $student->user?->name ?? 'Siswa',
                                                'nis' => $student->nis,
                                                'audit_status' => $student->audit_status ?? 'pending',
                                                'audit_note' => $student->audit_note ?? '',
                                                'audited_by' => $student->auditedBy?->name ?? null,
                                                'audited_at' => $student->audited_at?->format('d/m/Y H:i') ?? null,
                                            ]) }})"
                                            class="neo-btn bg-[#FFD43B] hover:bg-yellow-400 text-black px-2 py-0.5 text-[10px] font-bold w-fit shadow-[1px_1px_0px_#000] cursor-pointer mt-0.5">
                                        ✏️ Verifikasi Audit
                                    </button>
                                </div>
                            </td>
                        @elseif($currentTab === 'inactive')
                            <td class="p-3.5 border-r border-black text-xs font-mono">
                                <span class="font-bold text-rose-900 block">🛑 Dinonaktifkan</span>
                                <span class="text-slate-500 text-[10px]">{{ $student->deleted_at?->format('d/m/Y H:i') ?? '-' }}</span>
                            </td>
                            <td class="p-3.5 border-r border-black text-xs">
                                <span class="px-2 py-0.5 rounded border border-black bg-slate-200 text-slate-800 font-bold text-[10px] inline-flex items-center gap-1">
                                    <span>🔒</span> Akun Nonaktif
                                </span>
                            </td>
                        @endif
                        <td class="p-3.5 text-center">
                            @if($currentTab === 'inactive')
                                <div class="flex items-center justify-center gap-2">
                                    <!-- 1. Aktifkan Kembali -->
                                    <form action="{{ route('admin.students.restore', $student->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" 
                                                onclick="return confirm('Aktifkan kembali siswa ' + {{ json_encode($student->user->name ?? 'Siswa') }} + '? Siswa akan kembali aktif di rombel dan presensi.')"
                                                class="neo-btn bg-[#20C997] hover:bg-[#12b886] text-black px-2.5 py-1.5 text-xs font-bold cursor-pointer shadow-[1.5px_1.5px_0px_#000] inline-flex items-center gap-1"
                                                title="Aktifkan Kembali">
                                            <span>🔄</span>
                                            <span>Aktifkan</span>
                                        </button>
                                    </form>

                                    <!-- 2. Hapus Permanen -->
                                    <form action="{{ route('admin.students.force-delete', $student->id) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                onclick="return confirm('PERINGATAN: Apakah Anda yakin ingin menghapus PERMANEN siswa ' + {{ json_encode($student->user->name ?? 'Siswa') }} + '? Data dan foto akan dihapus selamanya dari sistem!')"
                                                class="neo-btn bg-[#FF6B6B] hover:bg-red-600 text-white px-2 py-1.5 text-xs font-bold cursor-pointer shadow-[1.5px_1.5px_0px_#000] inline-flex items-center gap-1"
                                                title="Hapus Permanen">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </div>
                            @else
                                <div class="flex items-center justify-center gap-1.5">
                                <!-- 1. Kartu & QR (🪪) -->
                                <button type="button" 
                                        onclick="previewQr({{ json_encode([
                                            'id' => $student->id,
                                            'name' => $student->user->name ?? '',
                                            'nis' => $student->nis,
                                            'nisn' => $student->nisn ?? '-',
                                            'class_name' => $student->schoolClass->name ?? '-',
                                            'birth_date' => $student->birth_date ? $student->birth_date->format('d/m/Y') : '-',
                                            'gender' => $student->gender == 'L' ? 'LAKI-LAKI' : 'PEREMPUAN',
                                            'qr' => $student->qr_code_identifier,
                                            'qr_image' => $student->qr_data_uri,
                                            'photo_url' => $student->photo ? $student->photo_url : null,
                                        ]) }})" 
                                        class="neo-btn bg-[#20C997] hover:bg-[#12b886] text-black p-1.5 text-xs cursor-pointer group relative shadow-[1.5px_1.5px_0px_#000]"
                                        title="Kartu & QR" aria-label="Lihat Kartu & QR">
                                    <span class="text-sm leading-none block">💳</span>
                                    <span class="absolute -top-8 left-1/2 -translate-x-1/2 bg-black text-white text-[10px] font-black uppercase px-2 py-0.5 pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap border border-black shadow-[2px_2px_0px_0px_#FFD43B] z-50">
                                        Kartu & QR
                                    </span>
                                </button>

                                <!-- 2. Reset Password (Default NISN) -->
                                @php
                                    $resetPassDefault = !empty($student->nisn) ? $student->nisn : (!empty($student->nis) ? $student->nis : 'password');
                                    $resetPassLabel = !empty($student->nisn) ? 'NISN' : (!empty($student->nis) ? 'NIS' : 'Default');
                                @endphp
                                <form action="{{ route('admin.students.reset-password', $student) }}" method="POST">
                                    @csrf
                                    <button type="button" 
                                            onclick="confirmResetPassword(this, {{ json_encode($student->user->name ?? 'Siswa') }}, {{ json_encode($resetPassDefault) }}, {{ json_encode($resetPassLabel) }})"
                                            class="neo-btn bg-[#5294FF] hover:bg-blue-600 text-white p-1.5 text-xs cursor-pointer group relative shadow-[1.5px_1.5px_0px_#000]"
                                            title="Reset Password ({{ $resetPassLabel }})" aria-label="Reset Password">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                                        </svg>
                                        <span class="absolute -top-8 left-1/2 -translate-x-1/2 bg-black text-white text-[10px] font-black uppercase px-2 py-0.5 pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap border border-black shadow-[2px_2px_0px_0px_#FFD43B] z-50">
                                            Reset Password ({{ $resetPassLabel }})
                                        </span>
                                    </button>
                                </form>

                                <!-- 3. Edit Siswa -->
                                <a href="{{ route('admin.students.edit', $student) }}"
                                   class="neo-btn bg-[#FFD43B] hover:bg-yellow-400 text-black p-1.5 text-xs cursor-pointer group relative shadow-[1.5px_1.5px_0px_#000] inline-flex items-center justify-center"
                                   title="Edit Siswa" aria-label="Edit Siswa">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    <span class="absolute -top-8 left-1/2 -translate-x-1/2 bg-black text-white text-[10px] font-black uppercase px-2 py-0.5 pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap border border-black shadow-[2px_2px_0px_0px_#FFD43B] z-50">
                                        Edit
                                    </span>
                                </a>

                                <!-- 4. Hapus Siswa -->
                                <form action="{{ route('admin.students.destroy', $student) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" 
                                            onclick="confirmDeleteStudent(this, {{ json_encode($student->user->name ?? 'Siswa') }})"
                                            class="neo-btn bg-[#FF6B6B] hover:bg-red-600 text-white p-1.5 text-xs cursor-pointer group relative shadow-[1.5px_1.5px_0px_#000]"
                                            title="Hapus Siswa" aria-label="Hapus Siswa">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        <span class="absolute -top-8 left-1/2 -translate-x-1/2 bg-black text-white text-[10px] font-black uppercase px-2 py-0.5 pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap border border-black shadow-[2px_2px_0px_0px_#FFD43B] z-50">
                                            Hapus
                                        </span>
                                    </button>
                                </form>
                            </div>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $currentTab === 'manual' ? 10 : ($currentTab === 'inactive' ? 9 : 7) }}" class="p-8 text-center text-slate-500 font-semibold">
                            @if(!empty($search))
                                <div class="flex flex-col items-center justify-center gap-2 max-w-md mx-auto">
                                    <span class="text-3xl">🔍</span>
                                    <span class="font-bold text-black text-sm">Tidak ditemukan data siswa untuk kata kunci "{{ $search }}"</span>
                                    <span class="text-xs text-slate-500">Coba gunakan kata kunci lain (Nama Siswa, NIS, NISN, atau QR Identifier).</span>
                                    <a href="{{ route('admin.students.index', array_filter(['academic_year' => $selectedAcademicYear != ($activeYearName ?? '') ? $selectedAcademicYear : null, 'class_id' => $selectedClassId, 'per_page' => $perPage != '25' ? $perPage : null])) }}" 
                                       class="neo-btn bg-[#FFD43B] hover:bg-[#fcc419] text-black text-xs font-bold px-3.5 py-1.5 mt-2 shadow-[2px_2px_0px_#000] cursor-pointer inline-flex items-center gap-1.5">
                                        <span>✕</span> Reset Pencarian
                                    </a>
                                </div>
                            @else
                                Belum ada data siswa ditemukan.
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Compact Card-Stack (< md) -->
        <div class="md:hidden p-3 space-y-3" id="studentsMobileList">
            @forelse($students as $index => $student)
                @php
                    $studentName = $student->user->name ?? '-';
                    $studentEmail = $student->user->email ?? '-';
                    $studentClass = $student->schoolClass->name ?? '-';
                    $studentSearch = strtolower(($student->nis ?? '') . ' ' . ($student->nisn ?? '') . ' ' . $studentName . ' ' . $studentEmail . ' ' . $studentClass . ' ' . ($student->qr_code_identifier ?? ''));
                    $qrPayload = [
                        'id' => $student->id,
                        'name' => $student->user->name ?? '',
                        'nis' => $student->nis,
                        'nisn' => $student->nisn ?? '-',
                        'class_name' => $studentClass,
                        'birth_date' => $student->birth_date ? $student->birth_date->format('d/m/Y') : '-',
                        'gender' => $student->gender == 'L' ? 'LAKI-LAKI' : 'PEREMPUAN',
                        'qr' => $student->qr_code_identifier,
                        'qr_image' => $student->qr_data_uri,
                        'photo_url' => $student->photo ? $student->photo_url : null,
                    ];
                    $resetPassDefault = !empty($student->nisn) ? $student->nisn : (!empty($student->nis) ? $student->nis : 'password');
                    $resetPassLabel = !empty($student->nisn) ? 'NISN' : (!empty($student->nis) ? 'NIS' : 'Default');
                @endphp

                <x-ui.mobile-card class="student-row" data-search="{{ $studentSearch }}">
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

                            <div class="flex items-center gap-1 shrink-0">
                                <span class="px-2 py-0.5 rounded border border-black bg-[#E7F5FF] text-blue-950 font-extrabold text-[11px] leading-tight">
                                    {{ $studentClass }}
                                </span>
                                <span class="px-1.5 py-0.5 rounded border border-black font-extrabold text-[11px] leading-tight {{ $student->gender == 'L' ? 'bg-[#D0EBFF] text-blue-950' : 'bg-[#FCC2D7] text-rose-950' }}">
                                    {{ $student->gender }}
                                </span>
                            </div>
                        </div>
                    </x-slot:header>

                    <x-slot:meta>
                        <div class="min-w-0">
                            <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">NIS / NISN</div>
                            <div class="font-mono text-xs font-bold text-slate-900 tabular-nums mt-0.5 truncate">{{ $student->nis }}</div>
                            @if($student->nisn)
                                <div class="text-[11px] text-slate-600 font-mono tabular-nums truncate">NISN: {{ $student->nisn }}</div>
                            @endif
                        </div>

                        <div class="min-w-0">
                            <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">QR PRESENSI</div>
                            <div class="flex items-center gap-2 mt-0.5 min-w-0">
                                <button type="button"
                                        onclick="previewQr({{ json_encode($qrPayload) }})"
                                        class="p-0.5 bg-white border border-black rounded shrink-0 cursor-pointer hover:bg-[#FFF9DB]"
                                        title="Klik untuk melihat pratinjau kartu & QR"
                                        aria-label="Pratinjau QR {{ $studentName }}">
                                    <img src="{{ $student->qr_data_uri }}" alt="QR {{ $student->nis }}" class="w-7 h-7 object-contain block">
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

                    @if($currentTab === 'manual')
                        <div class="bg-amber-50/70 border border-slate-200 rounded-lg p-2.5 text-xs space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-600 truncate">Input: <strong class="text-slate-900">{{ $student->createdBy?->name ?? 'Admin / Sistem' }}</strong></span>
                                @if($student->last_synced_at)
                                    <span class="px-1.5 py-0.5 rounded border border-black bg-[#D3F9D8] text-emerald-900 font-bold text-[10px] shrink-0">Cocok API</span>
                                @else
                                    <span class="px-1.5 py-0.5 rounded border border-black bg-[#FFF3BF] text-amber-900 font-bold text-[10px] shrink-0">Data Lokal</span>
                                @endif
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                @if($student->audit_status === 'verified')
                                    <span class="px-1.5 py-0.5 rounded border border-black bg-[#D0EBFF] text-blue-900 font-bold text-[10px]">Terverifikasi</span>
                                @elseif($student->audit_status === 'flagged')
                                    <span class="px-1.5 py-0.5 rounded border border-black bg-[#FFC9C9] text-rose-900 font-bold text-[10px]">Flagged</span>
                                @else
                                    <span class="px-1.5 py-0.5 rounded border border-black bg-slate-100 text-slate-800 font-bold text-[10px]">Menunggu Audit</span>
                                @endif
                                <button type="button"
                                        onclick="openAuditModal({{ json_encode([
                                            'id' => $student->id,
                                            'name' => $student->user?->name ?? 'Siswa',
                                            'nis' => $student->nis,
                                            'audit_status' => $student->audit_status ?? 'pending',
                                            'audit_note' => $student->audit_note ?? '',
                                            'audited_by' => $student->auditedBy?->name ?? null,
                                            'audited_at' => $student->audited_at?->format('d/m/Y H:i') ?? null,
                                        ]) }})"
                                        class="px-2 py-1 rounded border border-black bg-[#FFD43B] hover:bg-yellow-400 text-black font-bold text-[11px] cursor-pointer">
                                    Verifikasi Audit
                                </button>
                            </div>
                        </div>
                    @elseif($currentTab === 'inactive')
                        <div class="bg-rose-50/70 border border-rose-200 rounded-lg p-2.5 text-xs flex items-center justify-between gap-2">
                            <span class="font-bold text-rose-900">Akun Nonaktif</span>
                            <span class="font-mono text-[11px] text-slate-600 tabular-nums">{{ $student->deleted_at?->format('d/m/Y H:i') ?? '-' }}</span>
                        </div>
                    @endif

                    <x-slot:actions>
                        @if($currentTab === 'inactive')
                            <div class="grid grid-cols-2 gap-2">
                                <form action="{{ route('admin.students.restore', $student->id) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            onclick="return confirm('Aktifkan kembali siswa ' + {{ json_encode($student->user->name ?? 'Siswa') }} + '? Siswa akan kembali aktif di rombel dan presensi.')"
                                            class="w-full min-h-[44px] px-2.5 py-2 rounded-lg bg-white border border-slate-300 text-slate-800 hover:bg-slate-100 font-bold text-xs inline-flex items-center justify-center gap-1.5 cursor-pointer"
                                            title="Aktifkan Kembali">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                        <span>Aktifkan</span>
                                    </button>
                                </form>

                                <form action="{{ route('admin.students.force-delete', $student->id) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            onclick="return confirm('PERINGATAN: Apakah Anda yakin ingin menghapus PERMANEN siswa ' + {{ json_encode($student->user->name ?? 'Siswa') }} + '? Data dan foto akan dihapus selamanya dari sistem!')"
                                            class="w-full min-h-[44px] px-2.5 py-2 rounded-lg bg-rose-50 border border-rose-300 text-rose-700 hover:bg-rose-100 font-bold text-xs inline-flex items-center justify-center gap-1.5 cursor-pointer"
                                            title="Hapus Permanen">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="grid grid-cols-4 gap-1.5">
                                <!-- 1. Kartu & QR -->
                                <button type="button"
                                        onclick="previewQr({{ json_encode($qrPayload) }})"
                                        class="w-full min-h-[44px] px-1.5 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-800 hover:bg-slate-100 font-bold text-[11px] inline-flex flex-col items-center justify-center gap-0.5 cursor-pointer"
                                        title="Kartu & QR" aria-label="Lihat Kartu & QR">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                    </svg>
                                    <span>Kartu</span>
                                </button>

                                <!-- 2. Reset Password -->
                                <form action="{{ route('admin.students.reset-password', $student) }}" method="POST">
                                    @csrf
                                    <button type="button"
                                            onclick="confirmResetPassword(this, {{ json_encode($student->user->name ?? 'Siswa') }}, {{ json_encode($resetPassDefault) }}, {{ json_encode($resetPassLabel) }})"
                                            class="w-full min-h-[44px] px-1.5 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-800 hover:bg-slate-100 font-bold text-[11px] inline-flex flex-col items-center justify-center gap-0.5 cursor-pointer"
                                            title="Reset Password ({{ $resetPassLabel }})" aria-label="Reset Password">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                                        </svg>
                                        <span>Reset</span>
                                    </button>
                                </form>

                                <!-- 3. Edit Siswa -->
                                <a href="{{ route('admin.students.edit', $student) }}"
                                   class="w-full min-h-[44px] px-1.5 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-800 hover:bg-slate-100 font-bold text-[11px] inline-flex flex-col items-center justify-center gap-0.5 cursor-pointer"
                                   title="Edit Siswa" aria-label="Edit Siswa">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    <span>Edit</span>
                                </a>

                                <!-- 4. Hapus Siswa -->
                                <form action="{{ route('admin.students.destroy', $student) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button"
                                            onclick="confirmDeleteStudent(this, {{ json_encode($student->user->name ?? 'Siswa') }})"
                                            class="w-full min-h-[44px] px-1.5 py-1.5 rounded-lg bg-rose-50 border border-rose-300 text-rose-700 hover:bg-rose-100 font-bold text-[11px] inline-flex flex-col items-center justify-center gap-0.5 cursor-pointer"
                                            title="Hapus Siswa" aria-label="Hapus Siswa">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        @endif
                    </x-slot:actions>
                </x-ui.mobile-card>
            @empty
                <div class="p-6 text-center text-slate-500 font-semibold bg-slate-50 border-2 border-dashed border-slate-300 rounded-xl">
                    @if(!empty($search))
                        <div class="flex flex-col items-center justify-center gap-2">
                            <span class="text-2xl">🔍</span>
                            <span class="font-bold text-black text-sm">Tidak ditemukan data siswa untuk "{{ $search }}"</span>
                            <span class="text-xs text-slate-500">Coba gunakan kata kunci lain (Nama Siswa, NIS, NISN, atau QR Identifier).</span>
                            <a href="{{ route('admin.students.index', array_filter(['academic_year' => $selectedAcademicYear != ($activeYearName ?? '') ? $selectedAcademicYear : null, 'class_id' => $selectedClassId, 'per_page' => $perPage != '25' ? $perPage : null])) }}"
                               class="neo-btn bg-[#FFD43B] hover:bg-[#fcc419] text-black text-xs font-bold px-3.5 py-2 mt-1 shadow-[2px_2px_0px_#000] cursor-pointer inline-flex items-center gap-1.5">
                                <span>✕</span> Reset Pencarian
                            </a>
                        </div>
                    @else
                        Belum ada data siswa ditemukan.
                    @endif
                </div>
            @endforelse
        </div>

        <!-- Table Footer / Pagination Info & Links -->
        <div class="p-4 border-t-2 border-black bg-slate-50 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="text-xs font-semibold text-slate-700">
                Menampilkan <span class="font-mono font-bold text-black">{{ $students->firstItem() ?? 0 }}</span> - <span class="font-mono font-bold text-black">{{ $students->lastItem() ?? 0 }}</span> dari <span class="font-mono font-bold text-black">{{ $students->total() }}</span> siswa
                @if(!empty($search))
                    <span class="text-amber-900 font-bold bg-[#FFF9DB] border border-black px-1.5 py-0.5 rounded text-[11px] ml-1">
                        Filter: "{{ $search }}"
                    </span>
                @endif
                @if(!empty($selectedClass))
                    <span class="text-slate-500 font-normal">(Kelas {{ $selectedClass->name }})</span>
                @endif
            </div>

            @if($students->hasPages())
                <div>
                    {{ $students->links() }}
                </div>
            @endif
        </div>
    </div>
