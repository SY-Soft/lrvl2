<?php

namespace App\Livewire;

use App\Models\ProductPriceChangeOperation;
use Livewire\Component;
use Livewire\Attributes\On;

class ActivePriceChange extends Component
{

    #[On('echo:price-change,PriceChangeProgressUpdated')]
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
