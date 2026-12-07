@php
    $showNip = $showNip ?? true;
@endphp
@if(!empty($isPolos) && $isPolos)
    <div style="height: 48px;"></div>
@elseif(!empty($sig) && !empty($qr))
    <div style="margin: 3px auto;">
        <img src="{{ $qr }}" alt="QR TTD" style="width: 54px; height: 54px; margin: 0 auto; display: block; border: 1px solid #cbd5e1; padding: 2px; background: #fff;">
        <div style="font-size: 7pt; color: #166534; font-weight: bold; margin-top: 2px;">Ditandatangani Elektronik</div>
        <div style="font-size: 6.8pt; color: #475569;">Tgl: {{ $sig->tanggal_ttd->format('d/m/Y') }}</div>
    </div>
@else
    <div style="height: 48px; display: flex; align-items: center; justify-content: center; border: 1px dashed #cbd5e1; margin: 3px 6px; color: #94a3b8; font-size: 7.5pt; font-style: italic;">
        [ Belum Ditandatangani ]
    </div>
@endif
<div style="font-size: 8.5pt; font-weight: bold; text-decoration: underline; line-height: 1.25;">{{ $nama }}</div>
@if($showNip)
    <div style="font-size: 7.8pt; color: #334155;">NIP: {{ $nip ?: '-' }}</div>
@endif
