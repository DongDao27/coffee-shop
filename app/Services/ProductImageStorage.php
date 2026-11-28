<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProductImageStorage
{
    private const BLOB_PREFIX = 'vercel:';

    private const DIRECTORY = 'products';

    public function store(UploadedFile $image): array
    {
        if (config('filesystems.product_image_disk') === 'vercel') {
            $pathname = self::DIRECTORY.'/'.$image->hashName();
            $url = $this->blobRequest()
                ->withHeaders([
                    'x-vercel-blob-access' => 'public',
                    'x-content-type' => $image->getMimeType(),
                ])
                ->withBody($image->get(), $image->getMimeType())
                ->put('/?'.http_build_query(['pathname' => $pathname]))
                ->throw()->json('url');

            if (! is_string($url) || parse_url($url, PHP_URL_SCHEME) !== 'https'
                || ! str_ends_with((string) parse_url($url, PHP_URL_HOST), '.public.blob.vercel-storage.com')) {
                throw new RuntimeException('Vercel Blob returned an invalid product image URL.');
            }

            return [self::BLOB_PREFIX.$pathname, $url];
        }

        $path = $image->store(self::DIRECTORY, 'public');
        if ($path === false) {
            throw new RuntimeException('Unable to store product image.');
        }

        return [$path, url(Storage::disk('public')->url($path))];
    }

    public function deleteIfUnused(?string $path): void
    {
        if (! $path || Product::query()->where('image_path', $path)->exists()) {
            return;
        }

        if (str_starts_with($path, self::BLOB_PREFIX.self::DIRECTORY.'/')) {
            $pathname = substr($path, strlen(self::BLOB_PREFIX));
            $this->blobRequest()->post('/delete', ['urls' => [$pathname]])->throw();
        } elseif (str_starts_with($path, self::DIRECTORY.'/')) {
            Storage::disk('public')->delete($path);
        }
    }

    private function blobRequest(): PendingRequest
    {
        $token = config('filesystems.vercel_blob_token');
        if (! $token) {
            throw new RuntimeException('Vercel Blob credentials are missing.');
        }

        return Http::baseUrl('https://vercel.com/api/blob')
            ->withToken($token)
            ->withHeaders(['x-api-version' => '13'])
            ->withoutRedirecting()
            ->connectTimeout(5)
            ->timeout(10);
    }
}
