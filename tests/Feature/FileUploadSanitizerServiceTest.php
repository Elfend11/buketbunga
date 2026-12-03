<?php

namespace Tests\Feature;

use App\Services\FileUploadSanitizerService;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class FileUploadSanitizerServiceTest extends TestCase
{
    public function test_it_uses_the_verified_mime_type_for_the_stored_extension(): void
    {
        Storage::fake('public');

        $temporaryPath = tempnam(sys_get_temp_dir(), 'bloom-upload-');
        $this->assertNotFalse($temporaryPath);
        file_put_contents(
            $temporaryPath,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAAAAAA6fptVAAAACklEQVR4nGNgAAAAAgABSK+kcQAAAABJRU5ErkJggg==')
        );
        $upload = new UploadedFile($temporaryPath, 'payload.php', null, UPLOAD_ERR_OK, true);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        try {
            $mime = $upload->getMimeType();
            $this->assertArrayHasKey($mime, $extensions);

            $path = app(FileUploadSanitizerService::class)->storeImage($upload, 'products');

            $this->assertSame($extensions[$mime], pathinfo($path, PATHINFO_EXTENSION));
            $this->assertStringStartsWith('products/', $path);
            Storage::disk('public')->assertExists($path);
        } finally {
            $this->removeTemporaryUpload($temporaryPath);
        }
    }

    public function test_it_rejects_non_image_content_without_storing_a_file(): void
    {
        Storage::fake('public');

        $temporaryPath = tempnam(sys_get_temp_dir(), 'bloom-upload-');
        $this->assertNotFalse($temporaryPath);
        file_put_contents($temporaryPath, 'not an image');
        $upload = new UploadedFile($temporaryPath, 'image.jpg', null, UPLOAD_ERR_OK, true);

        try {
            app(FileUploadSanitizerService::class)->storeImage($upload, 'products');
            $this->fail('Non-image content should be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertSame([], Storage::disk('public')->allFiles());
        } finally {
            $this->removeTemporaryUpload($temporaryPath);
        }
    }

    public function test_rejected_format_message_lists_webp_as_supported(): void
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'bloom-upload-');
        $this->assertNotFalse($temporaryPath);
        file_put_contents($temporaryPath, 'not an image');
        $upload = new UploadedFile($temporaryPath, 'image.gif', null, UPLOAD_ERR_OK, true);

        try {
            $exception = null;
            try {
                app(FileUploadSanitizerService::class)->storeImage($upload, 'products');
            } catch (InvalidArgumentException $caught) {
                $exception = $caught;
            }

            $this->assertInstanceOf(InvalidArgumentException::class, $exception);
            $this->assertStringContainsString('JPG, PNG, dan WebP', $exception->getMessage());
        } finally {
            $this->removeTemporaryUpload($temporaryPath);
        }
    }

    public function test_storage_failure_is_reported_instead_of_returning_a_false_path(): void
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'bloom-upload-');
        $this->assertNotFalse($temporaryPath);
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAAAAAA6fptVAAAACklEQVR4nGNgAAAAAgABSK+kcQAAAABJRU5ErkJggg==',
            true
        );
        $this->assertNotFalse($png);
        file_put_contents($temporaryPath, $png);
        $upload = new UploadedFile($temporaryPath, 'image.png', null, UPLOAD_ERR_OK, true);
        $filesystem = \Mockery::mock(FilesystemAdapter::class);
        $filesystem->shouldReceive('putFileAs')->once()->andReturn(false);
        $filesystemFactory = \Mockery::mock(FilesystemFactory::class);
        $filesystemFactory->shouldReceive('disk')->once()->with('public')->andReturn($filesystem);
        $this->app->instance(FilesystemFactory::class, $filesystemFactory);

        try {
            $exception = null;
            try {
                app(FileUploadSanitizerService::class)->storeImage($upload, 'products');
            } catch (RuntimeException $caught) {
                $exception = $caught;
            }

            $this->assertInstanceOf(RuntimeException::class, $exception);
            $this->assertSame('Gagal menyimpan gambar ke penyimpanan.', $exception->getMessage());
        } finally {
            $this->removeTemporaryUpload($temporaryPath);
        }
    }

    private function removeTemporaryUpload(string $path): void
    {
        if (file_exists($path)) {
            unlink($path);
        }
    }
}
