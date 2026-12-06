<?php
namespace App\Services;

use App\Models\Product;
use App\Models\Image;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductImageLayout
{
    public function save(Product $product, Request $request): void
    {
        $request->validate([
            'images' => ['nullable', 'array'], 'images.*' => ['required', 'string'],
            'image_layout' => ['nullable', 'array'], 'image_layout.*' => ['required', 'string', 'distinct'],
            'default_image' => ['nullable', 'string'],
        ]);
        DB::transaction(function () use ($product, $request) {
            Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $images = $product->images()->lockForUpdate()->get();
            $keys = $images->mapWithKeys(function ($image) { return ['id:'.$image->id => $image]; });
            $uploads = array_values(array_unique($request->input('images') ?? []));
            $allowed = array_merge($keys->keys()->all(), array_map(function ($path) { return 'upload:'.$path; }, $uploads));
            $layout = $request->input('image_layout') ?? $allowed;
            $default = $request->input('default_image');
            if (array_diff($layout, $allowed) || array_diff($allowed, $layout) || ($default && !in_array($default, $layout, true))) {
                throw ValidationException::withMessages(['image_layout' => 'The product images changed. Refresh the page and try again.']);
            }
            foreach ($uploads as $path) {
                $image = new Image(['image' => $path]);
                $product->images()->save($image);
                $keys->put('upload:'.$path, $image);
            }
            if (!$default) {
                $current = $keys->first(function ($image) { return (bool) $image->is_default; });
                $default = $current ? $keys->search(function ($image) use ($current) { return $image->id === $current->id; }) : ($layout[0] ?? null);
            }
            foreach ($layout as $position => $key) {
                $image = $keys->get($key);
                $image->sort_order = $position;
                $image->is_default = $key === $default;
                $image->save();
            }
            $product->unsetRelation('images');
        });
    }
}
