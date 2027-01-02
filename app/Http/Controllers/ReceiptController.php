<?php

namespace App\Http\Controllers;

use App\Models\PurchaseRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReceiptController extends Controller
{
    /** Nota hanya untuk owner dan pengajunya. */
    public function __invoke(PurchaseRequest $purchaseRequest): StreamedResponse
    {
        Gate::authorize('view', $purchaseRequest);
        abort_if(blank($purchaseRequest->receipt_image), 404);

        // Nota lama masih tersimpan di disk public.
        $disk = Storage::disk(Storage::disk('local')->exists($purchaseRequest->receipt_image) ? 'local' : 'public');
        abort_unless($disk->exists($purchaseRequest->receipt_image), 404);

        return $disk->response($purchaseRequest->receipt_image);
    }
}
