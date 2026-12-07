@if(!empty($isDraft) && $isDraft)
    <div class="pointer-events-none fixed inset-0 flex items-center justify-center opacity-10 select-none z-0">
        <div class="border-4 border-dashed border-rose-700 text-rose-700 font-black text-3xl px-6 py-3 -rotate-12 uppercase tracking-widest">
            DRAFT / BELUM DISAHKAN
        </div>
    </div>
@endif

@php
    $tanggalDokumenCarbon = $signatures['supervisor']?->tanggal_ttd
        ?? $signatures['kepala']?->tanggal_ttd
        ?? $jadwal->tanggal
        ?? now();
    $tanggalDokumen = $tanggalDokumenCarbon->locale('id')->isoFormat('D MMMM Y');
    $tanggalDokumenIso = $tanggalDokumenCarbon->format('Y-m-d');
@endphp

<table style="width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 8.5pt; position: relative; z-index: 1; page-break-inside: avoid; break-inside: avoid; page-break-before: avoid; break-before: avoid;">
    <tr>
        <td style="width: 34%; border: none; text-align: center; vertical-align: bottom; padding: 2px 4px 0;">
            <div>Guru yang Disupervisi,</div>
        </td>
        <td style="width: 32%; border: none;"></td>
        <td style="width: 34%; border: none; text-align: center; vertical-align: bottom; padding: 2px 4px 0;">
            <div>{{ $kotaMadrasah ?? 'Madrasah' }}, <span class="js-print-date" data-date="{{ $tanggalDokumenIso }}">{{ $tanggalDokumen }}</span></div>
            <div>Supervisor Penilai,</div>
        </td>
    </tr>
    <tr>
        <td style="width: 34%; border: none; text-align: center; vertical-align: bottom; padding: 0 4px;">
            @include('supervisi.pdf.partials.single_signature', [
                'sig' => $signatures['guru'] ?? null,
                'qr' => $qrDataUris['guru'] ?? null,
                'nama' => $jadwal->teacher?->user?->name ?? 'Guru',
                'nip' => $jadwal->teacher?->nip ?? '-',
                'isPolos' => $isPolos ?? false,
                'showNip' => false,
            ])
        </td>
        <td style="width: 32%; border: none;"></td>
        <td style="width: 34%; border: none; text-align: center; vertical-align: bottom; padding: 0 4px;">
            @include('supervisi.pdf.partials.single_signature', [
                'sig' => $signatures['supervisor'] ?? null,
                'qr' => $qrDataUris['supervisor'] ?? null,
                'nama' => $jadwal->supervisor_display_name,
                'nip' => $jadwal->supervisor_nip ?? '-',
                'isPolos' => $isPolos ?? false,
                'showNip' => false,
            ])
        </td>
    </tr>
    <tr>
        <td style="width: 34%; border: none; text-align: center; vertical-align: top; padding: 0 4px;">
            <div style="font-size: 7.8pt; color: #334155;">NIP: {{ $jadwal->teacher?->nip ?: '-' }}</div>
        </td>
        <td style="width: 32%; border: none; text-align: center; vertical-align: top; padding: 0 4px;">
            <div style="font-size: 8.5pt;">Mengetahui,</div>
        </td>
        <td style="width: 34%; border: none; text-align: center; vertical-align: top; padding: 0 4px;">
            <div style="font-size: 7.8pt; color: #334155;">NIP: {{ $jadwal->supervisor_nip ?: '-' }}</div>
        </td>
    </tr>
    <tr>
        <td colspan="3" style="border: none; text-align: center; vertical-align: top; padding: 0 4px;">
            <div style="max-width: 240px; margin: 0 auto;">
                <div>Kepala Madrasah,</div>
                @include('supervisi.pdf.partials.single_signature', [
                    'sig' => $signatures['kepala'] ?? null,
                    'qr' => $qrDataUris['kepala'] ?? null,
                    'nama' => $namaKepala ?? 'Kepala Madrasah',
                    'nip' => $nipKepala ?? '-',
                    'isPolos' => $isPolos ?? false,
                    'showNip' => true,
                ])
            </div>
        </td>
    </tr>
</table>
