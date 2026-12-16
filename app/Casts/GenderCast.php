<?php

namespace App\Casts;

use App\Enums\Gender;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Custom cast supporting both canonical Gender enum values ('M'/'F') and SEVIMA/PDDikti codes ('L'/'P').
 *
 * @implements CastsAttributes<Gender|null, Gender|string|null>
 */
class GenderCast implements CastsAttributes
{
    /**
     * Cast the stored database value to a Gender enum instance.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Gender
    {
        return self::normalizeToEnum($value);
    }

    /**
     * Prepare the incoming value for storage in the database.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        $enum = self::normalizeToEnum($value);

        return $enum?->value;
    }

    /**
     * Normalize any Gender enum, 'M'/'F', or 'L'/'P' input into a canonical Gender enum.
     */
    public static function normalizeToEnum(mixed $value): ?Gender
    {
        if ($value instanceof Gender) {
            return $value;
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return match (strtoupper(trim($value))) {
            'M', 'L', 'LAKI-LAKI', 'MALE' => Gender::Male,
            'F', 'P', 'PEREMPUAN', 'FEMALE' => Gender::Female,
            default => null,
        };
    }
}
