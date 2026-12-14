<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminPaymentController extends Controller
{
    public function recordBalance(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(['Cash', 'E-Wallet', 'Bank Transfer'])],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reference_no' => ['nullable', 'string', 'max:50'],
        ]);

        try {
            $payment = DB::transaction(function () use ($order, $validated) {
                $lockedOrder = Order::where('order_id', $order->order_id)->lockForUpdate()->firstOrFail();

                if ($lockedOrder->status === 'Cancelled') {
                    throw ValidationException::withMessages([
                        'amount' => 'Cannot record a payment for a cancelled order.',
                    ]);
                }

                $verifiedPaid = (float) $lockedOrder->payments()->where('status', 'Verified')->sum('amount');
                $remaining = max(0.0, round((float) $lockedOrder->total_amount - $verifiedPaid, 2));

                if ($remaining <= 0) {
                    throw ValidationException::withMessages([
                        'amount' => 'This order is already paid in full.',
                    ]);
                }

                $amount = round((float) $validated['amount'], 2);
                if ($amount > $remaining) {
                    throw ValidationException::withMessages([
                        'amount' => 'Payment amount cannot exceed the remaining balance of ₱'.number_format($remaining, 2).'.',
                    ]);
                }

                $paymentType = 'Balance';
                if ($verifiedPaid <= 0) {
                    $paymentType = ((float) $lockedOrder->downpayment_amount > 0 && $amount < $remaining)
                        ? 'Down Payment'
                        : 'Full Payment';
                }

                return Payment::create([
                    'order_id' => $lockedOrder->order_id,
                    'verified_by' => auth()->id(),
                    'payment_method' => $validated['payment_method'],
                    'payment_type' => $paymentType,
                    'amount' => $amount,
                    'reference_no' => isset($validated['reference_no']) && trim($validated['reference_no']) !== ''
                        ? trim($validated['reference_no'])
                        : null,
                    'proof_image' => null,
                    'status' => 'Verified',
                    'rejection_reason' => null,
                    'submitted_at' => now(),
                    'verified_at' => now(),
                ]);
            });
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        app(OrderNotificationService::class)->notifyPaymentReviewed($payment->fresh('order'));

        return back()->with('status', 'Balance payment recorded and verified.');
    }

    public function sendBalanceReminder(Order $order): RedirectResponse
    {
        if ($order->status === 'Cancelled') {
            return back()->with('error', 'Cannot send a balance reminder for a cancelled order.');
        }

        $sent = app(OrderNotificationService::class)->sendBalanceReminder($order);
        if (! $sent) {
            return back()->with('error', 'This order has no remaining balance.');
        }

        $order->loadMissing('user');

        return back()->with('status', "Balance payment reminder sent to {$order->user->full_name}.");
    }

    public function verify(Payment $payment): RedirectResponse
    {
        try {
            $this->review($payment, 'Verified');
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->errors()['payment'][0]);
        }

        app(OrderNotificationService::class)->notifyPaymentReviewed($payment->fresh('order'));

        return back()->with('status', 'Payment verified.');
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $reason = isset($validated['rejection_reason']) ? trim($validated['rejection_reason']) : null;
            $this->review($payment, 'Rejected', $reason !== '' ? $reason : null);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->errors()['payment'][0]);
        }

        app(OrderNotificationService::class)->notifyPaymentReviewed($payment->fresh('order'));

        return back()->with('status', 'Payment rejected. The customer can upload a new proof.');
    }

    private function review(Payment $payment, string $result, ?string $rejectionReason = null): void
    {
        DB::transaction(function () use ($payment, $result, $rejectionReason) {
            $locked = Payment::where('payment_id', $payment->payment_id)->lockForUpdate()->firstOrFail();
            $lockedOrder = Order::where('order_id', $locked->order_id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === 'Cancelled') {
                throw ValidationException::withMessages([
                    'payment' => 'Payments cannot be reviewed for a cancelled order.',
                ]);
            }

            if ($locked->status !== 'Pending') {
                throw ValidationException::withMessages([
                    'payment' => 'This payment was already reviewed. Refresh and try again.',
                ]);
            }

            // Online payments need proof before they can be verified. Cash is
            // verified by staff once the money has actually been received.
            if ($result === 'Verified' && $locked->payment_method !== 'Cash' && ! $locked->proof_image) {
                throw ValidationException::withMessages([
                    'payment' => 'The customer has not uploaded proof of payment yet.',
                ]);
            }

            if ($result === 'Verified') {
                $verifiedPaid = (float) $lockedOrder->payments()->where('status', 'Verified')->sum('amount');
                if (round($verifiedPaid + (float) $locked->amount, 2) > round((float) $lockedOrder->total_amount, 2)) {
                    throw ValidationException::withMessages([
                        'payment' => 'Verifying this payment would exceed the order total.',
                    ]);
                }
            }

            $locked->update([
                'status' => $result,
                'rejection_reason' => $result === 'Rejected' ? $rejectionReason : null,
                'verified_by' => auth()->id(),
                'verified_at' => $result === 'Verified' ? now() : null,
            ]);
        });
    }
}
