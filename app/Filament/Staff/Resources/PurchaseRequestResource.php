<?php

namespace App\Filament\Staff\Resources;

use App\Filament\Resources\PurchaseRequestResource as OwnerPurchaseRequestResource;
use App\Models\PurchaseRequest;
use Illuminate\Database\Eloquent\Builder;

/** Karyawan hanya melihat & mengelola pengajuan miliknya sendiri. */
class PurchaseRequestResource extends OwnerPurchaseRequestResource
{
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('requester_id', auth()->id());
    }

    public static function getNavigationBadge(): ?string
    {
        $count = PurchaseRequest::query()->where('requester_id', auth()->id())->where('status', 'approved')->count();

        return $count ? (string) $count : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => PurchaseRequestResource\Pages\ListPurchaseRequests::route('/'),
            'create' => PurchaseRequestResource\Pages\CreatePurchaseRequest::route('/create'),
            'view' => PurchaseRequestResource\Pages\ViewPurchaseRequest::route('/{record}'),
            'edit' => PurchaseRequestResource\Pages\EditPurchaseRequest::route('/{record}/edit'),
        ];
    }
}
