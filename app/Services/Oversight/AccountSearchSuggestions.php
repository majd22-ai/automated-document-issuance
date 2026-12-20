<?php

namespace App\Services\Oversight;

use App\Support\ArabicNameNormalizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AccountSearchSuggestions
{
    private const NAME_VARIANTS = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي',
        'َ' => '', 'ً' => '', 'ُ' => '', 'ٌ' => '', 'ِ' => '', 'ٍ' => '', 'ّ' => '', 'ْ' => '', 'ـ' => '',
        'ٔ' => '', 'ٕ' => '',
    ];

    /**
     * Apply normalized multi-word search filtering across the specified columns.
     *
     * @param  array<int, string>  $columns
     */
    public function applyFilter(Builder $query, ?string $rawSearch, array $columns): Builder
    {
        $search = Str::squish((string) $rawSearch);
        if ($search === '' || $columns === []) {
            return $query;
        }

        foreach (explode(' ', $search) as $word) {
            $literal = '%'.$this->escapeLike($word).'%';
            $normalized = strtr($word, self::NAME_VARIANTS);
            $normalizedLiteral = '%'.$this->escapeLike($normalized).'%';

            $query->where(function (Builder $group) use ($columns, $literal, $normalized, $normalizedLiteral) {
                foreach ($columns as $column) {
                    $group->orWhereRaw("{$column} LIKE ? ESCAPE '!'", [$literal]);
                    if ($column === 'name' && $normalized !== '') {
                        $this->whereNormalizedName($group, $normalizedLiteral);
                    }
                }
            });
        }

        return $query;
    }

    /**
     * Return up to 12 account suggestions matching the given search query across specified columns.
     *
     * @param  array<int, string>  $columns
     */
    public function forQuery(Builder $query, ?string $rawSearch, array $columns, callable $map): Collection
    {
        $search = Str::squish((string) $rawSearch);
        if ($search === '' || $columns === []) {
            return collect();
        }

        $this->applyFilter($query, $search, $columns);
        $prefix = $this->escapeLike($search).'%';

        return $query
            ->orderByRaw("CASE WHEN name LIKE ? ESCAPE '!' THEN 0 ELSE 1 END", [$prefix])
            ->orderBy('name')
            ->orderBy('id')
            ->limit(12)
            ->get()
            ->map($map)
            ->values();
    }

    private function whereNormalizedName(Builder $query, string $literal): void
    {
        $table = $query->getModel()->getTable();
        if (ArabicNameNormalizer::hasNormalizedColumn($table)) {
            $query->orWhere(function (Builder $sub) use ($table, $literal) {
                $sub->where(function (Builder $indexed) use ($table, $literal) {
                    $indexed->whereNotNull("{$table}.normalized_name")
                        ->whereRaw("{$table}.normalized_name LIKE ? ESCAPE '!'", [$literal]);
                })->orWhere(function (Builder $fallback) use ($table, $literal) {
                    $expression = "{$table}.name";
                    $bindings = [];
                    foreach (self::NAME_VARIANTS as $from => $to) {
                        $expression = "REPLACE({$expression}, ?, ?)";
                        $bindings[] = $from;
                        $bindings[] = $to;
                    }
                    $bindings[] = $literal;
                    $fallback->whereNull("{$table}.normalized_name")
                        ->whereRaw("{$expression} LIKE ? ESCAPE '!'", $bindings);
                });
            });

            return;
        }

        $expression = 'name';
        $bindings = [];
        foreach (self::NAME_VARIANTS as $from => $to) {
            $expression = "REPLACE({$expression}, ?, ?)";
            $bindings[] = $from;
            $bindings[] = $to;
        }
        $bindings[] = $literal;

        $query->orWhereRaw("{$expression} LIKE ? ESCAPE '!'", $bindings);
    }

    private function escapeLike(string $value): string
    {
        return strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']);
    }
}
