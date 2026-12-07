@php
    use App\Models\Supervisi\SupervisiJenisPenilaian;

    $currentGroup = null;
@endphp

@foreach($forms as $f)
    @php
        $jenis = $f['jenis'];
        $rowGroupKey = (string) ($f['group_key'] ?? $jenis->groupKey());
        $rowGroupTitle = (string) ($f['group_title'] ?? SupervisiJenisPenilaian::labelForGroup($rowGroupKey));
        $aspects = $jenis->aspekPenilaians->values();
        $attachSignature = $loop->last && ! empty($trailingSignatureView ?? null);
        $mainAspects = $attachSignature && $aspects->isNotEmpty() ? $aspects->slice(0, -1) : $aspects;
        $tailAspect = $attachSignature && $aspects->isNotEmpty() ? $aspects->last() : null;
    @endphp

    @if($rowGroupKey !== $currentGroup)
        @php $currentGroup = $rowGroupKey; @endphp
        <div style="background: #cbd5e1; border: 1px solid #000; padding: 4px 8px; font-size: 9pt; font-weight: bold; color: #0f172a; margin: 10px 0 6px 0; page-break-after: avoid; break-after: avoid;">
            {{ $rowGroupTitle }}
        </div>
    @endif

    <div style="margin-bottom: {{ $attachSignature ? '0' : '10px' }};">
        <div style="background: #e2e8f0; border: 1px solid #000; padding: 4px 8px; font-size: 8.8pt; font-weight: bold; page-break-after: avoid; break-after: avoid;">
            {{ $f['nomor'] }}. [{{ $jenis->kode }}] {{ $jenis->nama }} — {{ $f['total_skor'] }}/{{ $f['skor_maksimal'] }} ({{ number_format((float) $f['nilai_akhir'], 2) }}% &middot; {{ $f['status_label'] }})
        </div>
        <table style="width: 100%; border-collapse: collapse; font-size: 8pt;">
            <thead style="display: table-header-group;">
                <tr style="background: #f8fafc;">
                    <th style="border: 1px solid #000; padding: 3px; width: 26px; text-align: center;">No</th>
                    <th style="border: 1px solid #000; padding: 3px; text-align: left; width: 44%;">Aspek &amp; Keterangan Indikator</th>
                    <th style="border: 1px solid #000; padding: 3px; width: 42px; text-align: center;">Skor</th>
                    <th style="border: 1px solid #000; padding: 3px; text-align: left;">Catatan Penilai</th>
                </tr>
            </thead>
            @if($mainAspects->isNotEmpty() || (! $attachSignature && $aspects->isEmpty()))
                <tbody>
                    @forelse($mainAspects as $aspekIdx => $aspek)
                        @php $d = $f['details_by_aspek']->get($aspek->id); @endphp
                        <tr style="page-break-inside: avoid; break-inside: avoid;">
                            <td style="border: 1px solid #000; padding: 3px; text-align: center; vertical-align: top;">
                                {{ $aspek->urutan ?? ($aspekIdx + 1) }}
                            </td>
                            <td style="border: 1px solid #000; padding: 3px; vertical-align: top;">
                                <div style="font-weight: bold;">{{ $aspek->nama_aspek }}</div>
                                @if($aspek->fokus_perilaku)
                                    <div style="font-size: 7.5pt; color: #475569; margin-top: 1px;">{{ $aspek->fokus_perilaku }}</div>
                                @endif
                            </td>
                            <td style="border: 1px solid #000; padding: 3px; text-align: center; font-weight: bold; vertical-align: top;">
                                {{ $d ? $d->skor : '-' }}
                            </td>
                            <td style="border: 1px solid #000; padding: 3px; vertical-align: top;">
                                {{ $d?->catatan ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="border: 1px solid #000; padding: 4px; text-align: center;">
                                Belum ada master aspek penilaian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            @endif

            @if($attachSignature)
                {{-- Baris terakhir tabel + tanda tangan digabung dalam satu tbody agar tidak terpisah di halaman baru --}}
                <tbody style="page-break-inside: avoid; break-inside: avoid;">
                    @if($tailAspect)
                        @php $d = $f['details_by_aspek']->get($tailAspect->id); @endphp
                        <tr>
                            <td style="border: 1px solid #000; padding: 3px; text-align: center; vertical-align: top;">
                                {{ $tailAspect->urutan ?? $aspects->count() }}
                            </td>
                            <td style="border: 1px solid #000; padding: 3px; vertical-align: top;">
                                <div style="font-weight: bold;">{{ $tailAspect->nama_aspek }}</div>
                                @if($tailAspect->fokus_perilaku)
                                    <div style="font-size: 7.5pt; color: #475569; margin-top: 1px;">{{ $tailAspect->fokus_perilaku }}</div>
                                @endif
                            </td>
                            <td style="border: 1px solid #000; padding: 3px; text-align: center; font-weight: bold; vertical-align: top;">
                                {{ $d ? $d->skor : '-' }}
                            </td>
                            <td style="border: 1px solid #000; padding: 3px; vertical-align: top;">
                                {{ $d?->catatan ?: '-' }}
                            </td>
                        </tr>
                    @else
                        <tr>
                            <td colspan="4" style="border: 1px solid #000; padding: 4px; text-align: center;">
                                Belum ada master aspek penilaian.
                            </td>
                        </tr>
                    @endif

                    @if($f['hasil']?->rekomendasi)
                        <tr>
                            <td colspan="4" style="border: 1px solid #000; padding: 4px 6px; font-size: 8pt;">
                                <strong>Rekomendasi:</strong> {{ $f['hasil']->rekomendasi }}
                            </td>
                        </tr>
                    @endif

                    <tr style="background: transparent;">
                        <td colspan="4" style="border: none; padding: 10px 0 0 0; background: transparent;">
                            @include($trailingSignatureView)
                        </td>
                    </tr>
                </tbody>
            @endif
        </table>
        @if(! $attachSignature && $f['hasil']?->rekomendasi)
            <div style="border: 1px solid #000; border-top: none; padding: 4px 6px; font-size: 8pt; page-break-inside: avoid; break-inside: avoid;">
                <strong>Rekomendasi:</strong> {{ $f['hasil']->rekomendasi }}
            </div>
        @endif
    </div>
@endforeach
