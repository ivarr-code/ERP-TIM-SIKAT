<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Billing Invoice — {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1d2d3e; font-size: 9.6px; margin: 22px; }
        .header { background: #1d2d3e; color: #fff; padding: 15px 18px; border-bottom: 4px solid #c89b3c; }
        .header table { width: 100%; }
        .company { font-size: 16px; font-weight: bold; color: #fde68a; letter-spacing: 0.6px; }
        .sub { font-size: 8.2px; color: #cbd5e1; margin-top: 2px; }
        .doc-title { font-size: 17px; font-weight: bold; text-align: right; }
        .doc-no { font-family: DejaVu Sans Mono, monospace; font-size: 11px; color: #fde68a; text-align: right; }
        .stamp {
            display: inline-block;
            padding: 3px 10px;
            border: 2px solid {{ $invoice->ar_status === 'PAID' ? '#107e3e' : ($invoice->ar_status === 'PARTIAL' ? '#0a6ed1' : '#e9730c') }};
            color: {{ $invoice->ar_status === 'PAID' ? '#107e3e' : ($invoice->ar_status === 'PARTIAL' ? '#0a6ed1' : '#b45309') }};
            font-weight: bold;
            font-size: 10px;
            letter-spacing: 1px;
            border-radius: 4px;
            margin-top: 4px;
        }
        .grid { width: 100%; margin-top: 14px; border-collapse: collapse; }
        .box { width: 49%; border: 1px solid #cbd5e1; padding: 10px; vertical-align: top; }
        .box-lbl { font-size: 7.8px; text-transform: uppercase; font-weight: bold; color: #0a6ed1; border-bottom: 1px solid #e2e8f0; padding-bottom: 3px; margin-bottom: 5px; }
        .items { width: 100%; margin-top: 14px; border-collapse: collapse; }
        .items th { background: #1d2d3e; color: #fff; font-size: 8px; text-transform: uppercase; padding: 6.5px; border: 1px solid #1d2d3e; }
        .items td { padding: 7px 6.5px; border: 1px solid #cbd5e1; font-size: 8.6px; vertical-align: top; }
        .items tr:nth-child(even) td { background: #f8fafc; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .right { text-align: right; }
        .center { text-align: center; }
        .totals { width: 46%; margin-left: 54%; margin-top: 10px; border-collapse: collapse; }
        .totals td { padding: 5px 8px; border: 1px solid #cbd5e1; font-size: 9.2px; }
        .totals .grand td { background: #1d2d3e; color: #fde68a; font-weight: bold; font-size: 10.5px; }
        .cert-box { margin-top: 16px; border: 1px solid #d6b669; background: #fffbeb; padding: 9px 12px; font-size: 8.4px; color: #78350f; }
        .footer { margin-top: 22px; border-top: 1px solid #cbd5e1; padding-top: 6px; font-size: 7.6px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td>
                    <div class="company">PT MEGAH ABADI</div>
                    <div class="sub">Fine Gold &amp; Silver Jewelry • Official Sales Invoice &amp; Certificate of Traceability</div>
                    <div class="sub">{{ $invoice->salesOrder->salesLocation->name }} ({{ $invoice->salesOrder->salesLocation->code }}) • {{ $invoice->salesOrder->salesLocation->address }}</div>
                </td>
                <td class="right">
                    <div class="doc-title">BILLING INVOICE</div>
                    <div class="doc-no">{{ $invoice->invoice_number }}</div>
                    <div style="font-size:7.8px; color:#cbd5e1;">SAP SD (VF01) • FI-AR Posted: YES</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="grid">
        <tr>
            <td class="box">
                <div class="box-lbl">Ditagihkan Kepada (Bill To)</div>
                <div style="font-size:11px; font-weight:bold;">{{ $invoice->customer->name }}</div>
                <div class="mono" style="font-size:8.2px; color:#475569;">{{ $invoice->customer->code }} • Segmen: {{ $invoice->customer->type }}</div>
                <div style="margin-top:3px; font-size:8.6px; color:#334155;">{{ $invoice->customer->address }}</div>
                <div style="font-size:8.4px; color:#475569;">Telp: {{ $invoice->customer->phone }}</div>
            </td>
            <td style="width:2%;"></td>
            <td class="box">
                <div class="box-lbl">Detail Dokumen &amp; Status AR</div>
                <table style="width:100%; font-size:8.6px;">
                    <tr><td>Tgl Invoice</td><td class="right mono"><strong>{{ $invoice->invoice_date->format('d M Y') }}</strong></td></tr>
                    <tr><td>Jatuh Tempo ({{ $invoice->customer->paymentTermLabel() }})</td><td class="right mono"><strong>{{ $invoice->due_date->format('d M Y') }}</strong></td></tr>
                    <tr><td>Ref. Sales Order</td><td class="right mono">{{ $invoice->salesOrder->so_number }}</td></tr>
                    <tr><td>Ref. Delivery / PGI</td><td class="right mono">{{ $invoice->delivery->delivery_number }}</td></tr>
                </table>
                <table style="width:100%; margin-top:6px; border-collapse:collapse;">
                    <tr>
                        <td style="vertical-align:middle;"><span class="stamp">AR STATUS: {{ $invoice->ar_status }}</span></td>
                        <td class="right" style="vertical-align:middle;"><div style="display:inline-block;">{!! $docBarcode !!}</div></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:4%;" class="center">No</th>
                <th style="width:24%;">Deskripsi Perhiasan / Material</th>
                <th style="width:20%;">Serial Number &amp; SPK</th>
                <th style="width:10%;" class="center">Kadar / Berat</th>
                <th style="width:22%;">Pricing Breakdown (VK11)</th>
                <th style="width:6%;" class="center">Qty</th>
                <th style="width:14%;" class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->salesOrder->items as $idx => $item)
                @php
                    $delItem = $invoice->delivery->items->firstWhere('so_item_id', $item->id);
                    $batch = $delItem?->batch ?? $item->batch;
                @endphp
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $item->material->name }}</strong><br>
                        <span class="mono" style="font-size:7.6px; color:#475569;">{{ $item->material->code }}</span>
                    </td>
                    <td class="mono" style="font-size:7.8px;">
                        <strong style="color:#0a6ed1;">{{ $batch?->serial_number ?? '-' }}</strong>
                        @if($batch?->spk_number)
                            <br><span style="color:#92400e; font-weight:bold;">SPK: {{ $batch->spk_number }}</span>
                        @endif
                    </td>
                    <td class="center mono" style="font-size:8px;">
                        {{ $item->purity > 0 ? $item->purity.' ('.$item->material->karatLabel().')' : 'Non-Logam' }}<br>
                        {{ $item->weight_gram > 0 ? \App\Support\ErpFormat::qty($item->weight_gram, 3).' g' : '-' }}
                    </td>
                    <td class="mono" style="font-size:7.5px; color:#334155;">
                        @if($item->purity > 0 && $item->metal_price_per_gram > 0)
                            Logam: {{ \App\Support\ErpFormat::rupiah($item->metalValue()) }}<br>
                            Ongkos: {{ \App\Support\ErpFormat::rupiah($item->making_charge) }}<br>
                            Batu: {{ \App\Support\ErpFormat::rupiah($item->stone_value) }}<br>
                            <span style="color:#64748b;">(Kurs: {{ \App\Support\ErpFormat::rupiah($item->metal_price_per_gram) }}/g)</span>
                        @else
                            Standar: {{ \App\Support\ErpFormat::rupiah($item->unit_price) }}
                        @endif
                    </td>
                    <td class="center mono"><strong>{{ \App\Support\ErpFormat::qty($item->qty) }}</strong><br>{{ $item->material->base_uom }}</td>
                    <td class="right mono"><strong>{{ \App\Support\ErpFormat::rupiah($item->subtotal) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr class="grand">
            <td>GRAND TOTAL TAGIHAN</td>
            <td class="right mono">{{ \App\Support\ErpFormat::rupiah($invoice->total_amount) }}</td>
        </tr>
        <tr>
            <td>Jumlah Telah Dibayar {{ $invoice->payment_method ? '('.$invoice->payment_method.')' : '' }}</td>
            <td class="right mono" style="color:#107e3e; font-weight:bold;">{{ \App\Support\ErpFormat::rupiah($invoice->paid_amount) }}</td>
        </tr>
        <tr>
            <td><strong>Sisa Piutang (AR Outstanding)</strong></td>
            <td class="right mono" style="font-weight:bold; color:{{ $invoice->outstandingAmount() > 0 ? '#b45309' : '#107e3e' }};">{{ \App\Support\ErpFormat::rupiah($invoice->outstandingAmount()) }}</td>
        </tr>
    </table>

    <div class="cert-box">
        <strong>Jaminan Keaslian &amp; Traceability PT Megah Abadi:</strong>
        Setiap perhiasan pada faktur ini terhubung langsung dengan nomor serial batch &amp; SPK produksi asli pada database ERP terpusat MM–SD. Simpan faktur ini untuk keperluan buyback, pembersihan gratis, atau garansi kadar.<br>
        <strong>Pembayaran Transfer:</strong> Bank BCA a.n. <strong>PT Megah Abadi</strong> — No. Rek <span class="mono"><strong>882-0991-775</strong></span> (cantumkan {{ $invoice->invoice_number }}).
    </div>

    <div class="footer">
        Terima kasih atas kepercayaan Anda berbelanja di PT Megah Abadi • SAP-Style ERP Integrated MM &amp; SD • Dicetak: {{ now()->format('d M Y H:i') }} WIB
    </div>
</body>
</html>
