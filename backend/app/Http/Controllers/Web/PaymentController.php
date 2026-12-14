<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    /**
     * Web-session payment verification used by the checkout page.
     * Mirrors the API verify flow but returns a plain JSON envelope.
     */
    public function verify(Request $request)
    {
        $data = $request->validate([
            'payment_id' => 'required|exists:payments,id',
            'razorpay_order_id' => 'nullable|string',
            'razorpay_payment_id' => 'nullable|string',
            'razorpay_signature' => 'nullable|string',
        ]);

        try {
            $payment = $this->payments->verifyAndActivate($request->user(), $data);
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage() ?: 'Forbidden.'], $e->getStatusCode());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Payment not found.'], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment successful. Subscription activated.',
            'data' => [
                'payment' => $payment->only('id', 'amount', 'currency', 'status'),
                'subscription' => $payment->subscription?->load('plan'),
            ],
        ]);
    }
}
