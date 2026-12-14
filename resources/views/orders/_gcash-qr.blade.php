@php
    $ewalletName = $pay['ewallet_name'] ?? 'GCash';
    $ewalletAccount = $pay['ewallet_account_name'] ?? null;
    $ewalletNumber = $pay['ewallet_number'] ?? null;
    $qrRelative = $pay['ewallet_qr_image'] ?? null;
    $qrUrl = $qrRelative ? asset($qrRelative) : null;
    $paymentLabel = $paymentLabel ?? null;
    $amountToPay = $amountToPay ?? null;
    $orderRef = $orderRef ?? null;
    $stacked = (bool) ($stacked ?? false);
@endphp

@if($qrUrl || ! empty($ewalletNumber))
    <div class="d-flex {{ $stacked ? 'flex-column align-items-start' : 'flex-column flex-sm-row align-items-center align-items-sm-start' }} gap-3">
        @if($qrUrl)
            <div class="text-center flex-shrink-0">
                <a href="{{ $qrUrl }}" target="_blank" rel="noopener" class="d-inline-block rounded-3 overflow-hidden border bg-white p-1 shadow-sm" title="Open full-size {{ $ewalletName }} QR code">
                    <img src="{{ $qrUrl }}" alt="{{ $ewalletName }} QR code{{ $ewalletAccount ? ' for '.$ewalletAccount : '' }}" class="d-block rounded-2" style="width: {{ $stacked ? '190px' : '170px' }}; max-width: 100%; height: auto;">
                </a>
                <div class="mt-1">
                    <a href="{{ $qrUrl }}" download="jq-food-hub-gcash-qr.jpg" class="btn btn-sm btn-outline-dark py-0 px-2" style="font-size: 0.78rem;">
                        <i class="bi bi-download me-1" aria-hidden="true"></i>Save QR
                    </a>
                </div>
            </div>
        @endif

        <div class="flex-grow-1 text-start">
            <div class="fw-bold mb-1">
                <i class="bi bi-qr-code-scan me-1 text-primary" aria-hidden="true"></i>Scan to pay via {{ $ewalletName }} (InstaPay)
            </div>
            @if(! empty($ewalletAccount))
                <div>Account name: <strong>{{ $ewalletAccount }}</strong></div>
            @endif
            @if(! empty($ewalletNumber))
                <div>Mobile number: <strong class="user-select-all">{{ $ewalletNumber }}</strong></div>
            @endif
            @if($amountToPay !== null)
                <div class="mt-1">
                    {{ $paymentLabel ? $paymentLabel.':' : 'Amount to pay:' }}
                    <strong class="text-danger">₱{{ number_format((float) $amountToPay, 2) }}</strong>
                </div>
            @endif
            @if($orderRef)
                <div class="mt-1">Reference: <strong class="user-select-all">{{ $orderRef }}</strong></div>
            @endif
            <div class="small text-muted mt-2">
                @if($orderRef)
                    Scan the QR code in your {{ $ewalletName }} app (or tap <strong>Save QR</strong> to upload it from your gallery), send the exact amount, and upload your receipt screenshot on this page.
                @else
                    Scan the QR code in your {{ $ewalletName }} app (or tap <strong>Save QR</strong> to upload it from your gallery). Keep your receipt screenshot and reference number to upload on the next screen after placing your order.
                @endif
            </div>
        </div>
    </div>
@else
    <div class="small text-muted">Payment details will be shared by the shop. Please keep your payment reference number handy.</div>
@endif
