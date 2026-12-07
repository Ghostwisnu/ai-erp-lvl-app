<?php

namespace App\Rules;

use App\Models\Item;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validasi kategori item (lewat `item_categories.code`).
 *
 * Dipakai dokumen: header BOM harus item kategori FG; baris BOM harus
 * material atau HFG (D2/D4).
 */
class ItemCategoryCode implements ValidationRule
{
    /** @param array<int, string> $allowedCodes */
    public function __construct(private readonly array $allowedCodes) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $item = Item::query()->with('category')->find($value);

        if ($item === null) {
            return; // ditangani rule exists
        }

        $code = $item->category->code ?? null;

        if ($code === null || ! in_array($code, $this->allowedCodes, true)) {
            $fail('Item pada :attribute harus berkategori '.implode(' / ', $this->allowedCodes).'.');
        }
    }
}
