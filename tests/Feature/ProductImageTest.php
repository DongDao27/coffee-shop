<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_replacement_and_validation(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZ1cAAAAASUVORK5CYII=');
        $this->get('/product-images')->assertOk();
        $this->put('/product-images/'.$product->id, ['image' => UploadedFile::fake()->createWithContent('coffee.png', $png)])->assertSessionHasNoErrors();
        $oldPath = $product->fresh()->image_path;
        Storage::disk('public')->assertExists($oldPath);
        $this->put('/product-images/'.$product->id, ['image' => UploadedFile::fake()->createWithContent('coffee.png', $png)])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($oldPath);
        $currentPath = $product->fresh()->image_path;
        Storage::disk('public')->assertExists($currentPath);
        $this->put('/product-images/'.$product->id, ['image' => UploadedFile::fake()->create('malware.txt', 1)])->assertSessionHasErrors('image');
        $this->put('/product-images/'.$product->id, ['image' => UploadedFile::fake()->createWithContent('large.png', $png.str_repeat('x', 2100000))])->assertSessionHasErrors('image');
        $this->assertSame($currentPath, $product->fresh()->image_path);
    }

    public function test_guests_cannot_upload(): void
    {
        $product = Product::factory()->create();
        $this->put('/product-images/'.$product->id)->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->put('/product-images/'.$product->id)->assertForbidden();
    }

    public function test_vercel_storage_keeps_a_public_url_and_removes_the_previous_blob(): void
    {
        config(['filesystems.product_image_disk' => 'vercel', 'filesystems.vercel_blob_token' => 'test-token']);
        Http::preventStrayRequests();
        $oldPath = 'products/old.png';
        $url = 'https://test.public.blob.vercel-storage.com/products/new.png';
        Http::fake([
            'https://vercel.com/api/blob/?*' => Http::response(['url' => $url]),
            'https://vercel.com/api/blob/delete' => Http::response([], 200),
        ]);

        $product = Product::factory()->create(['image_path' => 'vercel:'.$oldPath]);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZ1cAAAAASUVORK5CYII=');
        $this->actingAs(User::factory()->admin()->create())
            ->put('/product-images/'.$product->id, ['image' => UploadedFile::fake()->createWithContent('coffee.png', $png)])
            ->assertSessionHasNoErrors();

        $this->assertSame($url, $product->fresh()->display_image_url);
        $this->assertStringStartsWith('vercel:products/', $product->fresh()->image_path);
        Http::assertSent(fn (Request $request) => $request->method() === 'PUT'
            && $request->hasHeader('x-vercel-blob-access', 'public'));
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/delete') && $request['urls'] === [$oldPath]);
    }
}
