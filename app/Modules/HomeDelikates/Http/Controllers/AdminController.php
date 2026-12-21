<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\HomeDelikates\Models\Attribute;
use App\Modules\HomeDelikates\Models\AttributeOption;
use App\Modules\HomeDelikates\Models\B2bInquiry;
use App\Modules\HomeDelikates\Models\Category;
use App\Modules\HomeDelikates\Models\Order;
use App\Modules\HomeDelikates\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function index(): View
    {
        return view('home-delikates.admin', [
            'categories' => Category::query()->withCount('products')->orderBy('sort_order')->get(),
            'attributes' => Attribute::query()->with('options')->orderBy('sort_order')->get(),
            'products' => Product::query()->with(['category', 'variants', 'attributeOptions', 'images'])->orderBy('sort_order')->get(),
            'orders' => Order::query()->with('items')->latest()->limit(50)->get(),
            'inquiries' => B2bInquiry::query()->latest()->limit(50)->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'unique:hd_categories,slug'],
            'parent_id' => ['nullable', 'integer', 'exists:hd_categories,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        Category::query()->create([...$data, 'slug' => ($data['slug'] ?? '') ?: Str::slug($data['name']), 'is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Категорію створено.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', Rule::unique('hd_categories', 'slug')->ignore($category->id)],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $category->update([...$data, 'is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Категорію оновлено.');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        abort_if($category->products()->exists(), 422, 'Спочатку перенесіть товари з категорії.');
        $category->delete();

        return back()->with('success', 'Категорію видалено.');
    }

    public function storeAttribute(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:hd_attributes,slug'],
            'options' => ['required', 'string', 'max:2000'],
            'is_filterable' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $attribute = Attribute::query()->create([
                'name' => $data['name'], 'slug' => ($data['slug'] ?? '') ?: Str::slug($data['name']),
                'is_filterable' => $request->boolean('is_filterable'),
            ]);
            foreach ($this->optionNames($data['options']) as $index => $name) {
                $attribute->options()->create(['name' => $name, 'slug' => Str::slug($name), 'sort_order' => $index + 1]);
            }
        });

        return back()->with('success', 'Атрибут створено.');
    }

    public function destroyAttribute(Attribute $attribute): RedirectResponse
    {
        $attribute->delete();

        return back()->with('success', 'Атрибут видалено.');
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $product = Product::query()->create($this->productData($request));
        $this->syncProductDetails($request, $product);

        return back()->with('success', 'Товар створено.');
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        $product->update($this->productData($request, $product));
        $this->syncProductDetails($request, $product);

        return back()->with('success', 'Товар оновлено.');
    }

    public function destroyProduct(Product $product): RedirectResponse
    {
        $product->update(['is_active' => false]);
        $product->delete();

        return back()->with('success', 'Товар архівовано.');
    }

    public function updateOrder(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['awaiting_confirmation', 'confirmed', 'preparing', 'ready_to_ship', 'shipped', 'completed', 'cancelled'])],
            'payment_status' => ['required', Rule::in(['not_required', 'pending', 'paid', 'failed', 'refunded'])],
        ]);
        $order->update($data);

        return back()->with('success', 'Статус замовлення оновлено.');
    }

    public function updateInquiry(Request $request, B2bInquiry $inquiry): RedirectResponse
    {
        $inquiry->update($request->validate(['status' => ['required', Rule::in(['new', 'contacted', 'qualified', 'closed'])]]));

        return back()->with('success', 'Статус B2B-заявки оновлено.');
    }

    /** @return array<string, mixed> */
    private function productData(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('hd_products', 'slug')->ignore($product?->id)],
            'sku_base' => ['nullable', 'string', 'max:80', Rule::unique('hd_products', 'sku_base')->ignore($product?->id)],
            'category_id' => ['required', 'integer', 'exists:hd_categories,id'],
            'short_description' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:10000'],
            'composition' => ['nullable', 'string', 'max:3000'],
            'storage_conditions' => ['nullable', 'string', 'max:240'],
            'shelf_life' => ['nullable', 'string', 'max:120'],
            'visual_tone' => ['nullable', 'string', 'max:30'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'attribute_options' => ['nullable', 'array'],
            'attribute_options.*' => ['integer', 'exists:hd_attribute_options,id'],
            'image' => ['nullable', 'image', 'max:8192'],
            'image_alt' => ['nullable', 'string', 'max:180'],
            'variant_label' => ['required', 'array', 'min:1', 'max:20'],
            'variant_label.*' => ['required', 'string', 'max:100'],
            'variant_sku' => ['required', 'array', 'min:1', 'max:20'],
            'variant_sku.*' => ['required', 'string', 'max:100'],
            'variant_weight' => ['required', 'array', 'min:1', 'max:20'],
            'variant_weight.*' => ['nullable', 'integer', 'min:1'],
            'variant_price' => ['required', 'array', 'min:1', 'max:20'],
            'variant_price.*' => ['required', 'numeric', 'min:0'],
            'variant_wholesale_price' => ['required', 'array', 'min:1', 'max:20'],
            'variant_wholesale_price.*' => ['nullable', 'numeric', 'min:0'],
            'variant_stock' => ['required', 'array', 'min:1', 'max:20'],
            'variant_stock.*' => ['nullable', 'integer', 'min:0'],
        ]);

        return [
            'name' => $data['name'], 'slug' => ($data['slug'] ?? '') ?: Str::slug($data['name']),
            'sku_base' => ($data['sku_base'] ?? '') ?: null, 'category_id' => $data['category_id'],
            'short_description' => $data['short_description'] ?? null, 'description' => $data['description'] ?? null,
            'composition' => $data['composition'] ?? null, 'storage_conditions' => $data['storage_conditions'] ?? null,
            'shelf_life' => $data['shelf_life'] ?? null, 'visual_tone' => ($data['visual_tone'] ?? '') ?: 'smoke',
            'sort_order' => $data['sort_order'] ?? 0, 'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function syncProductDetails(Request $request, Product $product): void
    {
        DB::transaction(function () use ($request, $product): void {
            $rawOptionIds = $request->input('attribute_options', []);
            /** @var list<mixed> $optionInput */
            $optionInput = is_array($rawOptionIds) ? array_values($rawOptionIds) : [];
            $optionIds = collect($optionInput)->map(fn (mixed $id): int => (int) $id)->unique();
            /** @var \Illuminate\Database\Eloquent\Collection<int, AttributeOption> $options */
            $options = AttributeOption::query()->whereIn('id', $optionIds)->get();
            $product->attributeOptions()->sync($options->mapWithKeys(fn (AttributeOption $option) => [$option->id => ['attribute_id' => $option->attribute_id]])->all());

            $product->variants()->delete();
            foreach ($request->input('variant_label', []) as $index => $label) {
                $product->variants()->create([
                    'label' => $label, 'sku' => $request->input("variant_sku.{$index}"),
                    'weight_grams' => $request->input("variant_weight.{$index}") ?: null,
                    'retail_price_minor' => (int) round(((float) $request->input("variant_price.{$index}")) * 100),
                    'wholesale_price_minor' => $request->input("variant_wholesale_price.{$index}") === null || $request->input("variant_wholesale_price.{$index}") === ''
                        ? null : (int) round(((float) $request->input("variant_wholesale_price.{$index}")) * 100),
                    'stock_quantity' => $request->input("variant_stock.{$index}") === null || $request->input("variant_stock.{$index}") === ''
                        ? null : (int) $request->input("variant_stock.{$index}"),
                    'minimum_quantity' => 1, 'is_active' => true,
                ]);
            }

            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('home-delikates/products', 'public');
                if (! is_string($path) || $path === '') {
                    throw ValidationException::withMessages([
                        'image' => 'Не вдалося зберегти фото. Спробуйте ще раз або зверніться до адміністратора.',
                    ]);
                }
                $product->images()->update(['is_primary' => false]);
                $product->images()->create(['path' => $path, 'alt_text' => $request->input('image_alt') ?: $product->name, 'is_primary' => true]);
            }
        });
    }

    /** @return list<string> */
    private function optionNames(string $value): array
    {
        return collect(preg_split('/[,\n]+/u', $value) ?: [])
            ->map(fn (string $option) => trim($option))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
