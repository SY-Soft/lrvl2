<?php

namespace App\Listeners;

use App\Events\PriceChangeProgressUpdated;
use Illuminate\Support\Facades\Log;

class LogPriceChangeProgress
{
    public function handle(PriceChangeProgressUpdated $event): void
    {
        Log::info('PRICE CHANGE PROGRESS EVENT', [
            'operation' => $event->operationId,
        ]);
    }
}
