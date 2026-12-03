<?php

declare(strict_types=1);

namespace App\Modules\Pemda\Http\Requests;

use App\Modules\Core\Auth\Role;
use App\Modules\Core\Auth\User;
use App\Modules\Standard\Models\PriceStandard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates PATCH /pemda/acuan/{standard} (PRD Pemda §6.6 & §6.8).
 */
final class UpdatePriceStandardRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasRole(Role::Pemda) && ! blank($user->regency);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $regency = (string) $user->regency;
        $standard = $this->route('standard');
        $standardId = $standard instanceof PriceStandard ? $standard->id : null;
        $standardYear = $standard instanceof PriceStandard ? $standard->year : 0;

        return [
            'code' => [
                'required',
                'string',
                'max:32',
                Rule::unique('price_standards', 'code')
                    ->where('regency', $regency)
                    ->where('year', $standardYear)
                    ->ignore($standardId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:32'],
            'price_rp' => ['required', 'integer', 'min:1', 'max:10000000000'],
            'source_ref' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $standard = $this->route('standard');
        $year = $standard instanceof PriceStandard ? $standard->year : '';

        return [
            'code.unique' => "Kode sudah dipakai di katalog {$year}.",
            'code.required' => 'Kode acuan wajib diisi.',
            'name.required' => 'Nama item acuan wajib diisi.',
            'unit.required' => 'Satuan wajib diisi.',
            'price_rp.required' => 'Harga acuan wajib diisi.',
            'price_rp.min' => 'Harga acuan minimal Rp1.',
            'price_rp.max' => 'Harga acuan maksimal Rp10.000.000.000.',
            'source_ref.required' => 'Sumber acuan (mis. nomor Perbup / SSH) wajib diisi.',
        ];
    }
}
