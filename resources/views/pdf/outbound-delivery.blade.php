<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Jalan — {{ $delivery->delivery_number }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1d2d3e; font-size: 10px; margin: 22px; }
        .header { background: #1d2d3e; color: #fff; padding: 14px 18px; border-bottom: 4px solid {{ $delivery->delivery_type === 'STO' ? '#e9730c' : '#0a6ed1' }}; }
        .header table { width: 100%; }
        .company { font-size: 15px; font-weight: bold; color: #fde68a; }
        .sub { font-size: 8.5px; color: #cbd5e1; margin-top: 2px; }
        .doc-title { font-size: 15px; font-weight: bold; text-align: right; }
        .doc-no { font-family: DejaVu Sans Mono, monospace; font-size: 11px; color: #fde68a; text-align: right; }
        .info { width: 100%; margin-top: 14px; border-collapse: collapse; }
        .box { width: 49%; border: 1px solid #cbd5e1; padding: 10px; vertical-align: top; }
        .box-lbl { font-size: 8px; text-transform: uppercase; font-weight: bold; color: {{ $delivery->delivery_type === 'STO' ? '#e9730c' : '#0a6ed1' }}; border-bottom: 1px solid #e2e8f0; padding-bottom: 3px; margin-bottom: 5px; }
        .items { width: 100%; margin-top: 14px; border-collapse: collapse; }
        .items th { background: #1d2d3e; color: #fff; font-size: 8.5px; text-transform: uppercase; padding: 7px; border: 1px solid #1d2d3e; }
        .items td { padding: 7px; border: 1px solid #cbd5e1; font-size: 9px; vertical-align: middle; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .right { text-align: right; }
        .center { text-align: center; }
        .badge { display: inline-block; padding: 2px 7px; border-radius: 3px; font-size: 8px; font-weight: bold; background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .sigs { width: 100%; margin-top: 36px; border-collapse: collapse; }
        .sigs td { width: 33.3%; text-align: center; font-size: 9px; }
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
                    <div class="sub">OUTBOUND DELIVERY / SURAT JALAN RESMI ({{ $delivery->delivery_type === 'STO' ? 'TRANSFER ANTAR CABANG — STO' : 'PENGIRIMAN PELANGGAN — SO' }})</div>
                    <div class="sub">Jl. Industri Raya No. 88, Cikarang • Integrated MM &amp; SD ERP</div>
                </td>
                <td class="right">
                    <div class="doc-title">SURAT JALAN</div>
                    <div class="doc-no">{{ $delivery->delivery_number }}</div>
                    <div style="font-size:8px; color:#cbd5e1;">T-Code: VL01N • PGI: {{ $delivery->pgi_status }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="info">
        <tr>
            <td class="box">
                <div class="box-lbl">Lokasi Pengirim (From Plant)</div>
                <div style="font-size:11px; font-weight:bold;">{{ $delivery->fromLocation->name }} ({{ $delivery->fromLocation->code }})</div>
                <div style="font-size:8.8px; color:#334155; margin-top:3px;">{{ $delivery->fromLocation->address }}</div>
                <div style="font-size:8.5px; color:#475569; margin-top:5px;">
                    <strong>Tgl Kirim:</strong> <span class="mono">{{ $delivery->delivery_date->format('d M Y') }}</span>
                    @if($delivery->pgi_at) • <strong>PGI:</strong> <span class="mono">{{ $delivery->pgi_at->format('d/m/Y H:i') }}</span> @endif
                </div>
            </td>
            <td style="width:2%;"></td>
            <td class="box">
                <div class="box-lbl">{{ $delivery->delivery_type === 'STO' ? 'Lokasi Penerima (Cabang / STO)' : 'Penerima / Customer' }}</div>
                @if($delivery->delivery_type === 'STO' && $delivery->toLocation)
                    <div style="font-size:11px; font-weight:bold;">{{ $delivery->toLocation->name }} ({{ $delivery->toLocation->code }})</div>
                    <div style="font-size:8.8px; color:#334155; margin-top:3px;">{{ $delivery->toLocation->address }}</div>
                    <div style="font-size:8.5px; margin-top:4px;">Ref STO: <strong class="mono">{{ $reference?->sto_number }}</strong></div>
                @elseif($reference)
                    <div style="font-size:11px; font-weight:bold;">{{ $reference->customer->name }}</div>
                    <div style="font-size:8.8px; color:#334155; margin-top:3px;">{{ $reference->customer->address }}</div>
                    <div style="font-size:8.5px; margin-top:4px;">Telp: {{ $reference->customer->phone }} • Ref SO: <strong class="mono">{{ $reference->so_number }}</strong></div>
                @endif
                <div style="text-align:right; margin-top:6px;">
                    <img src="{{ $docBarcode }}" style="height:24px;" alt="{{ $delivery->delivery_number }}">
                </div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:5%;" class="center">No</th>
                <th style="width:24%;">Material &amp; Spesifikasi</th>
                <th style="width:22%;">Serial / Batch Number</th>
                <th style="width:14%;">Ref SPK</th>
                <th style="width:12%;" class="right">Qty Kirim</th>
                <th style="width:23%;" class="center">Barcode Scan Verifikasi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($delivery->items as $i => $di)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td>
                        <strong class="mono">{{ $di->material->code }}</strong><br>
                        {{ $di->material->name }}
                        @if($di->material->purity > 0)
                            <br><span style="font-size:7.8px;color:#475569;">Kadar {{ $di->material->karatLabel() }} • {{ \App\Support\ErpFormat::qty($di->batch?->actual_weight_gram ?: $di->material->standard_weight_gram, 3) }} g</span>
                        @endif
                    </td>
                    <td class="mono"><strong>{{ $di->batch?->serial_number ?? 'Belum di-pick' }}</strong></td>
                    <td class="mono" style="color:#92400e; font-weight:bold;">{{ $di->batch?->spk_number ?? '-' }}</td>
                    <td class="right mono">
                        <strong>{{ \App\Support\ErpFormat::qty($di->qty_picked > 0 ? $di->qty_picked : $di->qty_required) }}</strong> {{ $di->material->base_uom }}
                        @if($di->material->has_dual_uom && ($di->alt_qty_picked ?: $di->alt_qty_required))
                            <br><span style="font-size:7.8px;color:#6b21a8;">({{ \App\Support\ErpFormat::qty($di->alt_qty_picked ?: $di->alt_qty_required, 2) }} {{ $di->material->alt_uom }})</span>
                        @endif
                    </td>
                    <td class="center">
                        @if(isset($itemBarcodes[$di->id]))
                            <img src="{{ $itemBarcodes[$di->id] }}" style="max-width:145px; height:22px;" alt="barcode">
                            <div class="mono" style="font-size:6.8px;">{{ $di->batch->barcode }}</div>
                        @else
                            <span style="color:#94a3b8; font-size:8px;">-</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-top:12px; padding:9px 11px; background:#f8fafc; border:1px solid #cbd5e1; font-size:8.8px;">
        <strong>Status Picking:</strong> <span class="badge">{{ $delivery->picking_status }}</span>
        &nbsp;&nbsp;<strong>Status PGI:</strong> <span class="badge">{{ $delivery->pgi_status }}</span>
        @if($delivery->delivery_type === 'STO')
            <div style="margin-top:5px; color:#92400e;"><strong>Instruksi Cabang Penerima:</strong> Setelah barang diterima dalam keadaan segel utuh, scan barcode di atas melalui menu <strong>MIGO → GR from STO</strong> untuk memindahkan stok dari In-Transit menjadi Available.</div>
        @endif
        @if($delivery->notes)
            <div style="margin-top:4px; color:#475569;">Catatan: {{ $delivery->notes }}</div>
        @endif
    </div>

    <table class="sigs">
        <tr>
            <td>
                Pengirim / Gudang (PGI),
                <div class="sig-space"></div>
                <div class="sig-line"></div>
                <strong>{{ $delivery->pgiUser?->name ?? $delivery->creator?->name ?? 'Petugas Gudang' }}</strong>
            </td>
            <td>
                Kurir / Pengantar Bersegel,
                <div class="sig-space"></div>
                <div class="sig-line"></div>
                ( Nama &amp; Tanda Tangan )
            </td>
            <td>
                Diterima Dengan Baik Oleh,
                <div class="sig-space"></div>
                <div class="sig-line"></div>
                <strong>{{ $delivery->delivery_type === 'STO' ? ($delivery->toLocation?->name ?? 'Cabang') : ($reference?->customer->name ?? 'Customer') }}</strong>
            </td>
        </tr>
    </table>

    <div class="footer">
        PT Megah Abadi — SAP-Style ERP Outbound Delivery (VL01N) • Dicetak: {{ now()->format('d M Y H:i') }} WIB
    </div>
</body>
</html>
