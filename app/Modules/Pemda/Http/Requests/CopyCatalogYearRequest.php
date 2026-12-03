<?php

declare(strict_types=1);

namespace App\Modules\Pemda\Http\Requests;

use App\Modules\Core\Auth\Role;
use App\Modules\Core\Auth\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates POST /pemda/acuan/salin-tahun (PRD Pemda §6.6).
 */
final class CopyCatalogYearRequest extends FormRequest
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
        $currentYear = CarbonImmutable::now((string) config('sonar.display_timezone', 'Asia/Makassar'))->year;

        return [
            'from_year' => ['required', 'integer', 'min:2020', 'max:'.$currentYear],
            'to_year' => ['required', 'integer', 'min:2021', 'max:'.($currentYear + 1)],
        ];
    }
}
