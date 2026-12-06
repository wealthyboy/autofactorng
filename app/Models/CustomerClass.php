<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class CustomerClass extends Model
{
    protected $fillable = ['name', 'slug', 'minimum_orders'];
    protected $casts = ['minimum_orders' => 'integer'];
    public const DEFAULTS = [
        ['slug' => 'silver', 'name' => 'Silver Customer', 'minimum_orders' => 0],
        ['slug' => 'gold', 'name' => 'Gold Customer', 'minimum_orders' => 31],
        ['slug' => 'black', 'name' => 'Black Customer', 'minimum_orders' => 51],
        ['slug' => 'platinum', 'name' => 'Platinum Customer', 'minimum_orders' => 81],
    ];

    protected static function booted()
    {
        static::saved(function () { Cache::forget('customer-class-rules'); });
        static::deleted(function () { Cache::forget('customer-class-rules'); });
    }

    public static function rules()
    {
        // Preserve existing behaviour until the module migration has run.
        if (!\Illuminate\Container\Container::getInstance()->bound('db') || !Schema::hasTable('customer_classes')) {
            return collect(self::DEFAULTS)->map(function ($row) { return (object) $row; });
        }
        return Cache::rememberForever('customer-class-rules', function () { return static::orderBy('minimum_orders')->get(); });
    }

    public static function options(): array
    {
        return static::rules()->sortByDesc('minimum_orders')->pluck('name', 'slug')->all();
    }

    public static function forCount(int $count): string
    {
        $rule = static::rules()->sortByDesc('minimum_orders')->first(function ($rule) use ($count) { return $rule->minimum_orders <= max(0, $count); });
        return $rule ? $rule->name : 'Unclassified';
    }
}
