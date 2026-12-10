<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1d2d3e; margin: 18px; font-size: 10px; }
        .sheet-header { border-bottom: 2px solid #1d2d3e; padding-bottom: 6px; margin-bottom: 14px; }
        .sheet-title { font-size: 13px; font-weight: bold; color: #1d2d3e; }
        .sheet-sub { font-size: 9px; color: #64748b; }
        .grid { width: 100%; border-collapse: separate; border-spacing: 10px; }
        .sticker {
            width: 48%;
            border: 1.5px dashed #1d2d3e;
            border-radius: 6px;
            padding: 10px 12px;
            vertical-align: top;
            background: #ffffff;
        }
        .brand {
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 1px;
            color: #1d2d3e;
            border-bottom: 2px solid #c89b3c;
            padding-bottom: 3px;
            margin-bottom: 6px;
        }
        .type-tag {
            float: right;
            background: #1d2d3e;
            color: #fde68a;
            font-size: 7.5px;
            padding: 1px 5px;
            border-radius: 2px;
        }
        .mat-name { font-size: 10.5px; font-weight: bold; color: #0f172a; margin-bottom: 3px; }
        .specs { font-size: 8.5px; color: #334155; margin-bottom: 7px; line-height: 1.4; }
        .barcode-wrap { text-align: center; padding: 6px 4px 3px; border: 1px solid #e2e8f0; border-radius: 4px; background: #fff; }
        .barcode-wrap img { max-width: 100%; height: 42px; }
        .serial { font-family: DejaVu Sans Mono, monospace; font-size: 9.5px; font-weight: bold; letter-spacing: 0.6px; margin-top: 3px; color: #1d2d3e; }
        .spk { font-family: DejaVu Sans Mono, monospace; font-size: 8px; color: #92400e; font-weight: bold; }
        .meta { font-size: 7.5px; color: #64748b; margin-top: 5px; }
    </style>
</head>
<body>
    <div class="sheet-header">
        <div class="sheet-title">PT MEGAH ABADI — LABEL BARCODE STIKER PERHIASAN &amp; MATERIAL</div>
        <div class="sheet-sub">
            Standard: Code 128 (1D) • Dicetak: {{ now()->format('d M Y H:i') }} WIB
            @isset($grNumber) • Sumber: {{ $grNumber }} @endisset
            • Format stiker siap potong (thermal / A4 sticker)
        </div>
    </div>

    <table class="grid">
        @forelse(array_chunk($labels, 2) as $pair)
            <tr>
                @foreach($pair as $lbl)
                    @php
                        $b = $lbl['batch'];
                        $m = $lbl['material'];
                    @endphp
                    <td class="sticker">
                        <div class="brand">
                            <span class="type-tag">{{ $m->type }} • {{ $m->code }}</span>
                            PT MEGAH ABADI JEWELRY
                        </div>
                        <div class="mat-name">{{ $m->name }}</div>
                        <div class="specs">
                            <strong>Kadar:</strong> {{ $m->purity > 0 ? $m->karatLabel() : 'Batu / Non-Logam' }}
                            &nbsp;|&nbsp;
                            <strong>Berat:</strong> {{ ($b->actual_weight_gram ?: $m->standard_weight_gram) > 0 ? \App\Support\ErpFormat::qty($b->actual_weight_gram ?: $m->standard_weight_gram, 3).' g' : '-' }}
                            @if($lbl['alt_label'])
                                &nbsp;|&nbsp; <strong>Karat:</strong> {{ $lbl['alt_label'] }}
                            @endif
                            @if($lbl['qty_label'])
                                <br><strong>Qty Batch:</strong> {{ $lbl['qty_label'] }}
                            @endif
                            @if($b->spk_number)
                                <br><span class="spk">Ref SPK: {{ $b->spk_number }}</span>
                            @endif
                        </div>
                        <div class="barcode-wrap">
                            <img src="{{ $lbl['barcode_img'] }}" alt="{{ $b->barcode }}">
                            <div class="serial">{{ $b->serial_number }}</div>
                        </div>
                        <div class="meta">
                            Tgl Terima: {{ $b->received_at?->format('d/m/Y') ?? now()->format('d/m/Y') }}
                            @if($b->supplier) • Vendor: {{ $b->supplier->code }} @endif
                        </div>
                    </td>
                @endforeach
                @if(count($pair) === 1)
                    <td style="width:48%; border: 1px dashed #cbd5e1; border-radius:6px; text-align:center; color:#cbd5e1; font-size:9px; vertical-align:middle;">
                        (Slot Stiker Cadangan)
                    </td>
                @endif
            </tr>
        @empty
            <tr><td style="padding:20px; text-align:center; color:#64748b;">Tidak ada label barcode yang valid untuk dicetak.</td></tr>
        @endforelse
    </table>

    {{-- Also render a duplicate compact 3-up jewelry tag row for single batch convenience --}}
    @if(count($labels) === 1)
        @php $lbl = $labels[0]; $b = $lbl['batch']; $m = $lbl['material']; @endphp
        <div style="margin-top: 20px; font-size: 9px; color:#64748b; border-top:1px solid #e2e8f0; padding-top:8px;">
            Salinan Mini Tag Etalase (3-up):
        </div>
        <table class="grid">
            <tr>
                @for($i = 0; $i < 3; $i++)
                    <td class="sticker" style="width:31%; padding:7px;">
                        <div class="brand" style="font-size:6.8px;">PT MEGAH ABADI • {{ $m->purity > 0 ? $m->purity : 'GEM' }}</div>
                        <div style="font-size:8px; font-weight:bold; margin-bottom:2px;">{{ \Illuminate\Support\Str::limit($m->name, 26) }}</div>
                        <div style="font-size:7px; color:#475569; margin-bottom:4px;">
                            {{ ($b->actual_weight_gram ?: $m->standard_weight_gram) > 0 ? \App\Support\ErpFormat::qty($b->actual_weight_gram ?: $m->standard_weight_gram, 2).'g' : '' }}
                            {{ $lbl['alt_label'] ? ' / '.$lbl['alt_label'] : '' }}
                            {{ $b->spk_number ? ' • '.$b->spk_number : '' }}
                        </div>
                        <div style="text-align:center;">
                            <img src="{{ $lbl['barcode_img'] }}" style="width:100%; height:28px;" alt="{{ $b->barcode }}">
                            <div style="font-family:DejaVu Sans Mono,monospace; font-size:6.8px; font-weight:bold;">{{ $b->serial_number }}</div>
                        </div>
                    </td>
                @endfor
            </tr>
        </table>
    @endif
</body>
</html>
