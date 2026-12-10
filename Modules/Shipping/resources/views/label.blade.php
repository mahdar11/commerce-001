{{-- Label pengiriman A6 (105 × 148 mm) untuk dompdf: tabel dan posisi absolut, tanpa flexbox. --}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Label pengiriman</title>
<style>
    @page { size: 105mm 148mm; margin: 4mm; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 8pt; color: #000; line-height: 1.25; }
    /* Tinggi mengikuti isi agar satu label tidak pernah pecah ke halaman kedua; teks panjang dikecilkan (.compact). */
    .label { width: 97mm; border: 0.4mm solid #000; }
    .next { page-break-before: always; }
    table { width: 100%; border-collapse: collapse; }
    td { vertical-align: top; padding: 1.5mm 2mm; }
    .head td { border-bottom: 0.4mm solid #000; vertical-align: middle; }
    .courier { font-size: 14pt; font-weight: bold; }
    .service { font-size: 11pt; font-weight: bold; text-align: center; }
    .tag { text-align: right; font-weight: bold; }
    .tag span { border: 0.4mm solid #000; padding: 0.5mm 1.5mm; }
    .barcode-cell { text-align: center; padding: 3mm 2mm 1mm; border-bottom: 0.4mm solid #000; }
    .barcode { position: relative; height: 16mm; margin: 0 auto; }
    .bar { position: absolute; top: 0; height: 16mm; background: #000; }
    .awb { font-size: 13pt; font-weight: bold; letter-spacing: 0.6mm; margin-top: 1.5mm; }
    .meta td { border-bottom: 0.4mm solid #000; }
    .caption { font-size: 6.5pt; text-transform: uppercase; color: #333; }
    .dest { font-size: 12pt; font-weight: bold; }
    .party td { border-bottom: 0.4mm solid #000; }
    .name { font-size: 10pt; font-weight: bold; }
    .recipient .name { font-size: 11pt; }
    .foot td { width: 33%; }
    .foot td + td { border-left: 0.4mm solid #000; }
    .compact { font-size: 7pt; line-height: 1.15; }
    .compact td { padding: 1mm 2mm; }
    .compact .barcode, .compact .bar { height: 12mm; }
    .compact .recipient .name { font-size: 8.5pt; }
    .compact .name { font-size: 8pt; }
</style>
</head>
<body>
@foreach ($labels as $label)
    <div class="label{{ $loop->first ? '' : ' next' }}{{ $label->compact ? ' compact' : '' }}">
        <table class="head">
            <tr>
                <td class="courier">JNE</td>
                <td class="service">{{ $label->serviceName }}</td>
                <td class="tag"><span>NON-COD</span></td>
            </tr>
        </table>
        <table>
            <tr>
                <td class="barcode-cell">
                    <div class="barcode" data-barcode="{{ $label->awbNumber }}" style="width: {{ $label->barcodeWidth }}mm;">
                        @foreach ($label->bars as $bar)<div class="bar" style="left: {{ $bar['x'] }}mm; width: {{ $bar['w'] }}mm;"></div>@endforeach
                    </div>
                    <div class="awb">{{ $label->awbNumber }}</div>
                </td>
            </tr>
        </table>
        <table class="meta">
            <tr>
                <td style="width: 50%;"><div class="caption">Kode tujuan</div><div class="dest">{{ $label->destinationCode }}</div></td>
                <td><div class="caption">No. pesanan</div><div>{{ $label->orderNumber }}</div></td>
            </tr>
        </table>
        <table class="party recipient">
            <tr>
                <td>
                    <div class="caption">Penerima</div>
                    <div class="name">{{ $label->recipientName }}</div>
                    <div>{{ $label->recipientPhone }}</div>
                    <div>{{ $label->recipientAddress }}</div>
                    <div>{{ $label->recipientArea }}</div>
                </td>
            </tr>
        </table>
        <table class="party">
            <tr>
                <td>
                    <div class="caption">Pengirim</div>
                    <div class="name">{{ $label->shipper['name'] }}</div>
                    <div>{{ $label->shipper['phone'] }}</div>
                    <div>{{ $label->shipper['address'] }}, {{ $label->shipper['city'] }} {{ $label->shipper['zip'] }}</div>
                </td>
            </tr>
        </table>
        <table class="foot">
            <tr>
                <td><div class="caption">Isi</div><div>{{ $label->contents }}</div><div>{{ $label->itemQty }} pcs</div></td>
                <td><div class="caption">Berat</div><div class="name">{{ $label->weight }}</div></td>
                <td><div class="caption">Asuransi</div><div class="name">{{ $label->insured ? 'Ya' : 'Tidak' }}</div></td>
            </tr>
        </table>
    </div>
@endforeach
</body>
</html>
