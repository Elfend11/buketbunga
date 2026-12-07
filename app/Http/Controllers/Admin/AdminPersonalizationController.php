<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PersonalizationOption;
use App\Models\PersonalizationValue;
use App\Models\Product;
use Illuminate\Http\Request;

class AdminPersonalizationController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
        ]);
        $search = trim((string) $request->query('q', ''));
        $query = PersonalizationOption::with(['values', 'products'])->latest();
        $selectedProduct = isset($validated['product_id'])
            ? Product::findOrFail((int) $validated['product_id'])
            : null;
        if ($selectedProduct) {
            $query->whereHas('products', fn ($builder) => $builder->whereKey($selectedProduct->id));
        }
        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        $options = $query->paginate(8)->withQueryString();
        $products = Product::orderBy('name')->get();
        return view('admin.personalization.index', compact('options', 'products', 'search', 'selectedProduct'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:select,radio,color_swatch'],
            'is_required' => ['nullable', 'boolean'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
        ]);

        $option = PersonalizationOption::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'is_required' => $request->boolean('is_required'),
        ]);

        $option->products()->sync($validated['product_ids'] ?? []);
        return back()->with('success', 'Opsi personalisasi berhasil ditambahkan.');
    }

    public function storeValue(Request $request, int $optionId)
    {
        $option = PersonalizationOption::findOrFail($optionId);
        $validated = $request->validate([
            'value_name' => ['required', 'string', 'max:100'],
            'additional_price' => ['required', 'numeric', 'min:0'],
            'color_hex' => ['nullable', 'string', 'max:20'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        PersonalizationValue::create([
            'option_id' => $option->id,
            'value_name' => $validated['value_name'],
            'additional_price' => $validated['additional_price'],
            'color_hex' => $validated['color_hex'] ?? null,
            'is_available' => $request->boolean('is_available'),
        ]);

        return back()->with('success', 'Nilai personalisasi berhasil ditambahkan.');
    }

    public function update(Request $request, int $optionId)
    {
        $option = PersonalizationOption::findOrFail($optionId);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:select,radio,color_swatch'],
            'is_required' => ['nullable', 'boolean'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
        ]);
        $option->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'is_required' => $request->boolean('is_required'),
        ]);
        $option->products()->sync($validated['product_ids'] ?? []);
        return back()->with('success', 'Opsi personalisasi berhasil diperbarui.');
    }

    public function updateValue(Request $request, int $optionId, int $valueId)
    {
        $option = PersonalizationOption::findOrFail($optionId);
        $value = PersonalizationValue::where('option_id', $option->id)->findOrFail($valueId);
        $validated = $request->validate([
            'value_name' => ['required', 'string', 'max:100'],
            'additional_price' => ['required', 'numeric', 'min:0'],
            'color_hex' => ['nullable', 'string', 'max:20'],
            'is_available' => ['nullable', 'boolean'],
        ]);
        $value->update([
            'value_name' => $validated['value_name'],
            'additional_price' => $validated['additional_price'],
            'color_hex' => $validated['color_hex'] ?? null,
            'is_available' => $request->boolean('is_available'),
        ]);
        return back()->with('success', 'Nilai personalisasi berhasil diperbarui.');
    }

    public function destroyValue(int $optionId, int $valueId)
    {
        PersonalizationValue::where('option_id', $optionId)->findOrFail($valueId)->delete();
        return back()->with('success', 'Nilai personalisasi berhasil dihapus.');
    }

    public function destroy(int $optionId)
    {
        PersonalizationOption::findOrFail($optionId)->delete();
        return back()->with('success', 'Opsi personalisasi berhasil dihapus.');
    }
}
