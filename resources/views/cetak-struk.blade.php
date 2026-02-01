<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Belanja</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
        }

        @page {
            size: 58mm auto;
            margin: 0mm; 
        }

        body {
            width: 46mm; 
            margin-left: 1mm; 
            
            font-family: 'Consolas', 'Courier New', monospace;
            font-size: 10px; 
            font-weight: normal;
            color: #000;
        }

        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold !important; }

        .garis {
            border-top: 1px dashed #000;
            margin: 5px 0;
        }

        table { width: 100%; }
        td { vertical-align: top; padding: 1px 0; }

        .toko-header {
            font-size: 11px; 
            font-weight: bold;
            margin-top: 5px;
        }

        .item-name {
            display: block;
            margin-bottom: 2px;
        }
        
        .feed-paper {
            margin-top: 10px;
            width: 100%;
            text-align: center;
            color: #ccc; 
            font-size: 10px;
            padding-bottom: 20px; 
        }
    </style>
</head>

<body onload="window.print()" onafterprint="window.close()">

    <div class="center">
        <div class="toko-header">Cahaya Jaya Farma</div>
        <p>Jln. Raya Cigaru Wangunjaya Naringgul</p>
    </div>

    <div class="garis"></div>

    <table>
        <tr>
            <td>No. Resi</td>
            <td class="right">{{ $penjualan->kode_transaksi }}</td>
        </tr>
        <tr>
            <td>Tgl</td>
            <td class="right">{{ $penjualan->tgl_transaksi->format('d/m/y H:i') }}</td>
        </tr>
        <tr>
            <td>Kasir</td>
            <td class="right">{{ $penjualan->user->name ?? 'Admin' }}</td>
        </tr>
    </table>

    <div class="garis"></div>

    <table>
        @foreach($penjualan->detailPenjualans as $detail)
        <tr>
            <td colspan="2" class="item-name">{{ $detail->dataBarang->nama_barang }}</td>
        </tr>
        <tr>
            <td>{{ $detail->jumlah }} x {{ number_format($detail->harga_satuan, 0, ',', '.') }}</td>
            <td class="right">{{ number_format($detail->subtotal, 0, ',', '.') }}</td>
        </tr>
        @endforeach
    </table>

    <div class="garis"></div>

    <table>
        <tr class="bold">
            <td>Total</td>
            <td class="right">{{ number_format($penjualan->total_harga, 0, ',', '.') }}</td>
        </tr>
        
        @if($penjualan->diskon > 0)
        <tr>
            <td>Disc</td>
            <td class="right">-{{ number_format($penjualan->total_harga - $penjualan->grand_total, 0, ',', '.') }}</td>
        </tr>
        @endif
        
        <tr class="bold">
            <td style="padding-top: 5px;">TOTAL BAYAR</td>
            <td class="right" style="padding-top: 5px;">{{ number_format($penjualan->grand_total, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="garis"></div>

    <table>
        <tr>
            <td>Uang Bayar</td>
            <td class="right">{{ number_format($penjualan->uang_bayar, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Kembali</td>
            <td class="right">{{ number_format($penjualan->kembalian, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="center" style="margin-top: 10px;">
        <p>-- Terima Kasih --</p>
    </div>

    <div class="feed-paper">
        <br><br>
        ===
    </div>

</body>
</html>