<?php

namespace App\Filament\Staff\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource\Pages\ListOrders as Base;
use App\Filament\Staff\Resources\OrderResource;

class ListOrders extends Base
{
    protected static string $resource = OrderResource::class;
}
