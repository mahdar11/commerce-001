<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Http\Requests\Admin\AttributeValueRequest;
use Modules\Catalog\Infrastructure\Models\Attribute;
use Modules\Catalog\Infrastructure\Models\AttributeValue;
use Modules\Catalog\Infrastructure\Queries\AdminAttributeQuery;
use Modules\Catalog\Infrastructure\Services\AttributeValueEditor;

/**
 * Nilai atribut (ukuran, warna) di panel admin. AttributeValueInUse dipetakan ke error form
 * "attribute_value" oleh CatalogServiceProvider.
 */
final class AttributeController
{
    public function __construct(private readonly AttributeValueEditor $editor) {}

    public function index(AdminAttributeQuery $query): Response
    {
        return Inertia::render('Catalog/Admin/Attributes/Index', ['attributes' => $query->all()]);
    }

    public function storeValue(AttributeValueRequest $request, Attribute $attribute): RedirectResponse
    {
        $value = $this->editor->add(
            $attribute,
            (string) $request->input('value'),
            (string) $request->input('label'),
            $request->hexColor(),
            (int) $request->input('sort_order'),
        );

        return $this->backToList("{$attribute->name} {$value->label} ditambahkan.");
    }

    public function updateValue(AttributeValueRequest $request, AttributeValue $attributeValue): RedirectResponse
    {
        $this->editor->update($attributeValue, (string) $request->input('label'), $request->hexColor(), (int) $request->input('sort_order'));

        return $this->backToList("{$attributeValue->label} disimpan.");
    }

    public function destroyValue(AttributeValue $attributeValue): RedirectResponse
    {
        $this->editor->delete($attributeValue);

        return $this->backToList("{$attributeValue->label} dihapus.");
    }

    private function backToList(string $message): RedirectResponse
    {
        return to_route('admin.catalog.attributes.index')->with('flash.success', $message);
    }
}
