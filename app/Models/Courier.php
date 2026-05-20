<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Courier extends Model
{
    /** @use HasFactory<\Database\Factories\CourierFactory> */
    use HasFactory;

    public const MIN_LEVEL = 1;
    public const MAX_LEVEL = 5;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'nik',
        'level',
        'vehicle_type',
        'vehicle_plate',
        'address',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $tokens = preg_split('/\s+/', $term, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return $query->where(function (Builder $query) use ($tokens) {
            foreach ($tokens as $token) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%'.strtolower($token).'%']);
            }
        });
    }

    public function scopeLevels(Builder $query, array $levels): Builder
    {
        $levels = array_values(array_filter(
            array_map('intval', $levels),
            fn (int $level) => $level >= self::MIN_LEVEL && $level <= self::MAX_LEVEL,
        ));

        if ($levels === []) {
            return $query;
        }

        return $query->whereIn('level', $levels);
    }
}
