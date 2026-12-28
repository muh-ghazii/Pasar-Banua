<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Services\MidtransClient;
use App\Services\PaymentService;
use App\Support\PaymentMethods;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    /**
     * Pembeli membuka (atau melanjutkan) halaman pembayaran.
     */
    public function pay(Request $request, Order $order, PaymentService $payments): Response|RedirectResponse
    {
        $this->authorize('view', $order);
        abort_unless($order->user_id === $request->user()->id, 403);

        $order = $payments->refresh($order, force: true);

        if (! $order->awaitsPayment()) {
            Inertia::flash('toast', ['type' => 'info', 'message' => "Pesanan {$order->number} tidak lagi menunggu pembayaran."]);

            return to_route('account.orders.show', $order);
        }

        try {
            return Inertia::location($payments->checkoutUrl($order));
        } catch (PaymentGatewayException $e) {
            report($e);
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Halaman pembayaran belum dapat dibuka. Coba lagi beberapa saat lagi.']);

            return to_route('account.orders.show', $order);
        }
    }

    /**
     * Notifikasi server-ke-server dari Midtrans. Tanda tangan membuktikan
     * pengirimnya, tetapi tidak mencakup `transaction_status`, jadi status
     * tetap ditanyakan ulang ke Midtrans. Kegagalan (5xx) membuat Midtrans
     * mengirim ulang.
     */
    public function notification(Request $request, MidtransClient $midtrans, PaymentService $payments): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'string'],
            'status_code' => ['required', 'string'],
            'gross_amount' => ['required', 'string'],
            'signature_key' => ['required', 'string'],
        ]);

        abort_unless($midtrans->isValidSignature($data['order_id'], $data['status_code'], $data['gross_amount'], $data['signature_key']), 403);

        $order = Order::query()
            ->where('number', $data['order_id'])
            ->where('payment_method', PaymentMethods::MIDTRANS)
            ->first();

        // Uji coba dari dashboard Midtrans memakai nomor pesanan rekaan.
        if ($order) {
            $payments->sync($order);
        }

        return response()->json(['ok' => true]);
    }
}
