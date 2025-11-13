<?php

namespace App\Services\Finance;

use App\Enums\FinancialItemType;
use App\Models\FinancialItemPrice;
use Illuminate\Database\Eloquent\Collection;

class FinancialItemPriceService
{
    /**
     * Create a new financial item price.
     */
    public function create(array $data): FinancialItemPrice
    {
        return FinancialItemPrice::create([
            'item_type' => $data['item_type'] instanceof FinancialItemType ? $data['item_type']->value : $data['item_type'],
            'action_type' => $data['action_type'] instanceof FinancialItemType ? $data['action_type']->value : $data['action_type'],
            'period_months' => $data['period_months'] ?? null,
            'price' => $data['price'],
        ]);
    }

    /**
     * Update an existing financial item price.
     */
    public function update(int $id, array $data): FinancialItemPrice
    {
        $price = FinancialItemPrice::findOrFail($id);

        $price->update([
            'item_type' => $data['item_type'] ?? $price->item_type,
            'action_type' => $data['action_type'] ?? $price->action_type,
            'period_months' => $data['period_months'] ?? $price->period_months,
            'price' => $data['price'] ?? $price->price,
        ]);

        return $price;
    }

    /**
     * Get all prices or filter by conditions.
     */
    public function list(array $filters = []): Collection
    {
        $query = FinancialItemPrice::query();

        if (! empty($filters['item_type'])) {
            $query->where('item_type', $filters['item_type']);
        }

        if (! empty($filters['action_type'])) {
            $query->where('action_type', $filters['action_type']);
        }

        if (! empty($filters['period_months'])) {
            $query->where('period_months', $filters['period_months']);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * Get a single financial item price by ID.
     */
    public function find(int $id): FinancialItemPrice
    {
        return FinancialItemPrice::findOrFail($id);
    }

    /**
     * Get price by item type, action type, and optionally period.
     */
    public function getPrice(string $itemType, string $actionType, ?int $periodMonths = null): ?FinancialItemPrice
    {
        return FinancialItemPrice::query()
            ->where('item_type', $itemType)
            ->where('action_type', $actionType)
            ->when($periodMonths, fn ($q) => $q->where('period_months', $periodMonths))
            ->first();
    }

    /**
     * Soft delete a financial item price.
     */
    public function delete(int $id): bool
    {
        $price = FinancialItemPrice::findOrFail($id);

        return $price->delete();
    }
}
