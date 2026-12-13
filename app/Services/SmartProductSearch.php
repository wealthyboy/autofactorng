<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SmartProductSearch
{
    private const VOCABULARY_CACHE = 'smart-product-search-vocabulary-v2';

    public static function forgetVocabulary(): void
    {
        Cache::forget(self::VOCABULARY_CACHE);
    }

    public function tokens(string $text): array
    {
        return array_slice(preg_split('/[^a-z0-9]+/', strtolower(trim($text)), -1, PREG_SPLIT_NO_EMPTY), 0, 16);
    }

    public function vocabulary(): array
    {
        return Cache::remember(self::VOCABULARY_CACHE, 900, function () {
            $words = [];
            $add = function ($text) use (&$words) {
                foreach ($this->tokens((string) $text) as $word) {
                    if (strlen($word) >= 3 && strlen($word) <= 32 && !preg_match('/\d/', $word)) {
                        $words[$word] = true;
                    }
                }
            };
            $collectWords = static function (string $field) use ($add) {
                return static function ($rows) use ($field, $add) {
                    foreach ($rows as $row) {
                        $add($row->{$field});
                    }
                };
            };
            DB::table('categories')->select('id', 'name')->chunkById(500, $collectWords('name'));
            DB::table('products')->where('allow', true)->select('id', 'name')->chunkById(500, $collectWords('name'));
            DB::table('product_search_aliases as aliases')
                ->join('products', 'products.id', '=', 'aliases.product_id')
                ->where('products.allow', true)
                ->select(['aliases.id', 'aliases.phrase'])
                ->chunkById(500, $collectWords('phrase'), 'aliases.id', 'id');

            return array_keys($words);
        });
    }

    public function alternatives(string $token, array $vocabulary): array
    {
        $synonyms = ['break' => ['brake'], 'headlight' => ['headlamp'], 'headlamp' => ['headlight']];
        $variants = array_merge([$token], $synonyms[$token] ?? []);
        // Keep references such as years, tyre sizes and part numbers literal.
        if (strlen($token) < 4 || strlen($token) > 32 || preg_match('/\d/', $token)) {
            return $variants;
        }
        if (in_array($token, $vocabulary, true)) {
            return $variants;
        }

        $limit = strlen($token) >= 5 ? 2 : 1;
        $matches = [];
        foreach ($vocabulary as $word) {
            if ($word[0] !== $token[0] || abs(strlen($word) - strlen($token)) > $limit) {
                continue;
            }
            $distance = levenshtein($token, $word);
            if ($distance <= $limit) {
                $matches[$word] = $distance;
            }
        }
        asort($matches);

        return array_values(array_unique(array_merge($variants, array_slice(array_keys($matches), 0, 3))));
    }

    private function groups(array $tokens): array
    {
        $vocabulary = $this->vocabulary();

        return array_map(function ($token) use ($vocabulary) {
            return $this->alternatives($token, $vocabulary);
        }, $tokens);
    }

    private function like(string $value): string
    {
        return '%'.strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }

    public function products(string $text): Builder
    {
        $text = trim($text);
        $tokens = $this->tokens($text);
        $query = Product::query()->where('allow', true);
        if (!$tokens) {
            return $query->whereRaw('1 = 0');
        }

        $compact = preg_replace('/[\s\-\/._]+/', '', strtolower($text));
        if (preg_match('/\d/', $compact) && preg_match('/^[a-z0-9]+$/D', $compact)) {
            $sku = $this->compactColumn('sku');
            $barcode = $this->compactColumn('barcode');
            $exact = (clone $query)->where(function (Builder $match) use ($sku, $barcode, $compact) {
                $match->whereRaw("$sku = ?", [$compact])->orWhereRaw("$barcode = ?", [$compact]);
            });
            if ($exact->exists()) {
                return $exact;
            }
        }

        if (ctype_digit($text)) {
            return $query->where(function (Builder $match) use ($text) {
                foreach (['sku', 'barcode', 'name'] as $column) {
                    $this->orWhereNumber($match, $column, $text, true);
                }
            });
        }

        $groups = $this->groups($tokens);
        $query->where(function (Builder $match) use ($groups, $text, $compact) {
            $match->where(function (Builder $title) use ($groups) {
                $this->matchGroups($title, $groups, ['name', 'sku'], true);
            })->orWhereHas('searchAliases', function (Builder $aliases) use ($groups) {
                $this->matchGroups($aliases, $groups, ['phrase']);
            });
            if (preg_match('/^\d{3}[\/ -]?\d{2}[rR -]?\d{2}$/D', $text)) {
                $tyre = str_replace('r', '', $compact);
                $name = $this->compactColumn('name');
                $match->orWhereRaw("REPLACE($name, 'r', '') LIKE ?", ['%'.$tyre.'%']);
            }
        });

        $phrase = mb_strtolower(preg_replace('/\s+/u', ' ', $text));
        return $query->orderByRaw(
            "CASE WHEN LOWER(name) = ? THEN 0
                WHEN EXISTS (SELECT 1 FROM product_search_aliases WHERE product_id = products.id AND LOWER(phrase) = ?) THEN 1
                WHEN LOWER(name) LIKE ? ESCAPE '!' THEN 2 ELSE 3 END",
            [$phrase, $phrase, $this->like($phrase)]
        );
    }

    private function compactColumn(string $column): string
    {
        return "LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE($column, '-', ''), '/', ''), ' ', ''), '.', ''), '_', ''))";
    }

    private function orWhereNumber(Builder $query, string $column, string $number, bool $allowReferenceSuffix): void
    {
        // Match a complete digit run, such as 7199 in ABC-7199.
        $pattern = '(^|[^0-9])'.$number.'([^0-9]|$)';
        if ($allowReferenceSuffix && strlen($number) >= 4) {
            // Also match the end of a longer letter-and-number reference, such as F026407199.
            $pattern .= '|(^|[^A-Za-z0-9])[A-Za-z0-9]*[A-Za-z][A-Za-z0-9]*[0-9]'
                .$number.'([^A-Za-z0-9]|$)';
        }

        $connection = $query->getModel()->getConnection();
        if ($connection->getDriverName() === 'sqlite') {
            $connection->getReadPdo()->sqliteCreateFunction('matches_part_number', static function ($value, $regex): int {
                return $value !== null && preg_match('~'.$regex.'~', (string) $value) === 1 ? 1 : 0;
            }, 2);
            $query->orWhereRaw("matches_part_number($column, ?) = 1", [$pattern]);
            return;
        }

        $query->orWhereRaw("$column REGEXP ?", [$pattern]);
    }

    private function matchGroups(Builder $query, array $groups, array $columns, bool $allowReferenceSuffix = false): void
    {
        foreach ($groups as $variants) {
            $query->where(function (Builder $part) use ($variants, $columns, $allowReferenceSuffix) {
                foreach ($variants as $variant) {
                    foreach ($columns as $column) {
                        if (ctype_digit($variant)) {
                            $this->orWhereNumber($part, $column, $variant, $allowReferenceSuffix);
                        } else {
                            $part->orWhereRaw("$column LIKE ? ESCAPE '!'", [$this->like($variant)]);
                        }
                    }
                }
            });
        }
    }

    public function categories(string $text)
    {
        $tokens = $this->tokens($text);
        if (!$tokens || ctype_digit(trim($text))) {
            return collect();
        }

        $query = Category::query();
        $this->matchGroups($query, $this->groups($tokens), ['name']);

        return $query->orderBy('name')->limit(6)->get();
    }
}
