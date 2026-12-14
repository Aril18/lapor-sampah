<?php

namespace App\Http\Requests;

use App\Models\Tagihan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TagihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Tagihan::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where(fn ($query) => $query->where('is_admin', 0)
                ->whereNotIn('id', \App\Models\CollectionStaff::query()->whereNotNull('user_id')->select('user_id')))],
            'kind' => ['required', Rule::in(['monthly', 'pickup'])],
            'period' => [Rule::requiredIf($this->input('kind') === 'monthly'), 'nullable', 'date_format:Y-m'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'amount' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'due_date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function attributes(): array
    {
        return ['user_id' => __('Penerima tagihan'), 'kind' => __('Jenis layanan'), 'period' => __('Periode iuran'),
            'title' => __('Judul tagihan'), 'description' => __('Keterangan'), 'amount' => __('Nominal (Rp)'), 'due_date' => __('Jatuh tempo')];
    }
}
