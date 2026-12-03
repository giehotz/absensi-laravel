<?php

namespace App\Http\Controllers\Supervisi;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureSupervisiRole;
use App\Http\Requests\Supervisi\StoreSupervisiPertemuanRequest;
use App\Models\AcademicYear;
use App\Models\Supervisi\SupervisiJadwal;
use App\Models\Supervisi\SupervisiPertemuan;
use App\Services\Supervisi\SupervisiPertemuanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DokumenPertemuanController extends Controller
{
    public function __construct(
        private readonly SupervisiPertemuanService $pertemuanService,
    ) {}

    public function index(Request $request): View
    {
        $activeRole = $this->resolveActiveRole($request);
        $teacherId = $request->user()?->teacher?->id;
        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();
        $selectedYearId = (string) $request->query('academic_year_id', 'all');

        $pertemuans = SupervisiPertemuan::with(['academicYear', 'jadwal.teacher.user', 'creator'])
            ->when($selectedYearId !== 'all' && $selectedYearId !== '', fn ($q) => $q->where('academic_year_id', (int) $selectedYearId))
            ->when($activeRole === 'supervisor', function ($q) use ($request, $teacherId): void {
                $q->where(function ($sub) use ($request, $teacherId): void {
                    $sub->where('created_by', $request->user()?->id);
                    if ($teacherId) {
                        $sub->orWhereHas('jadwal', fn ($j) => $j->where('supervisor_teacher_id', $teacherId));
                    }
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        return view('supervisi.pertemuan.index', [
            'pertemuans' => $pertemuans,
            'academicYears' => $academicYears,
            'selectedYearId' => $selectedYearId,
        ]);
    }

    public function create(Request $request): View
    {
        $activeRole = $this->resolveActiveRole($request);
        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();
        $activeYear = AcademicYear::activeSemester() ?? $academicYears->first();

        $jadwalId = $request->query('jadwal_id');
        $jadwal = $jadwalId ? SupervisiJadwal::find((int) $jadwalId) : null;
        if ($jadwal) {
            $this->ensureCanAccessJadwal($request, $jadwal, $activeRole);
        }

        $jenis = (string) $request->query('jenis', SupervisiPertemuan::JENIS_PERTEMUAN_AWAL);
        if (! array_key_exists($jenis, SupervisiPertemuan::JENIS_OPTIONS)) {
            $jenis = SupervisiPertemuan::JENIS_PERTEMUAN_AWAL;
        }

        $draft = $this->pertemuanService->defaultDraft($activeYear, $jadwal, $jenis);

        return view('supervisi.pertemuan.form', [
            'pertemuan' => new SupervisiPertemuan($draft + [
                'academic_year_id' => $jadwal?->academic_year_id ?? $activeYear?->id,
                'jadwal_id' => $jadwal?->id,
            ]),
            'academicYears' => $academicYears,
            'jadwals' => $this->availableJadwals($request, $activeRole),
            'isEdit' => false,
        ]);
    }

    public function store(StoreSupervisiPertemuanRequest $request): RedirectResponse
    {
        $activeRole = $this->resolveActiveRole($request);
        $data = $this->normalizePayload($request->validated());

        if (! empty($data['jadwal_id'])) {
            $jadwal = SupervisiJadwal::findOrFail((int) $data['jadwal_id']);
            $this->ensureCanAccessJadwal($request, $jadwal, $activeRole);
        }

        $data['created_by'] = $request->user()?->id;
        $pertemuan = SupervisiPertemuan::create($data);

        return redirect()
            ->route('supervisi.pertemuan.index')
            ->with('success', "Dokumen Pertemuan \"{$pertemuan->perihal}\" berhasil disimpan.");
    }

    public function edit(Request $request, SupervisiPertemuan $pertemuan): View
    {
        $activeRole = $this->resolveActiveRole($request);
        $this->ensureCanManagePertemuan($request, $pertemuan, $activeRole);

        return view('supervisi.pertemuan.form', [
            'pertemuan' => $pertemuan,
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(),
            'jadwals' => $this->availableJadwals($request, $activeRole),
            'isEdit' => true,
        ]);
    }

    public function update(StoreSupervisiPertemuanRequest $request, SupervisiPertemuan $pertemuan): RedirectResponse
    {
        $activeRole = $this->resolveActiveRole($request);
        $this->ensureCanManagePertemuan($request, $pertemuan, $activeRole);

        $data = $this->normalizePayload($request->validated());
        if (! empty($data['jadwal_id'])) {
            $jadwal = SupervisiJadwal::findOrFail((int) $data['jadwal_id']);
            $this->ensureCanAccessJadwal($request, $jadwal, $activeRole);
        }

        $pertemuan->update($data);

        return redirect()
            ->route('supervisi.pertemuan.index')
            ->with('success', "Dokumen Pertemuan \"{$pertemuan->perihal}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, SupervisiPertemuan $pertemuan): RedirectResponse
    {
        $activeRole = $this->resolveActiveRole($request);
        $this->ensureCanManagePertemuan($request, $pertemuan, $activeRole);

        $pertemuan->delete();

        return redirect()
            ->route('supervisi.pertemuan.index')
            ->with('success', 'Dokumen Pertemuan berhasil dihapus.');
    }

    public function print(Request $request, SupervisiPertemuan $pertemuan): View
    {
        $activeRole = $this->resolveActiveRole($request);
        $this->ensureCanManagePertemuan($request, $pertemuan, $activeRole);

        $bagian = (string) $request->query('bagian', 'semua');
        $payload = $this->pertemuanService->buildPrintPayload($pertemuan, $bagian);
        $payload['backUrl'] = route('supervisi.pertemuan.index');

        return view('supervisi.pdf.dokumen_pertemuan', $payload);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizePayload(array $data): array
    {
        $peserta = collect($data['daftar_hadir'] ?? [])
            ->filter(fn (array $row): bool => trim((string) ($row['nama'] ?? '')) !== '')
            ->map(fn (array $row): array => [
                'nama' => trim((string) $row['nama']),
                'nip' => trim((string) ($row['nip'] ?? '-')) ?: '-',
                'jabatan' => trim((string) ($row['jabatan'] ?? 'Guru')) ?: 'Guru',
                'hadir' => (bool) ($row['hadir'] ?? false),
            ])
            ->values()
            ->all();

        $data['daftar_hadir'] = $peserta;

        return $data;
    }

    private function resolveActiveRole(Request $request): ?string
    {
        $roles = EnsureSupervisiRole::resolveRoles($request->user());

        return EnsureSupervisiRole::resolveActiveRole($request, $roles);
    }

    private function availableJadwals(Request $request, ?string $activeRole)
    {
        $teacherId = $request->user()?->teacher?->id;

        return SupervisiJadwal::with(['teacher.user', 'schoolClass', 'subject'])
            ->when($activeRole === 'supervisor' && $teacherId, fn ($q) => $q->where('supervisor_teacher_id', $teacherId))
            ->orderByDesc('tanggal')
            ->limit(150)
            ->get();
    }

    private function ensureCanAccessJadwal(Request $request, SupervisiJadwal $jadwal, ?string $activeRole): void
    {
        if (in_array($activeRole, ['admin', 'kepala'], true)) {
            return;
        }

        if ($activeRole === 'supervisor' && (int) $jadwal->supervisor_teacher_id === (int) $request->user()?->teacher?->id) {
            return;
        }

        abort(403, 'Anda tidak berhak menautkan jadwal supervisi guru lain.');
    }

    private function ensureCanManagePertemuan(Request $request, SupervisiPertemuan $pertemuan, ?string $activeRole): void
    {
        if (in_array($activeRole, ['admin', 'kepala'], true)) {
            return;
        }

        $teacherId = $request->user()?->teacher?->id;
        if ($activeRole === 'supervisor') {
            if ((int) $pertemuan->created_by === (int) $request->user()?->id) {
                return;
            }
            if ($pertemuan->jadwal && $teacherId && (int) $pertemuan->jadwal->supervisor_teacher_id === (int) $teacherId) {
                return;
            }
        }

        abort(403, 'Anda tidak memiliki akses ke dokumen pertemuan ini.');
    }
}
