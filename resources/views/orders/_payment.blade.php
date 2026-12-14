@php
    $pay = config('jqfood.payments', []);
    $orderClosed = in_array($order->status, ['Cancelled', 'Completed'], true);
    $ref = 'JQ-'.str_pad($order->order_id, 4, '0', STR_PAD_LEFT);
    $verifiedPaid = (float) $order->payments->where('status', 'Verified')->sum('amount');
    $remainingBalance = max(0, round((float) $order->total_amount - $verifiedPaid, 2));
    $hasOpenPayment = $order->payments->contains(fn ($p) => in_array($p->status, ['Pending', 'Rejected'], true));
    $showBalanceReminder = ! $orderClosed && $remainingBalance > 0 && $verifiedPaid > 0 && ! $hasOpenPayment;
@endphp

<div class="card mb-4 border-0 bg-light">
    <div class="card-body py-3">
        <div class="row g-3 text-center text-md-start">
            <div class="col-6 col-md-3">
                <div class="small text-muted">Order Total</div>
                <div class="fw-bold fs-6 text-dark">₱{{ number_format($order->total_amount, 2) }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-muted">Required Down Payment</div>
                <div class="fw-bold fs-6 text-dark">
                    {{ (float) $order->downpayment_amount > 0 ? '₱'.number_format($order->downpayment_amount, 2) : 'None (Full payment)' }}
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-muted">Verified Paid</div>
                <div class="fw-bold fs-6 text-success">₱{{ number_format($verifiedPaid, 2) }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-muted">Remaining Balance</div>
                <div class="fw-bold fs-6 {{ $remainingBalance > 0 ? 'text-danger' : 'text-success' }}">₱{{ number_format($remainingBalance, 2) }}</div>
            </div>
        </div>
    </div>
</div>

@if($showBalanceReminder)
    <div class="card mb-4 border-warning">
        <div class="card-header bg-warning-subtle py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h2 class="h5 fw-bold text-dark mb-0">
                    <i class="bi bi-bell-fill text-danger me-1" aria-hidden="true"></i> Reminder: Remaining Balance Due
                </h2>
                <div class="small text-muted">
                    Due on <strong>{{ $order->calendar->slot_date->format('D, M j, Y') }}</strong>
                    @if($order->fulfillment_time) at {{ \Illuminate\Support\Carbon::parse($order->fulfillment_time)->format('g:i A') }}@endif
                    ({{ $order->fulfillment_method }})
                </div>
            </div>
            <span class="badge-status badge-warning">Balance: ₱{{ number_format($remainingBalance, 2) }}</span>
        </div>
        <div class="card-body">
            <p class="small text-secondary mb-3">
                Your down payment has been verified! Please remember to settle the remaining balance of
                <strong class="text-danger">₱{{ number_format($remainingBalance, 2) }}</strong>
                via <strong>Cash</strong> upon {{ strtolower($order->fulfillment_method) }}, or pay ahead via <strong>{{ $pay['ewallet_name'] ?? 'GCash' }}</strong> below.
            </p>

            @if($errors->has('balance_payment'))
                <div class="alert alert-danger py-2 small" role="alert">{{ $errors->first('balance_payment') }}</div>
            @endif

            <div class="row g-4">
                <div class="col-lg-5">
                    @include('orders._gcash-qr', [
                        'pay' => $pay,
                        'paymentLabel' => 'Remaining balance',
                        'amountToPay' => $remainingBalance,
                        'orderRef' => $ref,
                        'stacked' => true,
                    ])
                </div>
                <div class="col-lg-7">
                    <h3 class="h6 fw-bold mb-2">Settling balance via {{ $pay['ewallet_name'] ?? 'GCash' }} / Bank Transfer?</h3>
                    <p class="small text-muted mb-3">Optional — upload your receipt below if paying online ahead of time. Skip this if paying Cash on your scheduled date.</p>
                    <form method="POST" action="{{ route('payments.balance-proof', $order) }}" enctype="multipart/form-data" data-once>
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="balance_pay_method">Payment method</label>
                                <select class="form-select" id="balance_pay_method" name="payment_method" required>
                                    <option value="E-Wallet" @selected(old('payment_method', 'E-Wallet') === 'E-Wallet')>{{ $pay['ewallet_name'] ?? 'GCash' }}</option>
                                    <option value="Bank Transfer" @selected(old('payment_method') === 'Bank Transfer')>Bank Transfer</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="balance_reference_no">Reference no. <span class="text-muted fw-normal">(optional)</span></label>
                                <input class="form-control" id="balance_reference_no" name="reference_no" maxlength="50" value="{{ old('reference_no') }}" placeholder="e.g. 1234 567 890">
                            </div>
                            <div class="col-12" data-image-upload-wrap>
                                <label class="form-label" for="balance_proof_image">Balance payment proof <span class="text-danger">*</span></label>
                                <input class="form-control @error('proof_image') is-invalid @enderror" type="file" id="balance_proof_image" name="proof_image" accept="image/png,image/jpeg,image/webp" data-image-input required>
                                @error('proof_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Screenshot or photo of your receipt (JPG, PNG or WEBP, up to 4 MB).</div>
                                <img data-image-preview class="img-preview d-none mt-2" src="" alt="Selected balance payment proof preview">
                            </div>
                            <div class="col-12">
                                <button class="btn btn-jq" type="submit">
                                    <i class="bi bi-upload me-1" aria-hidden="true"></i> Submit Balance Proof
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endif

@foreach($order->payments as $payment)
    @php
        $canSubmit = ! $orderClosed && in_array($payment->status, ['Pending', 'Rejected'], true);
        $isSubmittedPayment = (string) old('submitted_payment_id') === (string) $payment->payment_id
            || (old('submitted_payment_id') === null && $loop->first);
        $selectedMethod = $isSubmittedPayment ? old('payment_method', $payment->payment_method) : $payment->payment_method;
        $hasProof = (bool) $payment->proof_image;
    @endphp
    <div class="card mb-4" id="payment-{{ $payment->payment_id }}">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">{{ $payment->payment_type }}</h2>
                    <div class="text-muted small">Amount to pay: <strong class="text-danger fs-6">₱{{ number_format($payment->amount, 2) }}</strong></div>
                </div>
                @include('partials.status-badge', ['status' => $payment->status])
            </div>

            @if($payment->status === 'Verified')
                <div class="alert alert-success mb-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>
                        Payment received and verified{{ $payment->verified_at ? ' on '.$payment->verified_at->format('M j, Y g:i A') : '' }}. Thank you!
                    </div>
                    @if($hasProof)
                        <a class="small fw-semibold text-success-emphasis" href="{{ route('payments.proof.show', $payment) }}" target="_blank" rel="noopener">
                            <i class="bi bi-image me-1" aria-hidden="true"></i> View uploaded proof
                        </a>
                    @endif
                </div>
            @else
                @if($payment->status === 'Rejected')
                    <div class="alert alert-danger">
                        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i> Payment could not be verified.</div>
                        @if($payment->rejection_reason)
                            <div class="small mb-1"><strong>Reason:</strong> {{ $payment->rejection_reason }}</div>
                        @endif
                        <div class="small mb-0">Please check the details and upload a clear proof of payment again.</div>
                    </div>
                @elseif($hasProof)
                    <div class="alert alert-warning"><i class="bi bi-hourglass-split me-1" aria-hidden="true"></i> Proof received and pending administrator review.</div>
                @elseif($payment->payment_method === 'Cash')
                    <div class="alert alert-info"><i class="bi bi-cash-coin me-1" aria-hidden="true"></i> Cash selected. Pay at our kitchen or on delivery and we will mark it as received. You can also switch to GCash or bank transfer below.</div>
                @endif

                @if($canSubmit)
                    <div class="row g-4">
                        <div class="col-lg-5">
                            <h3 class="h6 fw-bold">How to pay</h3>
                            <div class="small">
                                <div class="mb-2" data-pay-info="E-Wallet" @if($selectedMethod !== 'E-Wallet') hidden @endif>
                                    @include('orders._gcash-qr', [
                                        'pay' => $pay,
                                        'paymentLabel' => $payment->payment_type,
                                        'amountToPay' => $payment->amount,
                                        'orderRef' => $ref,
                                        'stacked' => true,
                                    ])
                                </div>
                                <div class="mb-2" data-pay-info="Bank Transfer" @if($selectedMethod !== 'Bank Transfer') hidden @endif>
                                    <div class="fw-semibold">{{ $pay['bank_name'] ?? 'Bank Transfer' }}</div>
                                    @if(! empty($pay['bank_account_number']))
                                        <div>Account number: <strong class="user-select-all">{{ $pay['bank_account_number'] }}</strong></div>
                                        @if(! empty($pay['bank_account_name']))<div>Account name: <strong>{{ $pay['bank_account_name'] }}</strong></div>@endif
                                    @else
                                        <div class="text-muted">Payment details will be shared by the shop. Message us on Messenger.</div>
                                    @endif
                                    <div class="text-muted mt-1">Use <strong>{{ $ref }}</strong> as your payment reference.</div>
                                </div>
                                <div class="mb-2" data-pay-info="Cash" @if($selectedMethod !== 'Cash') hidden @endif>
                                    <div class="text-muted">No upload needed. Hand the amount to our staff and we will mark it received.</div>
                                    <div class="text-muted mt-1">Order reference: <strong>{{ $ref }}</strong>.</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-7">
                            <form method="POST" action="{{ route('payments.proof', [$order, $payment]) }}" enctype="multipart/form-data" data-once data-payment-form>
                                @csrf
                                <input type="hidden" name="submitted_payment_id" value="{{ $payment->payment_id }}">
                                @if($isSubmittedPayment && $errors->hasAny(['payment_method', 'reference_no', 'proof_image', 'payment']))
                                    <div class="alert alert-danger py-2 small" role="alert">
                                        <ul class="mb-0 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                                    </div>
                                @endif
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="payment_method_{{ $payment->payment_id }}">Payment method</label>
                                        <select class="form-select @if($isSubmittedPayment && $errors->has('payment_method')) is-invalid @endif" id="payment_method_{{ $payment->payment_id }}" name="payment_method" data-pay-method>
                                            @foreach(['Cash' => 'Cash', 'E-Wallet' => ($pay['ewallet_name'] ?? 'E-Wallet'), 'Bank Transfer' => 'Bank Transfer'] as $value => $label)
                                                <option value="{{ $value }}" @selected($selectedMethod === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @if($isSubmittedPayment && $errors->has('payment_method'))<div class="invalid-feedback">{{ $errors->first('payment_method') }}</div>@endif
                                    </div>
                                    <div class="col-md-6" data-pay-online @if($selectedMethod === 'Cash') hidden @endif>
                                        <label class="form-label" for="reference_no_{{ $payment->payment_id }}">Reference no. <span class="text-muted fw-normal">(optional)</span></label>
                                        <input class="form-control @if($isSubmittedPayment && $errors->has('reference_no')) is-invalid @endif" id="reference_no_{{ $payment->payment_id }}" name="reference_no" maxlength="50" value="{{ $isSubmittedPayment ? old('reference_no', $payment->reference_no) : $payment->reference_no }}" placeholder="e.g. 1234 567 890">
                                        @if($isSubmittedPayment && $errors->has('reference_no'))<div class="invalid-feedback">{{ $errors->first('reference_no') }}</div>@endif
                                    </div>
                                    <div class="col-12" data-pay-online data-image-upload-wrap @if($selectedMethod === 'Cash') hidden @endif>
                                        <label class="form-label" for="proof_image_{{ $payment->payment_id }}">Proof of payment</label>
                                        <input class="form-control @if($isSubmittedPayment && $errors->has('proof_image')) is-invalid @endif" type="file" id="proof_image_{{ $payment->payment_id }}" name="proof_image" accept="image/png,image/jpeg,image/webp" data-image-input>
                                        @if($isSubmittedPayment && $errors->has('proof_image'))<div class="invalid-feedback">{{ $errors->first('proof_image') }}</div>@endif
                                        <div class="form-text">Screenshot or photo of your receipt (JPG, PNG or WEBP, up to 4 MB).</div>
                                        <img data-image-preview class="img-preview d-none mt-2" src="" alt="Selected payment proof preview">
                                        @if($hasProof)
                                            <a class="small d-inline-block mt-2" href="{{ route('payments.proof.show', $payment) }}" target="_blank" rel="noopener"><i class="bi bi-image" aria-hidden="true"></i> View current proof</a>
                                        @endif
                                    </div>
                                    <div class="col-12">
                                        <button class="btn btn-jq" type="submit"><i class="bi bi-upload" aria-hidden="true"></i> {{ $payment->status === 'Rejected' ? 'Send new proof' : ($hasProof ? 'Update payment details' : 'Submit payment') }}</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </div>
@endforeach
