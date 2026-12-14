<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentProofController extends Controller
{
    /**
     * Stream a payment proof image only to the order's customer or an admin/owner.
     */
    public function show(Request $request, Payment $payment): StreamedResponse
    {
        $user = $request->user();
        $roleName = $user?->role?->role_name;
        $isStaff = in_array($roleName, ['Admin', 'Owner'], true);
        $isOwner = $payment->order && $payment->order->user_id === $user?->user_id;

        abort_unless($isStaff || $isOwner, 403);
        abort_unless($payment->proof_image, 404);

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($payment->proof_image)) {
                return Storage::disk($disk)->response($payment->proof_image, null, [
                    'Cache-Control' => 'private, max-age=3600',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }

        abort(404);
    }

    /**
     * Customer submits (or re-submits) payment details for one of their orders.
     */
    public function store(Request $request, Order $order, Payment $payment): RedirectResponse
    {
        abort_unless(
            $order->user_id === auth()->id() && $payment->order_id === $order->order_id,
            404
        );

        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(['Cash', 'E-Wallet', 'Bank Transfer'])],
            'reference_no' => ['nullable', 'string', 'max:50'],
            'proof_image' => [
                Rule::requiredIf(fn () => $request->input('payment_method') !== 'Cash'
                    && (! $payment->proof_image || $payment->status === 'Rejected')),
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
            ],
        ], [
            'proof_image.required' => 'Please upload a screenshot or photo of your payment.',
            'proof_image.image' => 'The proof must be an image (JPG, PNG or WEBP).',
            'proof_image.max' => 'The proof image may not be larger than 4 MB.',
        ]);

        DB::transaction(function () use ($request, $order, $payment, $validated) {
            $lockedOrder = Order::where('order_id', $order->order_id)->lockForUpdate()->firstOrFail();
            $payment = Payment::where('payment_id', $payment->payment_id)->lockForUpdate()->firstOrFail();

            if (! in_array($payment->status, ['Pending', 'Rejected'], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'This payment has already been verified.',
                ]);
            }

            if (in_array($lockedOrder->status, ['Cancelled', 'Completed'], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'Payments can no longer be submitted for this order.',
                ]);
            }

            $path = $payment->proof_image;
            $referenceNo = $validated['reference_no'] ?? null;

            if ($validated['payment_method'] === 'Cash') {
                if ($path) {
                    Storage::disk('local')->delete($path);
                    Storage::disk('public')->delete($path);
                }
                $path = null;
                $referenceNo = null;
            } elseif ($request->hasFile('proof_image')) {
                $newPath = $request->file('proof_image')->store('payment-proofs', 'local');
                if ($path) {
                    Storage::disk('local')->delete($path);
                    Storage::disk('public')->delete($path);
                }
                $path = $newPath;
            }

            $payment->update([
                'payment_method' => $validated['payment_method'],
                'reference_no' => $referenceNo,
                'proof_image' => $path,
                'status' => 'Pending',
                'rejection_reason' => null,
                'submitted_at' => now(),
                'verified_by' => null,
                'verified_at' => null,
            ]);
        });

        app(OrderNotificationService::class)->notifyAdminsOfPendingPayment($order);

        return back()->with('status', 'Payment details sent. We will review them shortly.');
    }

    /**
     * Customer submits online proof for the remaining balance on an order
     * whose down payment has already been verified.
     */
    public function storeBalance(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === auth()->id(), 404);

        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(['E-Wallet', 'Bank Transfer'])],
            'reference_no' => ['nullable', 'string', 'max:50'],
            'proof_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'proof_image.required' => 'Please upload a screenshot or photo of your balance payment.',
            'proof_image.image' => 'The proof must be an image (JPG, PNG or WEBP).',
            'proof_image.max' => 'The proof image may not be larger than 4 MB.',
        ]);

        try {
            DB::transaction(function () use ($request, $order, $validated) {
                $lockedOrder = Order::where('order_id', $order->order_id)->lockForUpdate()->firstOrFail();

                if (in_array($lockedOrder->status, ['Cancelled', 'Completed'], true)) {
                    throw ValidationException::withMessages([
                        'balance_payment' => 'Balance payments can no longer be submitted for this order.',
                    ]);
                }

                if ($lockedOrder->payments()->whereIn('status', ['Pending', 'Rejected'])->exists()) {
                    throw ValidationException::withMessages([
                        'balance_payment' => 'Please use the existing pending payment section below to upload your proof.',
                    ]);
                }

                $verifiedPaid = (float) $lockedOrder->payments()->where('status', 'Verified')->sum('amount');
                $remaining = max(0.0, round((float) $lockedOrder->total_amount - $verifiedPaid, 2));
                if ($remaining <= 0) {
                    throw ValidationException::withMessages([
                        'balance_payment' => 'This order is already paid in full.',
                    ]);
                }

                $path = $request->file('proof_image')->store('payment-proofs', 'local');
                $referenceNo = isset($validated['reference_no']) && trim($validated['reference_no']) !== ''
                    ? trim($validated['reference_no'])
                    : null;

                Payment::create([
                    'order_id' => $lockedOrder->order_id,
                    'verified_by' => null,
                    'payment_method' => $validated['payment_method'],
                    'payment_type' => 'Balance',
                    'amount' => $remaining,
                    'reference_no' => $referenceNo,
                    'proof_image' => $path,
                    'status' => 'Pending',
                    'rejection_reason' => null,
                    'submitted_at' => now(),
                    'verified_at' => null,
                ]);
            });
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        app(OrderNotificationService::class)->notifyAdminsOfPendingPayment($order);

        return back()->with('status', 'Balance payment proof sent. We will verify it shortly.');
    }
}
