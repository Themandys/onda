<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    public function test_an_uploaded_profile_photo_is_served_by_the_app(): void
    {
        Storage::fake('public');
        Storage::disk('public')->putFileAs('avatars', UploadedFile::fake()->image('a.jpg'), '7-abcDEF123.jpg');

        $this->get('/storage/avatars/7-abcDEF123.jpg')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_a_missing_or_unsafe_photo_path_is_not_found(): void
    {
        Storage::fake('public');

        $this->get('/storage/avatars/nada.jpg')->assertNotFound();
        $this->assertContains($this->get('/storage/avatars/..%2F.env')->status(), [403, 404]);
    }
}
