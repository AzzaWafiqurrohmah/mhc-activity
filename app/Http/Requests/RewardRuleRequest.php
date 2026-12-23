<?php

// app/Http/Requests/RewardRuleRequest.php
namespace App\Http\Requests;

use App\RewardRuleType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class RewardRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // exclude_unless: fields of another type are ignored (hidden inputs still get submitted).
        return [
            'reward_id'    => [$this->routeIs('staff.cs.reward.rules.store') ? 'required' : 'exclude', 'integer', 'exists:rewards,id'],
            'type'         => ['required', Rule::enum(RewardRuleType::class)],

            'min_amount'   => ['exclude_unless:type,min_purchase', 'required', 'integer', 'min:1', 'max:9999999999'],
            'is_multiple'  => ['exclude_unless:type,min_purchase', 'boolean'],
            'max_qty'      => ['exclude_unless:type,min_purchase', 'nullable', 'integer', 'min:1'],

            'product_note' => ['exclude_unless:type,specific_product', 'required', 'string', 'max:255'],
            'min_qty'      => ['exclude_unless:type,specific_product', 'nullable', 'integer', 'min:1'],

            // Periode berlaku berlaku untuk semua tipe. Kosong = tanpa batas.
            'valid_from'      => ['nullable', 'date_format:Y-m-d'],
            'valid_until'     => array_filter([
                'nullable',
                'date_format:Y-m-d',
                $this->filled('valid_from') ? 'after_or_equal:valid_from' : null,
            ]),
            'until_stock_out' => ['boolean'],

            'notes'        => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'valid_until.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
        ];
    }

    public function attributes(): array
    {
        return [
            'reward_id'    => 'hadiah',
            'type'         => 'tipe ketentuan',
            'min_amount'   => 'minimal belanja',
            'max_qty'      => 'maks per struk',
            'product_note' => 'produk',
            'min_qty'      => 'minimal jumlah beli',
            'valid_from'   => 'tanggal mulai',
            'valid_until'  => 'tanggal akhir',
            'notes'        => 'catatan',
        ];
    }

    /**
     * Data to save. Fields that don't belong to the chosen type are reset,
     * so changing a rule from "Minimal belanja" to "Kebijakan sales" leaves no leftovers.
     */
    public function ruleData(): array
    {
        $blank = [
            'min_amount' => null, 'is_multiple' => false, 'max_qty' => null,
            'product_note' => null, 'min_qty' => null,
            'valid_from' => null, 'valid_until' => null, 'until_stock_out' => false,
        ];

        $data = array_merge($blank, Arr::except($this->validated(), ['reward_id']));

        // "Lanjut sampai stok habis" tidak ada artinya tanpa tanggal akhir.
        $data['until_stock_out'] = filled($data['valid_until']) && (bool) $data['until_stock_out'];

        return $data;
    }
}