<?php

namespace App\Http\Controllers\Ujian;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Ujian\Concerns\ResolvesUjianMode;
use App\Models\AttendanceSetting;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Ujian\UjianJadwal;
use App\Models\Ujian\UjianPengaturanTtd;
use App\Models\Ujian\UjianPeriode;
use App\Models\Ujian\UjianPeserta;
use App\Models\Ujian\UjianRuang;
use App\Services\Ujian\NomorPesertaGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PesertaKartuUjianController extends Controller
{
    use ResolvesUjianMode;

    public function __construct(
        protected NomorPesertaGeneratorService $pesertaService
    ) {}

    public function index(Request $request): View
    {
        $periodes = UjianPeriode::orderByDesc('id')->get();
        $selectedPeriodeId = $request->query('periode_id', $periodes->firstWhere('is_active', true)?->id ?? $periodes->first()?->id);
        $activePeriode = $periodes->firstWhere('id', $selectedPeriodeId);

        $selectedClassId = $request->query('class_id');
        $selectedRuangId = $request->query('ruang_id');
        $search = $request->query('search');
        $activeMode = $this->resolveOperationalMode($request);
        $hasExplicitModeRules = ! empty($activePeriode?->metode_ujian_rules['by_level'])
            || ! empty($activePeriode?->metode_ujian_rules['by_class']);

        $fallbackTertulisLevels = [];
        $fallbackCbtLevels = [];
        if ($activePeriode && ! $hasExplicitModeRules) {
            $periodJadwals = UjianJadwal::query()
                ->where('ujian_periode_id', $activePeriode->id)
                ->get(['tingkat', 'school_class_id', 'metode_ujian']);
            $fallbackTertulisLevels = $periodJadwals->where('metode_ujian', 'tertulis')
                ->flatMap(fn (UjianJadwal $j) => $j->getTargetLevels())
                ->unique()->values()->all();
            $fallbackCbtLevels = $periodJadwals->where('metode_ujian', 'cbt')
                ->flatMap(fn (UjianJadwal $j) => $j->getTargetLevels())
                ->unique()->values()->all();
        }

        $allClasses = SchoolClass::ordered()->get();
        $tertulisClassIds = $allClasses->filter(fn (SchoolClass $c) => $this->classMatchesMode($c, $activePeriode, 'tertulis', $fallbackTertulisLevels))->pluck('id')->all();
        $cbtClassIds = $allClasses->filter(fn (SchoolClass $c) => $this->classMatchesMode($c, $activePeriode, 'cbt', $fallbackCbtLevels))->pluck('id')->all();
        $targetClassIds = $activeMode === 'cbt' ? $cbtClassIds : $tertulisClassIds;

        if ($selectedClassId && $selectedClassId !== 'SEMUA' && ! in_array((int) $selectedClassId, array_map('intval', $targetClassIds), true)) {
            $selectedClassId = 'SEMUA';
        }

        // Sinkronisasi cerdas: jika memilih rombel tertentu dan ruang kelas lain yang tidak cocok, sesuaikan secara otomatis
        if ($selectedClassId && $selectedClassId !== 'SEMUA' && $selectedRuangId) {
            $selectedRuang = UjianRuang::find($selectedRuangId);
            if ($selectedRuang && $selectedRuang->isKelas() && $selectedRuang->school_class_id != $selectedClassId) {
                $matchingRuang = UjianRuang::where('school_class_id', $selectedClassId)->where('tipe_ruang', 'kelas')->first();
                $selectedRuangId = $matchingRuang?->id;
            }
        }

        $tertulisCount = 0;
        $cbtCount = 0;
        $pesertas = collect();
        if ($activePeriode) {
            $tertulisCount = empty($tertulisClassIds) ? 0 : UjianPeserta::where('ujian_periode_id', $activePeriode->id)->whereIn('school_class_id', $tertulisClassIds)->count();
            $cbtCount = empty($cbtClassIds) ? 0 : UjianPeserta::where('ujian_periode_id', $activePeriode->id)->whereIn('school_class_id', $cbtClassIds)->count();

            $query = UjianPeserta::with(['student', 'schoolClass', 'ruang'])
                ->where('ujian_periode_id', $activePeriode->id);

            if (empty($targetClassIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('school_class_id', $targetClassIds);
            }

            if ($selectedClassId && $selectedClassId !== 'SEMUA') {
                $query->where('school_class_id', $selectedClassId);
            }

            if ($selectedRuangId) {
                $query->where('ujian_ruang_id', $selectedRuangId);
            }

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_peserta', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%")
                        ->orWhere('nis_lokal', 'like', "%{$search}%")
                        ->orWhere('nomor_peserta', 'like', "%{$search}%");
                });
            }

            $pesertas = $query->orderBy('nama_kelas')
                ->orderByRaw('CASE WHEN nomor_kursi IS NULL THEN 1 ELSE 0 END')
                ->orderBy('nomor_kursi', 'asc')
                ->orderBy('nama_peserta', 'asc')
                ->paginate(50)
                ->withQueryString();
        }

        $classes = $allClasses->whereIn('id', $targetClassIds)->values();
        $ruangs = UjianRuang::orderBy('kode_ruang')->get()->filter(function (UjianRuang $r) use ($targetClassIds): bool {
            return ! $r->isKelas() || in_array((int) $r->school_class_id, array_map('intval', $targetClassIds), true);
        })->values();

        return view('ujian.kartu.index', compact(
            'periodes',
            'activePeriode',
            'pesertas',
            'classes',
            'ruangs',
            'selectedClassId',
            'selectedRuangId',
            'search',
            'activeMode',
            'tertulisCount',
            'cbtCount',
            'hasExplicitModeRules'
        ));
    }

    public function sync(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ujian_periode_id' => ['required', 'exists:ujian_periode,id'],
            'school_class_ids' => ['nullable', 'array'],
            'school_class_ids.*' => ['exists:school_classes,id'],
        ]);

        $periode = UjianPeriode::findOrFail($validated['ujian_periode_id']);
        $result = $this->pesertaService->syncStudentsFromMaster($periode, $validated['school_class_ids'] ?? null);

        return back()->with('success', "Sinkronisasi selesai: {$result['total_synced']} siswa aktif diproses ({$result['created']} baru, {$result['updated']} diperbarui).");
    }

    public function generateNomor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ujian_periode_id' => ['required', 'exists:ujian_periode,id'],
            'school_class_id' => ['nullable', 'exists:school_classes,id'],
            'tahun_prefix' => ['nullable', 'string', 'max:20'],
            'semester' => ['nullable', 'string', 'max:10'],
            'format_kelas' => ['nullable', 'in:tingkat,nama_rombel_lower,nama_rombel_upper,kode_rombel'],
            'separator_1' => ['nullable', 'string', 'max:5'],
            'separator_2' => ['nullable', 'string', 'max:5'],
            'separator_3' => ['nullable', 'string', 'max:5'],
            'digit_urut' => ['nullable', 'integer', 'min:2', 'max:5'],
            'reset_existing' => ['nullable', 'boolean'],
        ]);

        $periode = UjianPeriode::findOrFail($validated['ujian_periode_id']);
        $validated['reset_existing'] = $request->boolean('reset_existing', false);
        $count = $this->pesertaService->generateStructuredNomorPeserta($periode, $validated['school_class_id'] ?? null, $validated);

        return back()->with('success', "Nomor Peserta Ujian berhasil di-generate untuk {$count} peserta.");
    }

    public function allocateRooms(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ujian_periode_id' => ['required', 'exists:ujian_periode,id'],
        ]);

        $periode = UjianPeriode::findOrFail($validated['ujian_periode_id']);
        $count = $this->pesertaService->autoAllocateRooms($periode);

        return back()->with('success', "Berhasil mendistribusikan {$count} peserta ke ruang ujian.");
    }

    /**
     * Ambil daftar siswa aktif pada kelas tertentu yang belum terdaftar di periode ujian aktif.
     */
    public function getAvailableStudents(Request $request): JsonResponse
    {
        $classId = $request->query('school_class_id');
        $periodeId = $request->query('ujian_periode_id');

        if (! $classId || ! $periodeId) {
            return response()->json(['students' => []]);
        }

        $registeredStudentIds = UjianPeserta::where('ujian_periode_id', $periodeId)
            ->whereNotNull('student_id')
            ->pluck('student_id');

        $students = Student::with(['user', 'schoolClass'])
            ->where('school_class_id', $classId)
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->whereNotIn('id', $registeredStudentIds)
            ->get()
            ->map(function ($s) {
                return [
                    'id' => $s->id,
                    'name' => $s->user?->name ?? 'Siswa',
                    'nis' => $s->nis ?? '-',
                    'nisn' => $s->nisn ?? '-',
                    'gender' => $s->gender ?? 'L',
                    'birth_place' => $s->birth_place ?? '-',
                    'birth_date' => $s->birth_date ? $s->birth_date->format('Y-m-d') : null,
                    'birth_date_formatted' => $s->birth_date ? $s->birth_date->locale('id')->translatedFormat('d F Y') : '-',
                    'class_name' => $s->schoolClass?->name ?? '-',
                ];
            });

        return response()->json(['students' => $students]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ujian_periode_id' => ['required', 'exists:ujian_periode,id'],
            'student_id' => ['required', 'exists:students,id'],
            'nomor_peserta' => ['nullable', 'string', 'max:50'],
            'ujian_ruang_id' => ['nullable', 'exists:ujian_ruang,id'],
            'nomor_kursi' => ['nullable', 'integer', 'min:1'],
        ], [
            'student_id.required' => 'Pilih siswa dari Master Data Siswa.',
            'student_id.exists' => 'Data siswa tidak ditemukan di Master Data Siswa.',
        ]);

        $periode = UjianPeriode::findOrFail($validated['ujian_periode_id']);
        $student = Student::with(['user', 'schoolClass'])->findOrFail($validated['student_id']);

        // Cegah duplikasi siswa pada periode ujian yang sama
        $exists = UjianPeserta::where('ujian_periode_id', $periode->id)
            ->where('student_id', $student->id)
            ->exists();

        if ($exists) {
            $studentName = $student->user?->name ?? 'Siswa';

            return back()->with('error', "Siswa {$studentName} sudah terdaftar pada periode ujian ini.");
        }

        $namaKelas = $student->schoolClass?->name ?? 'Tanpa Rombel';
        $namaSiswa = $student->user?->name ?? 'Siswa';

        $ruangId = $validated['ujian_ruang_id'] ?? null;
        if (! $ruangId && $student->school_class_id) {
            $matchingRuang = UjianRuang::where('school_class_id', $student->school_class_id)
                ->where('tipe_ruang', 'kelas')
                ->first();
            $ruangId = $matchingRuang?->id;
        }

        UjianPeserta::create([
            'ujian_periode_id' => $periode->id,
            'student_id' => $student->id,
            'school_class_id' => $student->school_class_id,
            'nama_kelas' => $namaKelas,
            'nama_peserta' => $namaSiswa,
            'nis_lokal' => $student->nis,
            'nisn' => $student->nisn,
            'jenis_kelamin' => $student->gender,
            'tempat_lahir' => $student->birth_place,
            'tanggal_lahir' => $student->birth_date,
            'foto_peserta_path' => $student->photo,
            'is_eligible' => true,
            'nomor_peserta' => $validated['nomor_peserta'] ?: null,
            'ujian_ruang_id' => $ruangId,
            'nomor_kursi' => $validated['nomor_kursi'] ?? null,
        ]);

        return back()->with('success', "Peserta ujian {$namaSiswa} berhasil ditambahkan dari Master Data Siswa.");
    }

    public function update(Request $request, UjianPeserta $peserta): RedirectResponse
    {
        $validated = $request->validate([
            'nama_peserta' => ['required', 'string', 'max:150'],
            'nama_kelas' => ['required', 'string', 'max:50'],
            'nis_lokal' => ['nullable', 'string', 'max:50'],
            'nisn' => ['nullable', 'string', 'max:50'],
            'nomor_peserta' => ['required', 'string', 'max:50'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'ujian_ruang_id' => ['nullable', 'exists:ujian_ruang,id'],
            'nomor_kursi' => ['nullable', 'integer', 'min:1'],
        ]);

        $peserta->update($validated);

        return back()->with('success', 'Data peserta ujian berhasil diperbarui.');
    }

    public function destroy(UjianPeserta $peserta): RedirectResponse
    {
        $peserta->delete();

        return back()->with('success', 'Peserta Ujian berhasil dihapus.');
    }

    public function printCards(Request $request): View
    {
        $periodeId = $request->input('periode_id');
        if (! $periodeId) {
            $periode = UjianPeriode::where('is_active', true)->first()
                ?? UjianPeriode::latest('id')->firstOrFail();
        } else {
            $periode = UjianPeriode::with(['jenis', 'pengaturanTtd'])->findOrFail($periodeId);
        }

        $classId = $request->input('class_id');
        $ruangId = $request->input('ruang_id');

        $rawIds = $request->input('selected_ids');
        $ids = collect(is_array($rawIds) ? $rawIds : explode(',', (string) $rawIds))
            ->map(fn ($id) => (int) trim((string) $id))
            ->filter()
            ->unique()
            ->values()
            ->all();

        // Sinkronisasi filter rombel & ruang pada proses cetak
        if ($classId && $classId !== 'SEMUA' && $ruangId) {
            $selectedRuang = UjianRuang::find($ruangId);
            if ($selectedRuang && $selectedRuang->isKelas() && $selectedRuang->school_class_id != $classId) {
                $matchingRuang = UjianRuang::where('school_class_id', $classId)->where('tipe_ruang', 'kelas')->first();
                $ruangId = $matchingRuang?->id;
            }
        }

        $query = UjianPeserta::with(['student', 'schoolClass', 'ruang'])
            ->where('ujian_periode_id', $periode->id)
            ->where('is_eligible', true);

        if (! empty($ids)) {
            $query->whereIn('id', $ids);
        } else {
            if ($classId && $classId !== 'SEMUA') {
                $query->where('school_class_id', $classId);
            }
            if ($ruangId) {
                $query->where('ujian_ruang_id', $ruangId);
            }
        }

        $pesertaList = $query->orderBy('nama_kelas')
            ->orderByRaw('CASE WHEN nomor_kursi IS NULL THEN 1 ELSE 0 END')
            ->orderBy('nomor_kursi', 'asc')
            ->orderBy('nomor_peserta', 'asc')
            ->orderBy('nama_peserta', 'asc')
            ->get();

        // Urutkan presisi sesuai urutan kronologis rombel kelas (Kelas 1 a s.d. Kelas 6 c)
        $pesertaList = $pesertaList->sortBy(function ($p) {
            preg_match('/(\d+)\s*([a-zA-Z]?)/', (string) $p->nama_kelas, $m);
            $num = isset($m[1]) ? (int) $m[1] : 99;
            $char = strtolower($m[2] ?? '');
            $kursi = $p->nomor_kursi ?? 9999;

            return sprintf('%02d_%s_%04d_%s', $num, $char, $kursi, $p->nama_peserta);
        })->values();

        $isPreview = $request->boolean('preview');
        if ($isPreview) {
            $pesertaList = $pesertaList->take(1);
            if ($pesertaList->isEmpty()) {
                $sampleStudent = new UjianPeserta([
                    'nama_peserta' => 'ARCIO RAZIQ DANISH SYAHPUTRA',
                    'tempat_lahir' => 'PRINGSEWU',
                    'tanggal_lahir' => '2019-11-17',
                    'nisn' => '3192770807',
                    'nomor_peserta' => '26-0101-001',
                    'nama_kelas' => 'Kelas 1 a',
                    'nomor_kursi' => 1,
                ]);
                $pesertaList = collect([$sampleStudent]);
            }
        }

        $pengaturan = $periode->pengaturanTtd ?? UjianPengaturanTtd::where('ujian_periode_id', $periode->id)->first() ?? new UjianPengaturanTtd;

        return view('ujian.kartu.print-a4', compact('periode', 'pesertaList', 'pengaturan', 'isPreview'));
    }

    /**
     * Cetak Label Meja Siswa Presisi A4 Grid 2x5 (10 Label per Lembar).
     */
    public function printLabelMeja(Request $request): View|RedirectResponse
    {
        $periodeId = $request->input('periode_id');
        $periode = $periodeId ? UjianPeriode::find($periodeId) : UjianPeriode::firstWhere('is_active', true);
        if (! $periode) {
            $periode = UjianPeriode::first();
        }

        if (! $periode) {
            return back()->with('error', 'Tidak ada periode ujian aktif.');
        }

        $classId = $request->input('class_id');
        $ruangId = $request->input('ruang_id');

        $rawIds = $request->input('selected_ids');
        $ids = collect(is_array($rawIds) ? $rawIds : explode(',', (string) $rawIds))
            ->map(fn ($id) => (int) trim((string) $id))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $query = UjianPeserta::with(['student', 'schoolClass', 'ruang'])
            ->where('ujian_periode_id', $periode->id)
            ->where('is_eligible', true);

        if (! empty($ids)) {
            $query->whereIn('id', $ids);
        } else {
            if ($classId && $classId !== 'SEMUA') {
                $query->where('school_class_id', $classId);
            }
            if ($ruangId && $ruangId !== 'all') {
                $query->where('ujian_ruang_id', $ruangId);
            }
        }

        $pesertaList = $query->orderBy('ujian_ruang_id')
            ->orderBy('nomor_kursi')
            ->orderBy('nomor_peserta')
            ->get();

        $pengaturan = $periode->pengaturanTtd ?? UjianPengaturanTtd::where('ujian_periode_id', $periode->id)->first() ?? new UjianPengaturanTtd;
        $setting = AttendanceSetting::first();

        return view('ujian.kartu.print-label-meja', compact('periode', 'pesertaList', 'pengaturan', 'setting'));
    }
}
