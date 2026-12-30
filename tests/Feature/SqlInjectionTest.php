<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Library;
use App\Livewire\ShowPlaylist;
use App\Models\Playlist;
use App\Models\UploadedTrack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Ataques de inyección SQL contra cada dato que escribe el usuario:
 * ninguno debe saltarse el inicio de sesión, ver datos ajenos ni alterar tablas.
 */
class SqlInjectionTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(["' OR '1'='1", 'cualquiera'])]
    #[TestWith(["ada@example.com' --", 'cualquiera'])]
    #[TestWith(['"\' OR 1=1 --"@example.com', 'cualquiera'])]
    #[TestWith(['ada@example.com', "' OR '1'='1' --"])]
    #[TestWith(['ada@example.com', "x' UNION SELECT password FROM users --"])]
    public function test_login_payloads_do_not_sign_in(string $email, string $password): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        Livewire::test(Login::class)
            ->set('email', $email)
            ->set('password', $password)
            ->call('login')
            ->assertHasErrors('email');

        $this->assertGuest();
    }

    public function test_email_lookup_treats_the_payload_as_text(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $this->assertFalse(User::emailIsTaken("x' OR '1'='1"));
        $this->assertFalse(User::emailIsTaken("ada@example.com' --"));
        $this->assertTrue(User::emailIsTaken('ada@example.com'));
    }

    public function test_registration_stores_payloads_as_plain_text(): void
    {
        $payload = "Robert'); DROP TABLE users; --";

        Livewire::test(Register::class)
            ->set('name', $payload)
            ->set('email', 'bobby@example.com')
            ->set('password', 'una-clave-larga')
            ->set('password_confirmation', 'una-clave-larga')
            ->call('register')
            ->assertHasNoErrors();

        $this->assertTrue(Schema::hasTable('users'));
        $this->assertSame($payload, User::sole()->name);
    }

    public function test_playlist_names_are_stored_as_plain_text(): void
    {
        $this->actingAs(User::factory()->create());
        $kept = Playlist::create(['name' => 'Para correr']);
        $create = "x'); DELETE FROM playlists; --";
        $rename = "y' WHERE 1=1; UPDATE playlists SET name='hackeada' --";

        Livewire::test(Library::class)->set('newPlaylist', $create)->call('createPlaylist')->assertHasNoErrors();
        $created = Playlist::where('name', $create)->sole();

        Livewire::test(ShowPlaylist::class, ['playlist' => $created])->set('name', $rename)->call('rename')->assertHasNoErrors();

        $this->assertSame($rename, $created->refresh()->name);
        $this->assertSame('Para correr', $kept->refresh()->name);
        $this->assertDatabaseCount('playlists', 2);
    }

    #[TestWith(['%s OR 1=1'])]
    #[TestWith(["%s' OR '1'='1"])]
    #[TestWith(['0 UNION SELECT * FROM playlists'])]
    public function test_playlist_url_cannot_reach_another_account(string $pattern): void
    {
        $this->actingAs(User::factory()->create());
        $foreign = Playlist::create(['name' => 'Privada']);

        $this->actingAs(User::factory()->create());

        $this->get('/playlists/'.rawurlencode(sprintf($pattern, $foreign->id)))
            ->assertNotFound()
            ->assertDontSee('Privada');
    }

    #[TestWith(["' OR '1'='1"])]
    #[TestWith(["x' UNION SELECT 1,2,3,4,5,6,7,8,9,10 --"])]
    public function test_download_lookup_treats_the_payload_as_text(string $payload): void
    {
        $this->actingAs(User::factory()->create());
        UploadedTrack::create(['video_id' => 'abcdefghijk', 'title' => 'Propia', 'artist' => '', 'file_path' => 'own.mp3', 'mime_type' => 'audio/mpeg', 'size_bytes' => 10]);

        $this->getJson('/download/'.rawurlencode($payload).'?check=1')
            ->assertOk()
            ->assertJsonPath('ok', false);
    }
}
