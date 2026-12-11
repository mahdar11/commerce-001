{{-- Invoice A4 untuk dompdf: tabel saja, tanpa flexbox atau grid. --}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Invoice {{ $invoice->number }}</title>
<style>
    @page { size: A4 portrait; margin: 16mm 16mm 18mm; }
    body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #171717; line-height: 1.4; }
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: top; padding: 0; }
    .muted { color: #525252; }
    .small { font-size: 8pt; }
    .shop { font-size: 15pt; font-weight: bold; }
    .title { font-size: 18pt; font-weight: bold; letter-spacing: 1pt; text-align: right; }
    .stamp { display: inline-block; margin-top: 2mm; padding: 1mm 3mm; border: 0.5mm solid #15803d; color: #15803d; font-weight: bold; letter-spacing: 1pt; }
    .stamp.cancelled { border-color: #b91c1c; color: #b91c1c; }
    .section { margin-top: 8mm; }
    .caption { font-size: 7.5pt; text-transform: uppercase; letter-spacing: 0.5pt; color: #525252; margin-bottom: 1mm; }
    .meta td { padding: 0.6mm 0; }
    .meta td.key { width: 32mm; color: #525252; }
    .items th { font-size: 7.5pt; text-transform: uppercase; letter-spacing: 0.5pt; color: #525252; text-align: left; padding: 2mm 2mm; border-bottom: 0.4mm solid #171717; }
    .items td { padding: 2.5mm 2mm; border-bottom: 0.2mm solid #d4d4d4; }
    .num, .items th.num { text-align: right; white-space: nowrap; }
    .totals { width: 80mm; margin-left: auto; margin-top: 3mm; }
    .totals td { padding: 1mm 2mm; }
    .totals .grand td { border-top: 0.4mm solid #171717; padding-top: 2mm; font-weight: bold; font-size: 11pt; }
    .tag { font-size: 7pt; color: #1d4ed8; }
    .foot { margin-top: 12mm; padding-top: 3mm; border-top: 0.2mm solid #d4d4d4; font-size: 7.5pt; color: #525252; }
</style>
</head>
<body>
    <table>
        <tr>
            <td style="width: 60%">
                <div class="shop">{{ $invoice->seller['name'] }}</div>
                @if ($invoice->seller['address'] !== '')<div class="muted">{{ $invoice->seller['address'] }}</div>@endif
                <div class="muted">
                    {{ implode(' · ', array_filter([$invoice->seller['phone'], $invoice->seller['email']])) }}
                </div>
            </td>
            <td style="width: 40%; text-align: right">
                <div class="title">INVOICE</div>
                <div class="stamp {{ $invoice->cancelled ? 'cancelled' : '' }}">{{ $invoice->cancelled ? 'DIBATALKAN' : 'LUNAS' }}</div>
            </td>
        </tr>
    </table>

    <table class="section">
        <tr>
            <td style="width: 52%">
                <div class="caption">Nomor invoice</div>
                <table class="meta">
                    <tr><td class="key">Nomor</td><td><strong>{{ $invoice->number }}</strong></td></tr>
                    <tr><td class="key">Tanggal pesan</td><td>{{ $invoice->orderDate }}</td></tr>
                    @if ($invoice->paidAt !== null)
                        <tr><td class="key">Dibayar</td><td>{{ $invoice->paidAt }}</td></tr>
                    @endif
                    @if ($invoice->paymentMethod !== null)
                        <tr><td class="key">Metode</td><td>{{ $invoice->paymentMethod }}</td></tr>
                    @endif
                </table>
            </td>
            <td style="width: 48%">
                <div class="caption">Dikirim kepada</div>
                <div><strong>{{ $invoice->recipient['name'] }}</strong></div>
                <div>{{ $invoice->recipient['phone'] }}</div>
                <div>{{ $invoice->recipient['address'] }}</div>
                @if ($invoice->recipient['district'] !== '')<div>{{ $invoice->recipient['district'] }}</div>@endif
                <div>{{ $invoice->recipient['area'] }}</div>
            </td>
        </tr>
    </table>

    <table class="items section">
        <thead>
            <tr>
                <th style="width: 52%">Barang</th>
                <th class="num" style="width: 12%">Jumlah</th>
                <th class="num" style="width: 18%">Harga satuan</th>
                <th class="num" style="width: 18%">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->lines as $line)
                <tr>
                    <td>
                        <div>{{ $line['name'] }}</div>
                        <div class="muted small">{{ implode(' · ', array_filter([$line['variant'], 'SKU '.$line['sku']])) }}</div>
                        @if ($line['reseller'])<div class="tag">Harga reseller</div>@endif
                    </td>
                    <td class="num">{{ $line['qty'] }}</td>
                    <td class="num">{{ $line['unit_price'] }}</td>
                    <td class="num">{{ $line['line_total'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="num">{{ $invoice->subtotal }}</td></tr>
        @if ($invoice->discount !== null)
            <tr><td>Diskon</td><td class="num">−{{ $invoice->discount }}</td></tr>
        @endif
        <tr><td>{{ $invoice->shippingLabel }}</td><td class="num">{{ $invoice->shipping }}</td></tr>
        @if ($invoice->insurance !== null)
            <tr><td>Asuransi pengiriman</td><td class="num">{{ $invoice->insurance }}</td></tr>
        @endif
        <tr class="grand"><td>Total</td><td class="num">{{ $invoice->total }}</td></tr>
    </table>

    @if ($invoice->notes !== null)
        <div class="section">
            <div class="caption">Catatan pembeli</div>
            <div>{{ $invoice->notes }}</div>
        </div>
    @endif

    <div class="foot">
        Invoice ini dibuat otomatis oleh sistem dan sah tanpa tanda tangan. Dokumen ini bukan faktur pajak.
    </div>
</body>
</html>
