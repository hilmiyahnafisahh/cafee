<?php

namespace App\Filament\Resources\PurchaseRequestResource\Pages;

use App\Filament\Resources\PurchaseRequestResource;
use App\Services\PurchaseRequestService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreatePurchaseRequest extends CreateRecord
{
    protected static string $resource = PurchaseRequestResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + [
            'code' => 'PR-'.now()->format('ymd').'-'.Str::upper(Str::random(4)),
            'requester_id' => auth()->id(),
            'status' => 'submitted',
        ];
    }

    protected function afterCreate(): void
    {
        $this->record->recalculateEstimate();
        app(PurchaseRequestService::class)->autoApproveIfOwner($this->record);
        app(PurchaseRequestService::class)->notifySubmitted($this->record->fresh('requester'));
    }
}
