<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Order Slip JQ-{{ str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT) }} - JQ Food Hub</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #171717; margin: 24px; max-width: 720px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #171717; padding-bottom: 12px; margin-bottom: 16px; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 24px; margin-bottom: 18px; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 14px; }
        th, td { border-bottom: 1px solid #ddd; padding: 8px 6px; text-align: left; }
        th.num, td.num { text-align: right; }
        .totals td { border: 0; padding: 4px 6px; }
        .notes { background: #f8f9fa; border: 1px solid #ddd; padding: 10px; font-size: 13px; margin-bottom: 16px; }
        .no-print { margin-bottom: 16px; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding: 8px 16px; font-weight: bold; cursor: pointer;">Print Slip</button>
    </div>

    @php($ref = 'JQ-'.str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT))
    <div class="header">
        <div>
            <h1 style="margin:0;font-size:20px;">JQ Food Hub</h1>
            <div style="font-size:12px;color:#555;">Villa Patricia Subd., Mankilam, Tagum City</div>
        </div>
        <div style="text-align:right;">
            <strong style="font-size:18px;">{{ $ref }}</strong>
            <div style="font-size:12px;">{{ $order->order_type }} &middot; {{ $order->status }}</div>
        </div>
    </div>

    <div class="meta">
        <div><strong>Customer:</strong> {{ $order->user->full_name }}</div>
        <div><strong>Phone:</strong> {{ $order->user->phone }}</div>
        <div><strong>Date:</strong> {{ $order->calendar->slot_date->format('D, M j, Y') }}</div>
        <div><strong>Time:</strong> {{ $order->fulfillment_time ? substr($order->fulfillment_time, 0, 5) : '—' }}</div>
        <div><strong>Method:</strong> {{ $order->fulfillment_method }}</div>
        @if($order->booking)
            <div><strong>Event:</strong> {{ $order->booking->event_type }} ({{ $order->booking->guest_count }} pax)</div>
        @endif
        @if($order->delivery_address)
            <div style="grid-column: 1 / -1;"><strong>Address / Venue:</strong> {{ $order->delivery_address }}</div>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th class="num">Qty</th>
                <th class="num">Unit Price</th>
                <th class="num">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->display_name }}</td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">₱{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="num">₱{{ number_format((float) $item->subtotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($order->notes)
        <div class="notes"><strong>Special Instructions:</strong> {{ $order->notes }}</div>
    @endif

    @if($order->payments->isNotEmpty())
        <div class="notes" style="background:#fff;">
            <strong>Payment:</strong>
            {{ $order->payments->map(fn ($p) => $p->payment_method.' ('.$p->payment_type.' - '.$p->status.($p->reference_no ? ', Ref: '.$p->reference_no : '').')')->implode(' · ') }}
        </div>
    @endif

    <table class="totals">
        <tr><td class="num" style="width:75%;"><strong>Order Total:</strong></td><td class="num"><strong>₱{{ number_format((float) $order->total_amount, 2) }}</strong></td></tr>
        <tr><td class="num">Verified Paid:</td><td class="num">₱{{ number_format($verifiedPaid, 2) }}</td></tr>
        <tr><td class="num"><strong>Remaining Balance:</strong></td><td class="num"><strong>₱{{ number_format($remainingBalance, 2) }}</strong></td></tr>
    </table>
</body>
</html>
