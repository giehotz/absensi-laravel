<?php

namespace App\Services\Ujian;

use App\Models\Cbt\CbtQuestionBank;
use App\Models\Cbt\CbtSchedule;
use App\Models\Ujian\UjianJadwal;
use App\Models\Ujian\UjianPeriode;
use App\Models\Ujian\UjianPeserta;
use Illuminate\Database\Eloquent\Builder;

class ExamPreflightService
{
    /**
     * Evaluasi kesiapan operasional periode ujian & CBT aktif dalam 4 pengecekan utama.
     *
     * @return array{
     *     has_periode: bool,
     *     periode: ?UjianPeriode,
     *     is_ready: bool,
     *     issue_count: int,
     *     checks: array<int, array{
     *         key: string,
     *         label: string,
     *         count: int,
     *         ok: bool,
     *         ok_text: string,
     *         fail_text: string,
     *         action_label: string,
     *         action_url: string
     *     }>
     * }
     */
    public function evaluate(?UjianPeriode $periode = null): array
    {
        $periode ??= UjianPeriode::query()->where('is_active', true)->orderByDesc('id')->first()
            ?? UjianPeriode::query()->orderByDesc('id')->first();

        if (! $periode) {
            return [
                'has_periode' => false,
                'periode' => null,
                'is_ready' => false,
                'issue_count' => 0,
                'checks' => [],
            ];
        }

        $unlinkedCbtCount = CbtSchedule::query()
            ->where('ujian_periode_id', $periode->id)
            ->whereNull('cbt_question_bank_id')
            ->count();

        $emptyBanksCount = CbtQuestionBank::query()
            ->whereHas('schedules', fn (Builder $q) => $q->where('ujian_periode_id', $periode->id))
            ->whereDoesntHave('questions')
            ->count();

        $unassignedPesertaCount = UjianPeserta::query()
            ->where('ujian_periode_id', $periode->id)
            ->where('is_eligible', true)
            ->where(function (Builder $q): void {
                $q->whereNull('ujian_ruang_id')
                    ->orWhereNull('sesi');
            })
            ->count();

        $unassignedPengawasCount = UjianJadwal::query()
            ->where('ujian_periode_id', $periode->id)
            ->whereDoesntHave('pengawas', fn (Builder $q) => $q->whereNotNull('pengawas_1_id'))
            ->count();

        $checks = [
            [
                'key' => 'unlinked_cbt_schedules',
                'label' => 'Penautan Bank Soal pada Jadwal CBT',
                'count' => $unlinkedCbtCount,
                'ok' => $unlinkedCbtCount === 0,
                'ok_text' => 'Semua jadwal CBT sudah memiliki Bank Soal.',
                'fail_text' => "{$unlinkedCbtCount} jadwal CBT belum ditautkan ke Bank Soal.",
                'action_label' => 'Atur Jadwal CBT',
                'action_url' => route('cbt.manage.jadwal.index'),
            ],
            [
                'key' => 'empty_banks',
                'label' => 'Kelengkapan Butir Soal Bank CBT',
                'count' => $emptyBanksCount,
                'ok' => $emptyBanksCount === 0,
                'ok_text' => 'Semua Bank Soal tertaut memiliki butir soal.',
                'fail_text' => "{$emptyBanksCount} Bank Soal tertaut masih kosong (0 soal).",
                'action_label' => 'Isi Bank Soal',
                'action_url' => route('cbt.manage.bank-soal.index'),
            ],
            [
                'key' => 'unassigned_peserta',
                'label' => 'Plotting Ruang & Sesi Peserta Aktif',
                'count' => $unassignedPesertaCount,
                'ok' => $unassignedPesertaCount === 0,
                'ok_text' => 'Semua peserta aktif sudah terplot ruang & sesi.',
                'fail_text' => "{$unassignedPesertaCount} peserta aktif belum mendapat ruang atau sesi.",
                'action_label' => 'Kelola Peserta & Ruang',
                'action_url' => route('ujian.kartu.index', ['periode_id' => $periode->id]),
            ],
            [
                'key' => 'unassigned_pengawas',
                'label' => 'Penugasan Pengawas Ruang Jadwal Ujian',
                'count' => $unassignedPengawasCount,
                'ok' => $unassignedPengawasCount === 0,
                'ok_text' => 'Semua jadwal ujian memiliki pengawas terplot.',
                'fail_text' => "{$unassignedPengawasCount} jadwal ujian belum memiliki pengawas.",
                'action_label' => 'Plot Pengawas',
                'action_url' => route('ujian.pengawas.index', ['periode_id' => $periode->id]),
            ],
        ];

        $issueCount = collect($checks)->sum('count');

        return [
            'has_periode' => true,
            'periode' => $periode,
            'is_ready' => $issueCount === 0,
            'issue_count' => $issueCount,
            'checks' => $checks,
        ];
    }
}
