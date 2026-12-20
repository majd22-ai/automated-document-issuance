<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final class ArabicNameNormalizer
{
    public const MAP = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي',
        'َ' => '', 'ً' => '', 'ُ' => '', 'ٌ' => '', 'ِ' => '', 'ٍ' => '', 'ّ' => '', 'ْ' => '', 'ـ' => '',
        'ٔ' => '', 'ٕ' => '',
    ];

    /** @var array<string, bool> */
    private static array $columnCache = [];

    public static function normalize(?string $name): string
    {
        return strtr(Str::squish((string) $name), self::MAP);
    }

    public static function hasNormalizedColumn(string $table): bool
    {
        $connection = DB::connection();
        $key = $connection->getName().':'.$connection->getDatabaseName().':'.$table;
        if (! array_key_exists($key, self::$columnCache)) {
            self::$columnCache[$key] = Schema::hasTable($table) && Schema::hasColumn($table, 'normalized_name');
        }

        return self::$columnCache[$key];
    }

    public static function resetCache(): void
    {
        self::$columnCache = [];
    }
}
