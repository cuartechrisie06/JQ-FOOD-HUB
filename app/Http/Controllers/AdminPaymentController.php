<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\OrderNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminPaymentController extends Controller
{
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

            $locked->update([
                'status' => $result,
                'rejection_reason' => $result === 'Rejected' ? $rejectionReason : null,
                'verified_by' => auth()->id(),
                'verified_at' => $result === 'Verified' ? now() : null,
            ]);
        });
    }
}
