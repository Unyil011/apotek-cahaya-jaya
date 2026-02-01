<div class="w-full text-sm">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="border-b border-gray-300 dark:border-gray-700">
                <th class="py-2 font-bold text-gray-600 dark:text-gray-400">Nama Barang</th>
                <th class="py-2 font-bold text-gray-600 dark:text-gray-400 text-right">Harga Satuan</th>
                <th class="py-2 font-bold text-gray-600 dark:text-gray-400 text-center">Qty</th>
                <th class="py-2 font-bold text-gray-600 dark:text-gray-400 text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($getRecord()->detailPenjualans as $item)
                <tr class="border-b border-gray-100 dark:border-gray-800">
                    <td class="py-2">{{ $item->dataBarang->nama_barang }}</td>
                    <td class="py-2 text-right">Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                    <td class="py-2 text-center">{{ $item->jumlah }}</td>
                    <td class="py-2 text-right font-semibold text-primary-600">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>