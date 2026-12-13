<?php

namespace App\Filament\Staff\Resources;

use App\Filament\Resources\OrderResource as OwnerOrderResource;

class OrderResource extends OwnerOrderResource
{
    public static function getPages(): array
    {
        return [
            'index' => OrderResource\Pages\ListOrders::route('/'),
            'view' => OrderResource\Pages\ViewOrder::route('/{record}'),
        ];
    }
}
