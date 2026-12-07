<?php

namespace App\Http\Requests\Admin;

use App\Models\Currency;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\Validator;

class CurrencyRequest extends MasterDataFormRequest
{
    /** @return array<string, array<int, string|Unique>> */
    public function rules(): array
    {
        $id = $this->boundKey('currency');

        return [
            'code' => ['required', 'string', 'size:3', 'alpha_num', Rule::unique('currencies', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:255'],
            'symbol' => ['nullable', 'string', 'max:10'],
            'exchange_rate' => ['required', 'numeric', 'min:0'],
            'is_base' => ['sometimes', 'boolean'],
            'effective_date' => ['nullable', 'date'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'code' => 'kode mata uang',
            'name' => 'nama mata uang',
            'symbol' => 'simbol',
            'exchange_rate' => 'kurs',
            'is_base' => 'mata uang dasar',
            'effective_date' => 'tanggal berlaku',
        ];
    }

    /**
     * Validasi tepat 1 mata uang dasar (D12).
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->boolean('is_base')) {
                    return;
                }

                $currentId = $this->boundKey('currency');

                $otherBase = Currency::where('is_base', true)
                    ->when($currentId !== null, fn ($query) => $query->whereKeyNot($currentId))
                    ->exists();

                if ($otherBase) {
                    $validator->errors()->add('is_base', 'Hanya satu mata uang yang boleh menjadi mata uang dasar. Nonaktifkan mata uang dasar lain terlebih dahulu.');
                }
            },
        ];
    }
}
