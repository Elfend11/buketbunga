<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Validation\ValidationException;

class PriceEstimatorService
{
    public function estimate(
        Product $product,
        array $optionValueIds,
        array $addOnIds
    ): array {
        if (!$product->is_available || !$product->price_confirmed) {
            throw ValidationException::withMessages([
                'product' => 'Harga dan ketersediaan produk belum dikonfirmasi.',
            ]);
        }

        $selectedOptionValueIds = $this->normalizeIds($optionValueIds, 'option_value_ids');
        $selectedAddOnIds = $this->normalizeIds($addOnIds, 'add_on_ids');
        $options = $product->personalizationOptions()
            ->with(['values' => fn ($query) => $query->where('is_available', true)])
            ->get();
        $availableValueIds = $options->flatMap(fn ($option) => $option->values)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (array_diff($selectedOptionValueIds, $availableValueIds) !== []) {
            throw ValidationException::withMessages([
                'option_value_ids' => 'Pilihan personalisasi tidak tersedia untuk produk ini.',
            ]);
        }

        foreach ($options as $option) {
            $selectedForOption = $option->values
                ->whereIn('id', $selectedOptionValueIds);

            if ($option->is_required && $selectedForOption->isEmpty()) {
                throw ValidationException::withMessages([
                    'option_value_ids' => 'Pilihan "' . $option->name . '" wajib dipilih.',
                ]);
            }

            if (in_array($option->type, ['radio', 'select'], true) && $selectedForOption->count() > 1) {
                throw ValidationException::withMessages([
                    'option_value_ids' => 'Pilih satu nilai untuk opsi "' . $option->name . '".',
                ]);
            }
        }

        $optionValues = $options->flatMap(fn ($option) => $option->values
            ->whereIn('id', $selectedOptionValueIds));

        $selectedAddOns = $product->addOns()
            ->where('is_available', true)
            ->get();
        $availableAddOnIds = $selectedAddOns->pluck('id')->map(fn ($id) => (int) $id)->all();

        if (array_diff($selectedAddOnIds, $availableAddOnIds) !== []) {
            throw ValidationException::withMessages([
                'add_on_ids' => 'Tambahan yang dipilih tidak tersedia untuk produk ini.',
            ]);
        }

        $selectedAddOns = $selectedAddOns
            ->whereIn('id', $selectedAddOnIds);

        $basePrice = (float) $product->price;
        $personalizationTotal = (float) $optionValues->sum('additional_price');
        $addOnTotal = (float) $selectedAddOns->sum('price');
        $estimatedTotal = $basePrice + $personalizationTotal + $addOnTotal;

        return [
            'base_price' => $basePrice,
            'personalization_total' => $personalizationTotal,
            'add_on_total' => $addOnTotal,
            'estimated_total' => $estimatedTotal,
            'option_values' => $optionValues->map(fn ($value) => [
                'id' => $value->id,
                'name' => $value->value_name,
                'additional_price' => (float) $value->additional_price,
            ])->values(),
            'add_ons' => $selectedAddOns->map(fn ($addOn) => [
                'id' => $addOn->id,
                'name' => $addOn->name,
                'price' => (float) $addOn->price,
            ])->values(),
        ];
    }

    private function normalizeIds(array $ids, string $field): array
    {
        $normalized = [];
        foreach (collect($ids)->flatten()->all() as $id) {
            if (!is_scalar($id) || filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
                throw ValidationException::withMessages([
                    $field => 'Pilihan yang dikirim tidak valid.',
                ]);
            }

            $normalized[] = (int) $id;
        }

        return array_values(array_unique($normalized));
    }
}
