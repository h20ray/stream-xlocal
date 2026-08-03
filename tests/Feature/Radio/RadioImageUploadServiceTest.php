<?php

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Services\Image\RadioImageUploadService;
use Tests\TestCase;

class RadioImageUploadServiceTest extends TestCase
{
    use RefreshDatabase;

    protected RadioImageUploadService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->service = new RadioImageUploadService;
    }

    public function test_uploads_and_stores_image_as_webp(): void
    {
        $file = UploadedFile::fake()->image('logo.png', 400, 400);

        $url = $this->service->uploadStationImage($file, 'logo');

        $this->assertStringEndsWith('.webp', $url);

        $relativePath = str_replace('/storage/', '', $url);
        Storage::disk('public')->assertExists($relativePath);
    }

    public function test_deletes_old_image_when_updating(): void
    {
        $oldFile = UploadedFile::fake()->image('old_logo.png', 200, 200);
        $oldUrl = $this->service->uploadStationImage($oldFile, 'logo');

        $oldPath = str_replace('/storage/', '', $oldUrl);
        Storage::disk('public')->assertExists($oldPath);

        $newFile = UploadedFile::fake()->image('new_logo.png', 300, 300);
        $newUrl = $this->service->uploadStationImage($newFile, 'logo', $oldUrl);

        $newPath = str_replace('/storage/', '', $newUrl);
        Storage::disk('public')->assertExists($newPath);
        Storage::disk('public')->assertMissing($oldPath);
    }
}
