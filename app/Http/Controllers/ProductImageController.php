<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ProductImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductImageController extends Controller
{
    public function index()
    {
        return view('products.images', ['products' => Product::query()->orderBy('id')->paginate(10)]);
    }

    public function update(Request $request, Product $product, ProductImageStorage $images)
    {
        $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
        [$path, $url] = $images->store($request->file('image'));

        try {
            $previous = DB::transaction(function () use ($product, $path, $url) {
                $current = Product::query()->lockForUpdate()->findOrFail($product->id);
                $previous = $current->image_path;
                $current->forceFill(['image_path' => $path, 'display_image_url' => $url])->save();

                return $previous;
            });
        } catch (\Throwable $exception) {
            rescue(fn () => $images->deleteIfUnused($path));

            throw $exception;
        }

        rescue(fn () => $images->deleteIfUnused($previous));

        return back()->with('status', __('Image updated.'));
    }
}
