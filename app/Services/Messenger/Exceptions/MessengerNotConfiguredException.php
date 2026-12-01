<?php

namespace App\Services\Messenger\Exceptions;

use App\Enums\MessengerProvider;
use RuntimeException;

class MessengerNotConfiguredException extends RuntimeException
{
    public function __construct(public readonly MessengerProvider $provider)
    {
        parent::__construct("ربات {$provider->label()} هنوز در .env تنظیم نشده است.");
    }
}
