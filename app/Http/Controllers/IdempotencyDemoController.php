<?php

namespace App\Http\Controllers;

use App\Models\DemoOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class IdempotencyDemoController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate(['sku' => 'required|in:laravel-guide', 'quantity' => 'required|integer|min:1|max:10']);
        $key = Validator::make(['key' => $request->header('Idempotency-Key')], [
            'key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/'],
        ])->validate()['key'];
        $quantity = (int) $data['quantity'];
        $hash = hash('sha256', json_encode(['sku' => $data['sku'], 'quantity' => $quantity]));

        // The database UNIQUE constraint, not a separate exists() check, prevents duplicates.
        $order = DemoOrder::firstOrCreate(
            ['idempotency_key' => $key],
            ['request_hash' => $hash, 'sku' => $data['sku'], 'quantity' => $quantity, 'total_paise' => 49900 * $quantity],
        );
        if (! hash_equals($order->request_hash, $hash)) {
            return response()->json(['message' => 'This key was already used with a different request. Use a new key for a new purchase.'], 409);
        }

        return response()->json(['order' => [
            'id' => $order->id, 'sku' => $order->sku, 'quantity' => (int) $order->quantity,
            'total_paise' => (int) $order->total_paise, 'currency' => 'INR',
        ]], $order->wasRecentlyCreated ? 201 : 200)->header('Idempotency-Replayed', $order->wasRecentlyCreated ? 'false' : 'true');
    }
}
