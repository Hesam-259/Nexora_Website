@php $refundRowIndex = 0; @endphp
<div class="overflow-x-auto rounded-xl border border-line">
    <table class="table text-xs">
        <thead>
            <tr>
                <th>قلم سفارش</th>
                <th>تعداد خریداری‌شده</th>
                <th>بازپرداخت‌شده</th>
                <th>باقی‌مانده قابل بازپرداخت</th>
                <th>ارزش باقی‌مانده</th>
                <th>انتخاب / تعداد / مبلغ (تومان)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                @php
                    $refundedQty = $item->refundedQuantity();
                    $remainingQty = max(0, (int) $item->quantity - $refundedQty);
                    $remainingAmount = max(0, (int) $item->total - $item->refundedAmount());
                    $row = $refundRowIndex++;
                @endphp
                <tr data-refund-row data-refund-unit-price="{{ (int) $item->unit_price }}">
                    <td>
                        <p class="font-medium">{{ $item->name }}</p>
                        <p class="text-muted mt-0.5" dir="ltr">{{ $item->sku }}</p>
                    </td>
                    <td>{{ fa_num($item->quantity) }}</td>
                    <td>{{ fa_num($refundedQty) }}</td>
                    <td>{{ fa_num($remainingQty) }}</td>
                    <td>{{ toman($remainingAmount) }}</td>
                    <td>
                        @if($remainingQty > 0)
                            <input type="hidden" name="items[{{ $row }}][order_item_id]" value="{{ $item->id }}">
                            <input type="hidden" name="items[{{ $row }}][selected]" value="0">
                            <div class="flex flex-wrap items-center gap-2">
                                <label class="inline-flex items-center gap-1">
                                    <input type="checkbox" name="items[{{ $row }}][selected]" value="1" data-refund-selected @checked(old('items.'.$row.'.selected'))>
                                    <span>انتخاب</span>
                                </label>
                                <label class="inline-flex items-center gap-1">
                                    <span class="text-muted">تعداد</span>
                                    <input type="number" name="items[{{ $row }}][quantity]" min="0" max="{{ $remainingQty }}" value="{{ old('items.'.$row.'.quantity', $remainingQty) }}" class="input input-sm w-16" data-refund-qty dir="ltr" aria-label="تعداد بازپرداخت">
                                </label>
                                <label class="inline-flex items-center gap-1">
                                    <span class="text-muted">مبلغ</span>
                                    <input type="number" name="items[{{ $row }}][amount]" min="0" max="{{ $remainingAmount }}" value="{{ old('items.'.$row.'.amount', $remainingAmount) }}" class="input input-sm w-28" data-refund-amount dir="ltr" aria-label="مبلغ بازپرداخت قلم">
                                </label>
                            </div>
                        @else
                            <span class="badge badge-muted">بازپرداخت کامل شده</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
