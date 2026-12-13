<?php

namespace App\Filament\Pages;

use App\Filament\Staff\Pages\Cashier as StaffCashier;

/** Owner juga bisa membuka kasir dari panel owner. */
class Cashier extends StaffCashier
{
    protected static ?string $navigationGroup = 'Transaksi';

    protected static ?int $navigationSort = -1;
}
