<?php

namespace App\Livewire;

use App\Models\ProductPriceChangeOperation;
use Livewire\Component;

class ActivePriceChange extends Component
{
    protected function getListeners(): array
    {
        if (app()->environment('local')) {
            return [
                'echo:price-change,PriceChangeProgressUpdated' => 'refreshProgress',
            ];
        }

        return [];
    }

    public function refreshProgress(): void
    {
        //
    }

    public function render()
    {
        $operation = ProductPriceChangeOperation::query()
            ->where('completed', false)
            ->latest('id')
            ->first();

        $progress = 0;

        if ($operation && $operation->total > 0) {
            $progress = (int) round(
                ($operation->processed + $operation->failed)
                / $operation->total * 100
            );
        }

        return view('livewire.active-price-change', [
            'operation' => $operation,
            'progress' => $progress,
        ]);
    }
}
