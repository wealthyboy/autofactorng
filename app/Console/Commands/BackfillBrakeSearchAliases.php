<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\SmartProductSearch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BackfillBrakeSearchAliases extends Command
{
    protected $signature = 'products:backfill-brake-aliases {--apply : Save the proposed aliases}';

    protected $description = 'Add search aliases to published brake products. Preview by default.';

    private const BRAKE_ALIASES = [
        'brake (?:disc |disk )?pads?' => ['brake pads', 'brake pad set'],
        'brake (?:rotors?|discs?|disks?)(?! pads?\b)' => ['brake rotor', 'brake disc', 'disc rotor', 'brake disk'],
        'brake drums?' => ['brake drum', 'brake drum assembly'],
        'brake (?:shoes?|linings?)' => ['brake shoes', 'brake shoe set', 'brake lining'],
        'brake call?ipers?' => ['brake caliper assembly', 'brake calliper'],
        'brake (?:boosters?|servos?)' => ['brake booster', 'brake servo'],
        '(?:brake master|master brake) cylinders?' => ['brake master cylinder', 'master brake cylinder'],
        'brake (?:and clutch )?fluid' => ['brake fluid', 'hydraulic brake fluid', 'brake oil'],
    ];

    public function handle(): int
    {
        if (!Schema::hasTable('product_search_aliases')) {
            $this->error('The product search aliases migration must be installed first.');

            return 1;
        }

        $apply = (bool) $this->option('apply');
        $products = $aliases = 0;
        $this->info($apply ? 'Adding brake product aliases.' : 'Previewing brake product aliases.');

        try {
            Product::query()->where('allow', true)->whereNull('deleted_at')
                ->where(function ($query) {
                    $query->whereRaw("LOWER(name) LIKE '%brake%'")
                        ->orWhereRaw("LOWER(product_name) LIKE '%brake%'");
                })
                ->with('searchAliases')->chunkById(200, function ($batch) use ($apply, &$products, &$aliases) {
                    foreach ($batch as $product) {
                        $additions = $this->missingAliases($product);
                        if (!$additions) {
                            continue;
                        }
                        if ($apply) {
                            $additions = $this->applyAliases($product->getKey());
                        }
                        if ($additions) {
                            ++$products;
                            $aliases += count($additions);
                            $this->line(sprintf('#%d %s | %s', $product->getKey(), $product->name ?: $product->product_name, implode(', ', $additions)));
                        }
                    }
                });
        } finally {
            if ($apply && $aliases > 0) {
                SmartProductSearch::forgetVocabulary();
            }
        }

        $message = $apply ? 'Added %d aliases across %d products.' : 'Would add %d aliases across %d products. Use --apply to save.';
        $this->info(sprintf($message, $aliases, $products));

        return 0;
    }

    private function applyAliases(int $id): array
    {
        return DB::transaction(function () use ($id) {
            $product = Product::query()->where('allow', true)->whereNull('deleted_at')->lockForUpdate()->find($id);
            if (!$product) {
                return [];
            }
            $additions = $this->missingAliases($product);
            foreach ($additions as $alias) {
                $product->searchAliases()->create(['phrase' => $alias]);
            }

            return $additions;
        });
    }

    private function missingAliases(Product $product): array
    {
        $name = strtolower(preg_replace('/[^a-zA-Z0-9]+/', ' ', ($product->name ?? '').' '.($product->product_name ?? '')));
        if (preg_match('/\b(?:wear sensors?|wear indicators?|hardware kits?|rebuild kits?|repair kits?|seal kits?|dust shields?|brackets?|guide pins?|slide pins?|retaining screws?|cleaners?|brake lights?|accessories)\b/', $name)) {
            return [];
        }

        $matchingTypes = array_filter(array_keys(self::BRAKE_ALIASES), static function (string $pattern) use ($name) {
            return preg_match('/\b(?:'.$pattern.')\b/', $name) === 1;
        });
        if (count($matchingTypes) !== 1) {
            return [];
        }
        $suggestions = self::BRAKE_ALIASES[reset($matchingTypes)];
        if (preg_match('/\bparking brake (?:shoes?|linings?)\b/', $name)) {
            $suggestions = array_merge($suggestions, ['parking brake shoes', 'handbrake shoes', 'emergency brake shoes']);
        }

        preg_match_all('/\b(?:front|rear)\b/', $name, $positions);
        $positions = array_unique($positions[0]);
        if (count($positions) === 1) {
            $position = reset($positions);
            foreach ($suggestions as $alias) {
                $suggestions[] = $position.' '.$alias;
            }
        }

        $existing = $product->searchAliases->pluck('phrase')->all();
        $known = array_map('mb_strtolower', $existing);
        $additions = [];
        $length = mb_strlen(implode(', ', $existing));
        // Keep the completed list within the limits of the admin tags editor.
        foreach ($suggestions as $alias) {
            if (in_array($alias, $known, true)) {
                continue;
            }
            $length += ($length ? 2 : 0) + strlen($alias);
            if (count($existing) + count($additions) >= 30 || $length > 2000) {
                break;
            }
            $additions[] = $alias;
        }

        return $additions;
    }
}
