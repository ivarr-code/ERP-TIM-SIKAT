<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $po->po_number }} — Purchase Order</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1d2d3e; font-size: 10px; margin: 22px; }
        .header { background: #1d2d3e; color: #fff; padding: 14px 18px; border-bottom: 4px solid #c89b3c; }
        .header table { width: 100%; }
        .company { font-size: 15px; font-weight: bold; color: #fde68a; letter-spacing: 0.5px; }
        .company-sub { font-size: 8.5px; color: #cbd5e1; margin-top: 2px; }
        .doc-title { font-size: 16px; font-weight: bold; text-align: right; letter-spacing: 0.5px; }
        .doc-no { font-family: DejaVu Sans Mono, monospace; font-size: 11px; color: #fde68a; text-align: right; }
        .info-grid { width: 100%; margin-top: 14px; border-collapse: collapse; }
        .info-box { width: 49%; border: 1px solid #cbd5e1; padding: 10px; vertical-align: top; }
        .box-label { font-size: 8px; text-transform: uppercase; font-weight: bold; color: #107e3e; border-bottom: 1px solid #e2e8f0; padding-bottom: 3px; margin-bottom: 5px; }
        .meta-bar { width: 100%; margin-top: 10px; border-collapse: collapse; background: #f1f5f9; border: 1px solid #cbd5e1; }
        .meta-bar td { padding: 6px 10px; font-size: 9px; border-right: 1px solid #cbd5e1; }
        .items { width: 100%; margin-top: 14px; border-collapse: collapse; }
        .items th { background: #1d2d3e; color: #fff; font-size: 8.5px; text-transform: uppercase; padding: 7px 8px; border: 1px solid #1d2d3e; }
        .items td { padding: 7px 8px; border: 1px solid #cbd5e1; font-size: 9.2px; vertical-align: top; }
        .items tr:nth-child(even) td { background: #f8fafc; }
        .right { text-align: right; }
        .center { text-align: center; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .total-row td { background: #ecfdf5 !important; font-weight: bold; font-size: 10.5px; color: #065f46; }
        .notes { margin-top: 14px; border: 1px solid #cbd5e1; background: #f8fafc; padding: 9px 11px; font-size: 9px; }
        .sigs { width: 100%; margin-top: 34px; border-collapse: collapse; }
        .sigs td { width: 33.3%; text-align: center; font-size: 9px; vertical-align: top; }
        .sig-space { height: 55px; }
        .sig-line { border-top: 1px solid #1d2d3e; width: 78%; margin: 0 auto 3px; }
        .footer { margin-top: 24px; border-top: 1px solid #cbd5e1; padding-top: 6px; font-size: 7.8px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td>
                    <div class="company">PT MEGAH ABADI</div>
                    <div class="company-sub">Gold &amp; Silver Jewelry Manufacturing &amp; Retail</div>
                    <div class="company-sub">Jl. Industri Raya No. 88, Kawasan Pergudangan Cikarang, Bekasi • Telp: (021) 8990-4500</div>
                </td>
                <td class="right">
                    <div class="doc-title">PURCHASE ORDER</div>
                    <div class="doc-no">{{ $po->po_number }}</div>
                    <div style="font-size:8px; color:#cbd5e1; margin-top:2px;">SAP MM Module (ME21N / ME23N)</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="info-grid">
        <tr>
            <td class="info-box">
                <div class="box-label">Kepada Vendor / Supplier</div>
                <div style="font-size:11px; font-weight:bold;">{{ $po->supplier->name }}</div>
                <div class="mono" style="font-size:8.5px; color:#475569;">Kode: {{ $po->supplier->code }} • Lead Time: {{ $po->supplier->lead_time_days }} hari</div>
                <div style="margin-top:4px; font-size:9px; color:#334155;">{{ $po->supplier->address }}</div>
                <div style="font-size:8.8px; color:#475569; margin-top:2px;">Telp: {{ $po->supplier->phone }} • Email: {{ $po->supplier->email }}</div>
            </td>
            <td style="width:2%;"></td>
            <td class="info-box">
                <div class="box-label">Alamat Pengiriman (Ship To)</div>
                <div style="font-size:11px; font-weight:bold;">{{ $po->destinationLocation->name }} ({{ $po->destinationLocation->code }})</div>
                <div style="margin-top:4px; font-size:9px; color:#334155;">{{ $po->destinationLocation->address }}</div>
                <div style="margin-top:8px; text-align:right;">
                    <img src="{{ $docBarcode }}" style="height:26px;" alt="{{ $po->po_number }}">
                </div>
            </td>
        </tr>
    </table>

    <table class="meta-bar">
        <tr>
            <td><strong>Tanggal PO:</strong><br><span class="mono">{{ $po->order_date->format('d M Y') }}</span></td>
            <td><strong>Jatuh Tempo Kirim (Due Date):</strong><br><span class="mono" style="{{ $po->isOverdue() ? 'color:#bb0000; font-weight:bold;' : '' }}">{{ $po->due_date->format('d M Y') }}</span></td>
            <td><strong>Referensi PR:</strong><br><span class="mono">{{ $po->purchaseRequisition?->pr_number ?? 'Direct PO' }}</span></td>
            <td><strong>Status PO:</strong><br><span class="mono">{{ $po->status }}</span></td>
            <td style="border-right:none;"><strong>Mata Uang:</strong><br><span class="mono">IDR (Rupiah)</span></td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:5%;" class="center">No</th>
                <th style="width:16%;">Kode Material</th>
                <th style="width:31%;">Deskripsi Material</th>
                <th style="width:12%;" class="right">Qty Order</th>
                <th style="width:10%;" class="right">Dual UOM</th>
                <th style="width:13%;" class="right">Harga Satuan</th>
                <th style="width:13%;" class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($po->items as $idx => $it)
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td class="mono"><strong>{{ $it->material->code }}</strong><br><span style="font-size:8px;color:#64748b;">{{ $it->material->type }}</span></td>
                    <td>
                        <strong>{{ $it->material->name }}</strong>
                        @if($it->material->purity > 0)
                            <br><span style="font-size:8px;color:#475569;">Kadar: {{ $it->material->karatLabel() }} • Berat Std: {{ \App\Support\ErpFormat::qty($it->material->standard_weight_gram, 3) }} g</span>
                        @endif
                    </td>
                    <td class="right mono">{{ \App\Support\ErpFormat::qty($it->qty_ordered) }} {{ $it->material->base_uom }}</td>
                    <td class="right mono">
                        @if($it->material->has_dual_uom && $it->alt_qty_ordered)
                            {{ \App\Support\ErpFormat::qty($it->alt_qty_ordered, 2) }} {{ $it->material->alt_uom }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="right mono">{{ \App\Support\ErpFormat::rupiah($it->unit_price) }}</td>
                    <td class="right mono"><strong>{{ \App\Support\ErpFormat::rupiah($it->subtotal) }}</strong></td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="6" class="right">GRAND TOTAL PURCHASE ORDER (IDR)</td>
                <td class="right mono">{{ \App\Support\ErpFormat::rupiah($po->total_amount) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="notes">
        <strong>Syarat &amp; Catatan Pengiriman:</strong><br>
        1. Harap cantumkan nomor <strong>{{ $po->po_number }}</strong> pada Surat Jalan dan Faktur Tagihan (diperlukan untuk proses 3-Way Match MIRO).<br>
        2. Seluruh pengiriman logam mulia/batu permata wajib disertai kemasan bersegel &amp; lulus inspeksi QC kadar/berat saat Goods Receipt (MIGO).<br>
        @if($po->notes)
            3. {{ $po->notes }}
        @endif
    </div>

    <table class="sigs">
        <tr>
            <td>
                Dibuat Oleh (Purchasing MM),
                <div class="sig-space"></div>
                <div class="sig-line"></div>
                <strong>{{ $po->creator?->name ?? 'Purchasing Staff' }}</strong>
            </td>
            <td>
                Disetujui Oleh (Manager MM),
                <div class="sig-space"></div>
                <div class="sig-line"></div>
                <strong>Budi Santoso</strong>
            </td>
            <td>
                Konfirmasi Vendor / Supplier,
                <div class="sig-space"></div>
                <div class="sig-line"></div>
                <strong>{{ $po->supplier->name }}</strong>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dokumen ini diterbitkan secara elektronik oleh SAP-Style ERP — PT Megah Abadi • Dicetak: {{ now()->format('d M Y H:i') }} WIB
    </div>
</body>
</html>
