<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Daftar Barcode Barang</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
        }

        h1 {
            text-align: center;
            margin-bottom: 60px;
        }

        .barcode-container {
            display: flex;
            flex-wrap: wrap;       /* pindah baris jika melebihi lebar */
            gap: 10px;             /* jarak antar barcode */
            justify-content: flex-start; 
        }

        .barcode-item {
            display: inline-block; /* supaya berjajar horizontal */
            width: 150px;          /* lebar tiap barcode */
            text-align: center;
            margin-bottom: 20px;
        }

        .barcode-item p {
            font-size: 12px;
            color: black;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <h1>Daftar Barcode Barang</h1>

    @php
        $dns1d = new Milon\Barcode\DNS1D();
        $dns1d->setStorPath(storage_path('framework/barcodes/'));
    @endphp

    <div class="barcode-container">
        @foreach ($dataBarang as $barang)
            <div class="barcode-item">
                <strong>{{ $barang->nama_barang }}</strong><br>
                {!! $dns1d->getBarcodeHTML((string) $barang->id, 'C128', 1, 40) !!}
                <p>{{ $barang->id }}</p>
            </div>
        @endforeach
    </div>

</body>
</html>
