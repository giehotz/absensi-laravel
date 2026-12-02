<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Controller;
use App\Models\Ujian\UjianPeriode;
use App\Services\Cbt\TokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TokenController extends Controller
{
    public function __construct(
        private readonly TokenService $tokenService,
    ) {}

    public function index(Request $request): View
    {
        $periodes = UjianPeriode::query()->orderByDesc('is_active')->orderByDesc('id')->get();
        $activePeriode = $periodes->firstWhere('is_active', true) ?? $periodes->first();
        $selectedPeriodeId = $request->filled('ujian_periode_id')
            ? $request->integer('ujian_periode_id')
            : ($activePeriode?->id ? (int) $activePeriode->id : null);

        $token = $this->tokenService->getValidToken($selectedPeriodeId);
        $canManage = $request->user()?->isAdmin() || $request->user()?->isPanitiaUjian();

        return view('cbt.token.index', compact(
            'token',
            'periodes',
            'selectedPeriodeId',
            'canManage'
        ));
    }

    public function generate(Request $request): RedirectResponse
    {
        if (! $request->user()?->isAdmin() && ! $request->user()?->isPanitiaUjian()) {
            abort(403, 'Hanya Admin atau Panitia Ujian yang dapat mengelola token CBT.');
        }

        $validated = $request->validate([
            'ujian_periode_id' => ['nullable', 'exists:ujian_periode,id'],
            'interval_minutes' => ['nullable', 'integer', 'min:1', 'max:180'],
            'action_type' => ['nullable', 'in:regenerate,settings'],
        ]);

        $periodeId = isset($validated['ujian_periode_id']) ? (int) $validated['ujian_periode_id'] : null;
        $isAuto = $request->boolean('is_auto');
        $interval = (int) ($validated['interval_minutes'] ?? 15);

        if (($validated['action_type'] ?? 'regenerate') === 'settings') {
            $this->tokenService->updateSettings($periodeId, $isAuto, $interval);

            return back()->with('success', 'Pengaturan auto-refresh token berhasil diperbarui.');
        }

        $token = $this->tokenService->regenerate($periodeId, $isAuto, $interval);

        return back()->with('success', "Token CBT baru berhasil dibuat: {$token->token}");
    }
}
