<?php

namespace App\Http\Requests\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Basis request untuk CRUD master data.
 *
 * `route()` mengembalikan `object|string`; helper ini menyempitkan tipenya
 * menjadi primary key model ter-bind (atau null saat create) sehingga
 * `Rule::unique()->ignore()` menerima int|null yang terdefinisi.
 */
abstract class MasterDataFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi via middleware permission spatie
    }

    /**
     * Primary key model hasil route-model binding untuk parameter route tertentu.
     */
    protected function boundKey(string $parameter): ?int
    {
        $record = $this->route($parameter);

        if ($record instanceof Model) {
            $key = $record->getKey();

            return is_int($key) ? $key : (is_numeric($key) ? (int) $key : null);
        }

        return null;
    }
}
