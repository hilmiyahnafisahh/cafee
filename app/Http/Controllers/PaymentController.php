<?php

namespace App\Http\Controllers;

use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function webhook(Request $request, MidtransService $midtrans): JsonResponse
    {
        return $midtrans->handleNotification($request->all())
            ? response()->json(['ok' => true])
            : response()->json(['ok' => false], 403);
    }
}
