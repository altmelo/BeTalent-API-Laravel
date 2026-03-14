<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchaseRequest;
use App\Models\Client;
use App\Models\Transaction;
use App\Services\Gateways\GatewayException;
use App\Services\Gateways\GatewayManager;
use Illuminate\Http\JsonResponse;

class TransactionController extends Controller
{
    public function __construct(private readonly GatewayManager $gatewayManager) {}

    /**
     * [PUBLIC] Process a purchase.
     * Level 1: amount comes directly from the request payload.
     */
    public function purchase(PurchaseRequest $request): JsonResponse
    {
        $client = Client::firstOrCreate(
            ['email' => $request->email],
            ['name'  => $request->name]
        );

        try {
            ['gateway' => $gateway, 'result' => $result] = $this->gatewayManager->charge([
                'amount'     => $request->amount,
                'name'       => $request->name,
                'email'      => $request->email,
                'cardNumber' => $request->card_number,
                'cvv'        => $request->cvv,
            ]);
        } catch (GatewayException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $transaction = Transaction::create([
            'client_id'         => $client->id,
            'gateway_id'        => $gateway->id,
            'external_id'       => $result['external_id'],
            'status'            => $result['status'],
            'amount'            => $request->amount,
            'card_last_numbers' => $result['card_last_numbers'],
        ]);

        return response()->json([
            'message'     => 'Payment processed successfully.',
            'transaction' => $transaction->load('client', 'gateway'),
        ], 201);
    }

    /**
     * [PRIVATE] List all transactions.
     */
    public function index(): JsonResponse
    {
        $transactions = Transaction::with('client', 'gateway')->latest()->paginate(20);

        return response()->json($transactions);
    }

    /**
     * [PRIVATE] Show transaction details.
     */
    public function show(Transaction $transaction): JsonResponse
    {
        return response()->json($transaction->load('client', 'gateway'));
    }

    /**
     * [PRIVATE] Refund a transaction (finance or admin only).
     */
    public function refund(Transaction $transaction): JsonResponse
    {
        if ($transaction->status === Transaction::STATUS_REFUNDED) {
            return response()->json(['message' => 'Transaction already refunded.'], 422);
        }

        if ($transaction->status !== Transaction::STATUS_PAID) {
            return response()->json(['message' => 'Only paid transactions can be refunded.'], 422);
        }

        try {
            $this->gatewayManager->refund($transaction->gateway, $transaction->external_id);
        } catch (GatewayException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $transaction->update(['status' => Transaction::STATUS_REFUNDED]);

        return response()->json([
            'message'     => 'Transaction refunded successfully.',
            'transaction' => $transaction->fresh('client', 'gateway'),
        ]);
    }
}
