<?php

namespace App\Enums\Shop;

/** وضعیت موجودیِ یک سفارش. فقط InventoryService (زیر قفل ردیف سفارش) عوضش می‌کنه. */
enum StockState: string
{
    case None = 'none';
    case Reserved = 'reserved';
    case Deducted = 'deducted';
    case Released = 'released';
}
