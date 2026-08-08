<div class="fi-ta-ctn overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
    <table class="fi-ta-table w-full text-start">
        <thead>
            <tr class="border-b border-gray-200 dark:border-white/10">
                <th class="px-3 py-2 text-start text-xs font-semibold text-gray-500 dark:text-gray-400">Nama Item</th>
                <th class="px-3 py-2 text-start text-xs font-semibold text-gray-500 dark:text-gray-400">Qty</th>
                <th class="px-3 py-2 text-start text-xs font-semibold text-gray-500 dark:text-gray-400">Harga Satuan</th>
                <th class="px-3 py-2 text-start text-xs font-semibold text-gray-500 dark:text-gray-400">Subtotal</th>
                <th class="px-3 py-2 text-start text-xs font-semibold text-gray-500 dark:text-gray-400">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr class="border-b border-gray-100 dark:border-white/5">
                    <td class="px-3 py-2 text-sm">{{ $item->nama_item }}</td>
                    <td class="px-3 py-2 text-sm">{{ $item->qty }}</td>
                    <td class="px-3 py-2 text-sm">Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                    <td class="px-3 py-2 text-sm">Rp {{ number_format($item->subtotal(), 0, ',', '.') }}</td>
                    <td class="px-3 py-2 text-sm">
                        @php $status = $item->statusEfektif(); @endphp
                        <span @class([
                            'fi-badge inline-flex items-center gap-x-1 rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset',
                            'bg-success-50 text-success-700 ring-success-600/10 dark:bg-success-400/10 dark:text-success-400' => $status === \App\Models\OrderJastipPickupItem::STATUS_DIKUNCI,
                            'bg-warning-50 text-warning-700 ring-warning-600/10 dark:bg-warning-400/10 dark:text-warning-400' => $status === \App\Models\OrderJastipPickupItem::STATUS_PENDING,
                        ])>
                            {{ $status }}
                        </span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
