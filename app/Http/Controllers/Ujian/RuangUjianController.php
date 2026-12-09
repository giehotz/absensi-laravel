<?php

namespace App\Http\Controllers\Ujian;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Ujian\Concerns\ResolvesUjianMode;
use App\Models\AttendanceSetting;
use App\Models\SchoolClass;
use App\Models\Ujian\UjianJadwal;
use App\Models\Ujian\UjianPengaturanTtd;
use App\Models\Ujian\UjianPeriode;
use App\Models\Ujian\UjianPeserta;
use App\Models\Ujian\UjianRuang;
use App\Models\Ujian\UjianSesi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RuangUjianController extends Controller
{
    use ResolvesUjianMode;

    public function index(Request $request): View
    {
        $activeMode = $this->resolveOperationalMode($request);
        $activePeriode = UjianPeriode::where('is_active', true)->orderByDesc('id')->first()
            ?? UjianPeriode::orderByDesc('id')->first();

        $fallbackTertulisLevels = [];
        $fallbackCbtLevels = [];
        if ($activePeriode && empty($activePeriode->metode_ujian_rules)) {
            $periodJadwals = UjianJadwal::query()
                ->where('ujian_periode_id', $activePeriode->id)
                ->get(['tingkat', 'metode_ujian']);
            $fallbackTertulisLevels = $periodJadwals->where('metode_ujian', 'tertulis')
                ->flatMap(fn (UjianJadwal $j) => $j->getTargetLevels())
                ->unique()->values()->all();
            $fallbackCbtLevels = $periodJadwals->where('metode_ujian', 'cbt')
                ->flatMap(fn (UjianJadwal $j) => $j->getTargetLevels())
                ->unique()->values()->all();
        }

        $allRuangs = UjianRuang::with('schoolClass')
            ->withCount(['pesertas', 'jadwalPengawas'])
            ->orderBy('kode_ruang')
            ->get();

        $tertulisRuangs = $allRuangs->filter(fn (UjianRuang $r): bool => ! $r->isKelas() || ! $r->schoolClass || $this->classMatchesMode($r->schoolClass, $activePeriode, 'tertulis', $fallbackTertulisLevels))->values();
        $cbtRuangs = $allRuangs->filter(fn (UjianRuang $r): bool => ! $r->isKelas() || ! $r->schoolClass || $this->classMatchesMode($r->schoolClass, $activePeriode, 'cbt', $fallbackCbtLevels))->values();

        $ruangs = $activeMode === 'cbt' ? $cbtRuangs : $tertulisRuangs;
        $tertulisCount = $tertulisRuangs->count();
        $cbtCount = $cbtRuangs->count();

        $totalKelas = SchoolClass::count();
        $totalKelasNon6 = SchoolClass::where('level', '!=', '6')->count();
        $sesis = UjianSesi::orderBy('sesi_ke')->get();

        return view('ujian.ruang.index', compact(
            'ruangs',
            'totalKelas',
            'totalKelasNon6',
            'sesis',
            'activeMode',
            'tertulisCount',
            'cbtCount'
        ));
    }

    public function syncFromClasses(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:all,exclude_grade_6'],
        ]);

        $query = SchoolClass::withCount('students')->ordered();

        if ($validated['mode'] === 'exclude_grade_6') {
            $query->where('level', '!=', '6');
        }

        $classes = $query->get();
        $count = 0;

        foreach ($classes as $class) {
            $kodeRuang = 'RK-'.strtoupper(str_replace([' ', '.'], '', $class->name));
            $kapasitas = $class->students_count > 0 ? $class->students_count : 24;

            $ruang = UjianRuang::updateOrCreate(
                ['kode_ruang' => $kodeRuang],
                [
                    'nama_ruang' => 'Ruang '.$class->name,
                    'kapasitas_maksimal' => $kapasitas,
                    'tipe_ruang' => 'kelas',
                    'school_class_id' => $class->id,
                    'lokasi_gedung' => 'Gedung Kelas '.$class->level,
                    'keterangan' => 'Ruang Kelas Rombel '.$class->name,
                ]
            );

            // Sinkronkan peserta ujian yang berada pada rombel kelas ini ke ruang yang baru dibuat
            UjianPeserta::where('school_class_id', $class->id)
                ->update(['ujian_ruang_id' => $ruang->id]);

            $count++;
        }

        $keteranganMode = $validated['mode'] === 'exclude_grade_6'
            ? 'Kecuali Kelas 6 (Khusus persiapan UAM)'
            : 'Semua Rombel (Kelas 1 s/d 6)';

        return back()->with('success', "Sinkronisasi berhasil! Sebanyak {$count} ruang kelas telah disinkronkan ({$keteranganMode}).");
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_ruang' => ['required', 'string', 'max:30', 'unique:ujian_ruang,kode_ruang'],
            'nama_ruang' => ['required', 'string', 'max:100'],
            'kapasitas_maksimal' => ['required', 'integer', 'min:1', 'max:100'],
            'tipe_ruang' => ['nullable', 'in:kelas,manual'],
            'lokasi_gedung' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['tipe_ruang'] = $validated['tipe_ruang'] ?? 'manual';
        $validated['school_class_id'] = null;

        UjianRuang::create($validated);

        return back()->with('success', 'Ruang Ujian baru berhasil ditambahkan.');
    }

    public function update(Request $request, UjianRuang $ruang): RedirectResponse
    {
        $validated = $request->validate([
            'kode_ruang' => ['required', 'string', 'max:30', 'unique:ujian_ruang,kode_ruang,'.$ruang->id],
            'nama_ruang' => ['required', 'string', 'max:100'],
            'kapasitas_maksimal' => ['required', 'integer', 'min:1', 'max:100'],
            'lokasi_gedung' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $ruang->update($validated);

        return back()->with('success', 'Data Ruang Ujian berhasil diperbarui.');
    }

    public function destroy(UjianRuang $ruang): RedirectResponse
    {
        $ruang->delete();

        return back()->with('success', 'Ruang Ujian berhasil dihapus.');
    }

    /**
     * Cetak Label Pintu Ruang Ujian (A4 Landscape).
     */
    public function printLabelPintu(Request $request, UjianRuang $ruang): View
    {
        $periodeId = $request->query('periode_id');
        $activePeriode = $periodeId ? UjianPeriode::find($periodeId) : UjianPeriode::firstWhere('is_active', true);
        if (! $activePeriode) {
            $activePeriode = UjianPeriode::first();
        }

        $pesertas = UjianPeserta::with('schoolClass')
            ->where('ujian_ruang_id', $ruang->id)
            ->when($activePeriode, fn ($q) => $q->where('ujian_periode_id', $activePeriode->id))
            ->orderBy('nomor_kursi')
            ->orderBy('nomor_peserta')
            ->get();

        $setting = AttendanceSetting::first();
        $ttdSetting = $activePeriode ? UjianPengaturanTtd::where('ujian_periode_id', $activePeriode->id)->first() : null;

        return view('ujian.ruang.print-label-pintu', compact('ruang', 'pesertas', 'activePeriode', 'setting', 'ttdSetting'));
    }

    /**
     * Cetak Denah Tempat Duduk Ruangan Visual (A4 Portrait).
     */
    public function printDenahDuduk(Request $request, UjianRuang $ruang): View
    {
        $periodeId = $request->query('periode_id');
        $activePeriode = $periodeId ? UjianPeriode::find($periodeId) : UjianPeriode::firstWhere('is_active', true);
        if (! $activePeriode) {
            $activePeriode = UjianPeriode::first();
        }

        $pesertas = UjianPeserta::with('schoolClass')
            ->where('ujian_ruang_id', $ruang->id)
            ->when($activePeriode, fn ($q) => $q->where('ujian_periode_id', $activePeriode->id))
            ->orderBy('nomor_kursi')
            ->orderBy('nomor_peserta')
            ->get();

        $kapasitas = max(1, $ruang->kapasitas_maksimal);
        $kolom = 4;
        $baris = (int) ceil($kapasitas / $kolom);

        // Petakan peserta per nomor kursi
        $mejaMap = [];
        foreach ($pesertas as $p) {
            $mejaMap[$p->nomor_kursi] = $p;
        }

        $setting = AttendanceSetting::first();
        $ttdSetting = $activePeriode ? UjianPengaturanTtd::where('ujian_periode_id', $activePeriode->id)->first() : null;

        return view('ujian.ruang.print-denah', compact(
            'ruang',
            'pesertas',
            'activePeriode',
            'setting',
            'ttdSetting',
            'kolom',
            'baris',
            'mejaMap'
        ));
    }
}
