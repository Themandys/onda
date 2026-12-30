<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DownloadDownerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_a_youtube_song_points_to_the_downloader(): void
    {
        $this->getJson('/download/NMIKHIqtuO0?check=1')
            ->assertOk()
            ->assertExactJson(['ok' => false, 'downloader_url' => 'https://downer.quionda.xyz/']);
    }

    public function test_opening_a_youtube_download_link_redirects_to_the_downloader(): void
    {
        $this->get('/download/NMIKHIqtuO0')->assertRedirect('https://downer.quionda.xyz/');
    }
}
