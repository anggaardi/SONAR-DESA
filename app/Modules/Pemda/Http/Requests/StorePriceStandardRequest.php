<?php

declare(strict_types=1);

namespace App\Modules\Pemda\Http\Requests;

use App\Modules\Core\Auth\Role;
use App\Modules\Core\Auth\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates POST /pemda/acuan (PRD Pemda §6.6 & §6.8).
 * Regency is never accepted from form input; it is always derived from $request->user()->regency.
 */
final class StorePriceStandardRequest extends FormRequest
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
        $currentYear = CarbonImmutable::now((string) config('sonar.display_timezone', 'Asia/Makassar'))->year;
        $year = $this->integer('year', $currentYear);

        return [
            'code' => [
                'required',
                'string',
                'max:32',
                Rule::unique('price_standards', 'code')
                    ->where('regency', $regency)
                    ->where('year', $year),
            ],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:32'],
            'price_rp' => ['required', 'integer', 'min:1', 'max:10000000000'],
            'year' => ['required', 'integer', 'min:2020', 'max:'.($currentYear + 1)],
            'source_ref' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $year = $this->input('year');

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
