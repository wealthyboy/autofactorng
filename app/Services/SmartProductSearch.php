<?php
namespace App\Services;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class SmartProductSearch
{
    public function tokens(string $text): array
    {
        return array_slice(preg_split('/[^a-z0-9]+/', strtolower(trim($text)), -1, PREG_SPLIT_NO_EMPTY), 0, 16);
    }

    public function vocabulary(): array
    {
        return Cache::remember('smart-product-search-vocabulary-v1', 900, function () {
            $words = [];
            $add = function ($text) use (&$words) {
                foreach ($this->tokens((string) $text) as $word) {
                    if (strlen($word) >= 3 && strlen($word) <= 32 && !preg_match('/\d/', $word)) $words[$word] = true;
                }
            };
            \Illuminate\Support\Facades\DB::table('categories')->select('id', 'name')->chunkById(500, function ($rows) use ($add) { foreach ($rows as $row) $add($row->name); });
            \Illuminate\Support\Facades\DB::table('products')->where('allow', true)->select('id', 'name')->chunkById(500, function ($rows) use ($add) { foreach ($rows as $row) $add($row->name); });
            return array_keys($words);
        });
    }

    public function alternatives(string $token, array $vocabulary): array
    {
        $synonyms = ['break' => ['brake'], 'headlight' => ['headlamp'], 'headlamp' => ['headlight']];
        $variants = [$token];
        foreach ($synonyms[$token] ?? [] as $word) $variants[] = $word;
        // Do not fuzzy-match short words, years, tyre sizes, SKUs or OEM numbers.
        if (strlen($token) < 4 || strlen($token) > 32 || preg_match('/\d/', $token)) return $variants;
        if (in_array($token, $vocabulary, true)) return $variants;
        $limit = strlen($token) >= 5 ? 2 : 1;
        $matches = [];
        foreach ($vocabulary as $word) {
            if ($word[0] !== $token[0] || abs(strlen($word) - strlen($token)) > $limit) continue;
            $distance = levenshtein($token, $word);
            if ($distance <= $limit) $matches[$word] = $distance;
        }
        asort($matches);
        return array_values(array_unique(array_merge($variants, array_slice(array_keys($matches), 0, 3))));
    }

    private function groups(string $text): array
    {
        $tokens = $this->tokens($text);
        if (!$tokens) return [];
        $vocabulary = $this->vocabulary();
        return array_map(function ($token) use ($vocabulary) { return $this->alternatives($token, $vocabulary); }, $tokens);
    }

    private function like(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    public function products(string $text): Builder
    {
        $groups = $this->groups($text);
        $query = Product::query()->where('allow', true);
        if (!$groups) return $query->whereRaw('1 = 0');
        $query->where(function ($match) use ($groups, $text) {
            // Exact part references remain valid even when punctuation differs.
            $compact = preg_replace('/[^a-z0-9]/', '', strtolower($text));
            if (preg_match('/\d/', $compact)) {
                $match->whereRaw("LOWER(REPLACE(REPLACE(REPLACE(sku, '-', ''), '/', ''), ' ', '')) = ?", [$compact]);
                if (preg_match('/^\d{3}[\/ -]?\d{2}[rR -]?\d{2}$/', trim($text))) {
                    $tyre = str_replace('r', '', $compact);
                    $match->orWhereRaw("REPLACE(LOWER(REPLACE(REPLACE(REPLACE(name, '-', ''), '/', ''), ' ', '')), 'r', '') LIKE ?", ['%'.$tyre.'%']);
                }
                $match->orWhere(function ($all) use ($groups) { $this->matchGroups($all, $groups, ['name', 'sku']); });
            } else {
                $this->matchGroups($match, $groups, ['name', 'sku']);
            }
        });
        return $query->orderByRaw('CASE WHEN LOWER(sku) = ? THEN 0 WHEN LOWER(name) = ? THEN 1 WHEN LOWER(name) LIKE ? THEN 2 ELSE 3 END', [strtolower(trim($text)), strtolower(trim($text)), '%'.$this->like(strtolower(trim($text))).'%']);
    }

    private function matchGroups(Builder $query, array $groups, array $columns): void
    {
        foreach ($groups as $variants) {
            $query->where(function ($part) use ($variants, $columns) {
                foreach ($variants as $variant) foreach ($columns as $column) $part->orWhere($column, 'like', '%'.$this->like($variant).'%');
            });
        }
    }

    public function categories(string $text)
    {
        $groups = $this->groups($text);
        $query = Category::query();
        if (!$groups) return $query->whereRaw('1 = 0')->get();
        $this->matchGroups($query, $groups, ['name']);
        return $query->orderBy('name')->limit(6)->get();
    }
}
