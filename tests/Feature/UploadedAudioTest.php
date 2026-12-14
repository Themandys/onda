<?php

namespace Tests\Feature;

use App\Livewire\Library;
use App\Livewire\Player;
use App\Models\UploadedTrack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class UploadedAudioTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_can_be_downloaded_and_removed_by_its_owner(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        Livewire::test(Library::class)
            ->set('audioVideoUrl', 'https://youtu.be/abcdefghijk')
            ->set('audioTitle', 'Mi audio')
            ->set('audioUpload', UploadedFile::fake()->create('audio.mp3', 20, 'audio/mpeg'))
            ->call('uploadAudio')->assertHasNoErrors();
        $track = UploadedTrack::sole();
        Storage::disk('local')->assertExists($track->file_path);
        $this->get('/download/abcdefghijk')->assertOk()->assertDownload('Mi audio.mp3');
        Livewire::test(Library::class)->call('removeUploadedAudio', $track->id)->assertHasNoErrors();
        Storage::disk('local')->assertMissing($track->file_path);
        $this->assertDatabaseCount('uploaded_tracks', 0);
    }

    public function test_another_account_cannot_remove_or_list_the_file(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $track = UploadedTrack::create(['video_id' => 'abcdefghijk', 'title' => 'Privado', 'artist' => '', 'file_path' => 'private.mp3', 'mime_type' => 'audio/mpeg', 'size_bytes' => 10]);
        Storage::disk('local')->put('private.mp3', 'audio');
        $this->actingAs(User::factory()->create());
        Livewire::test(Library::class)->assertDontSee('Privado')->call('removeUploadedAudio', $track->id)->assertNotFound();
        Storage::disk('local')->assertExists('private.mp3');
    }

    public function test_offline_source_supports_byte_ranges_without_contacting_youtube(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        Storage::disk('local')->put('sample.mp3', '0123456789');
        UploadedTrack::create(['video_id' => 'abcdefghijk', 'title' => 'Sample', 'artist' => '', 'file_path' => 'sample.mp3', 'mime_type' => 'audio/mpeg', 'size_bytes' => 10]);
        $result = app(Player::class)->resolveStream('abcdefghijk');
        $this->assertTrue($result['ok']);
        $this->assertSame('/download/abcdefghijk', $result['stream']['sources'][0]['url']);
        $this->withHeader('Range', 'bytes=2-5')->get('/download/abcdefghijk')
            ->assertStatus(206)->assertHeader('Content-Range', 'bytes 2-5/10')->assertHeader('Content-Length', '4');
    }

    public function test_non_audio_upload_is_rejected(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        Livewire::test(Library::class)->set('audioVideoUrl', 'abcdefghijk')->set('audioTitle', 'Invalid')
            ->set('audioUpload', UploadedFile::fake()->create('payload.php', 1, 'text/plain'))
            ->call('uploadAudio')->assertHasErrors('audioUpload');
        $this->assertDatabaseCount('uploaded_tracks', 0);
    }
}
