<?php

namespace App\Services;

use App\Events\PriceChangeProgressUpdated;
use App\Models\ProductPriceChangeOperation;
use App\Models\ProductPriceChangeOperationItem;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ProductPriceChangeProcessor
{
    public function process(
        ProductPriceChangeOperationItem $item,
        int $cents,
        string $errorProductIds = '',
        string $fixedErrorProductIds = '',
        int $attempt = 1,
    ): void {
        $item->refresh();

        if (! $item->force_fail) {
            $this->claimErrorRequest($item);
        }

        if ($item->force_fail) {
            throw new RuntimeException(
                'Demo queue failure for product #' . $item->product_id
            );
        }

        $errorIds = $this->parseIds($errorProductIds);
        $fixedIds = $this->parseIds($fixedErrorProductIds);

        $productId = (int) $item->product_id;

        $mustFail = in_array($productId, $errorIds, true);

        $fixedOnRetry = in_array($productId, $fixedIds, true)
            && $attempt >= 2;

        if ($mustFail && ! $fixedOnRetry) {
            throw new RuntimeException(
                "Demo error for product #{$productId}"
            );
        }

        $product = $item->product;

        if (! $product) {
            $this->markFailed($item, 'Product not found');
            return;
        }

        // Задержка оставлена только для демонстрации в Docker.
        if (app()->environment('local')) {
            sleep(2);
        }

        $product->refresh();

        $whole = floor((float) $product->price);

        $product->update([
            'price' => $whole + ($cents / 100),
        ]);

        $item->update([
            'status' => 'processed',
            'error' => null,
        ]);

        $operation = $item->operation;

        if ($operation) {
            $operation->increment('processed');

            $this->checkCompleted($operation);

            if (app()->environment('local')) {
                PriceChangeProgressUpdated::dispatch($operation->id);
            }
        }

        Log::info('PRODUCT PRICE CHANGE COMPLETED', [
            'item' => $item->id,
            'product' => $product->id,
            'operation' => $operation?->id,
        ]);
    }

    public function markFailed(
        ProductPriceChangeOperationItem $item,
        string $error,
    ): void {
        $item->refresh();

        if ($item->status === 'failed' || $item->status === 'processed') {
            return;
        }

        $item->update([
            'status' => 'failed',
            'error' => $error,
        ]);

        $operation = $item->operation;

        if ($operation) {
            $operation->increment('failed');
            $this->checkCompleted($operation);
        }

        Log::warning('PRODUCT PRICE CHANGE FAILED', [
            'item' => $item->id,
            'product' => $item->product_id,
            'operation' => $operation?->id,
            'error' => $error,
        ]);
    }

    private function claimErrorRequest(
        ProductPriceChangeOperationItem $item,
    ): void {
        $claimed = ProductPriceChangeOperation::query()
            ->whereKey($item->operation_id)
            ->where('errors_to_create', '>', 0)
            ->decrement('errors_to_create');

        if ($claimed === 1) {
            $item->update(['force_fail' => true]);
            $item->refresh();
        }
    }

    private function checkCompleted(
        ProductPriceChangeOperation $operation,
    ): void {
        $operation->refresh();

        if (($operation->processed + $operation->failed) >= $operation->total) {
            $operation->update(['completed' => true]);
        }
    }

    private function parseIds(string $ids): array
    {
        return array_map(
            'intval',
            preg_split('/[\s,;]+/', trim($ids), -1, PREG_SPLIT_NO_EMPTY)
        );
    }
}
