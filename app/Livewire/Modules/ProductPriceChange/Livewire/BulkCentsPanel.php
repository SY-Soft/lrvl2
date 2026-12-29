<?php

namespace App\Livewire\Modules\ProductPriceChange\Livewire;

use App\Jobs\ProductPriceChangeJob;
use App\Models\Product;
use App\Models\ProductPriceChangeOperation;
use App\Models\ProductPriceChangeOperationItem;
use App\Services\ProductPriceChangeProcessor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Reactive;
use Livewire\Component;

class BulkCentsPanel extends Component
{
    public int $cents = 25;

    public string $errorProductIds = '';
    public string $fixedErrorProductIds = '';

    public bool $showPlannedErrors = false;

    public ?ProductPriceChangeOperation $operation = null;

    #[Reactive]
    public string $sort = 'name';

    public function mount(): void
    {
        $this->operation = ProductPriceChangeOperation::query()
            ->where('completed', false)
            ->latest('id')
            ->first();
    }

    public function togglePlannedErrors(): void
    {
        $this->showPlannedErrors = ! $this->showPlannedErrors;
    }

    public function apply(): void
    {
        if ($this->isRunning()) {
            return;
        }

        $query = Product::query();

        match ($this->sort) {
            'name' => $query->orderBy('name'),
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'newest' => $query->orderByDesc('created_at'),
            default => $query->orderBy('name'),
        };

        $products = $query->get();

        $this->operation = ProductPriceChangeOperation::create([
            'uuid' => (string) Str::uuid(),
            'cents' => $this->cents,
            'total' => $products->count(),
            'processed' => 0,
            'failed' => 0,
            'errors_to_create' => 0,
            'completed' => $products->isEmpty(),
        ]);

        foreach ($products as $product) {
            $item = ProductPriceChangeOperationItem::create([
                'operation_id' => $this->operation->id,
                'product_id' => $product->id,
                'status' => 'pending',
                'attempts' => 0,
                'force_fail' => false,
            ]);

            if (app()->environment('local')) {
                ProductPriceChangeJob::dispatch(
                    $item->id,
                    $this->cents,
                    $this->errorProductIds,
                    $this->fixedErrorProductIds,
                );
            }
        }
    }

    public function processBatch(): void
    {
        if (app()->environment('local') || ! $this->isRunning()) {
            return;
        }

        $processor = app(ProductPriceChangeProcessor::class);

        // За один запрос обрабатываем не более трёх товаров.
        $items = ProductPriceChangeOperationItem::query()
            ->where('operation_id', $this->operation->id)
            ->where('status', 'pending')
            ->orderBy('id')
            ->limit(3)
            ->get();

        foreach ($items as $item) {
            // Атомарно забираем элемент, чтобы не обработать его дважды.
            $claimed = ProductPriceChangeOperationItem::query()
                ->whereKey($item->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'processing',
                    'attempts' => DB::raw('attempts + 1'),
                ]);

            if (! $claimed) {
                continue;
            }

            $item->refresh();

            try {
                $processor->process(
                    $item,
                    $this->operation->cents,
                    $this->errorProductIds,
                    $this->fixedErrorProductIds,
                    $item->attempts,
                );
            } catch (\Throwable $e) {
                if ($item->attempts >= 3) {
                    $processor->markFailed($item, $e->getMessage());
                } else {
                    // Оставляем задачу для следующего Livewire-запроса.
                    $item->update([
                        'status' => 'pending',
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        $this->operation->refresh();

        if ($this->operation->processed + $this->operation->failed >= $this->operation->total) {
            $this->operation->update(['completed' => true]);
        }
    }

    public function createError(): void
    {
        if (! $this->operation || ! $this->isRunning()) {
            return;
        }

        $this->operation->increment('errors_to_create');
        $this->operation->refresh();
    }

    public function isRunning(): bool
    {
        return $this->operation
            ? ! $this->operation->fresh()?->completed
            : ProductPriceChangeOperation::where('completed', false)->exists();
    }

    public function getProgressProperty(): int
    {
        $operation = $this->operation?->fresh();

        if (! $operation || $operation->total === 0) {
            return 0;
        }

        return (int) round(
            ($operation->processed + $operation->failed)
            / $operation->total * 100
        );
    }

    public function getFailedItemsProperty()
    {
        if (! $this->operation) {
            return collect();
        }

        return ProductPriceChangeOperationItem::query()
            ->with('product:id,name')
            ->where('operation_id', $this->operation->id)
            ->where('status', 'failed')
            ->orderBy('id')
            ->get();
    }

    public function render()
    {
        return view(
            'livewire.modules.product-price-change.livewire.bulk-cents-panel'
        );
    }
}
