<?php

namespace App\Livewire;

use App\Livewire\Concerns\InteractsWithLibrary;
use App\Models\ExcludedTrack;
use App\Models\Favorite;
use App\Models\OfflineTrack;
use App\Models\Playlist;
use App\Models\UploadedTrack;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Title('Tu biblioteca')]
class Library extends Component
{
    use InteractsWithLibrary, WithFileUploads;

    /** Portadas que forman el mosaico de cada colección. */
    private const MOSAIC_COVERS = 4;

    public string $newPlaylist = '';

    public string $audioVideoUrl = '';

    public string $audioTitle = '';

    public string $audioArtist = '';

    /** @var TemporaryUploadedFile|null */
    public $audioUpload = null;

    #[On('library-changed')]
    #[On('offline-changed')]
    public function refreshLibrary(): void {}

    public function removeOfflineTrack(string $videoId): void
    {
        OfflineTrack::where('video_id', $videoId)->delete();

        $this->dispatch('offline-remove-blob', videoId: $videoId);
        $this->dispatch('toast', message: 'Canción quitada del almacenamiento sin internet');
    }

    public function createPlaylist(): void
    {
        $this->newPlaylist = trim($this->newPlaylist);

        $this->validate(
            ['newPlaylist' => ['required', 'string', 'max:60']],
            ['newPlaylist.required' => 'Ponle un nombre a la playlist.', 'newPlaylist.max' => 'Máximo 60 caracteres.'],
        );

        $playlist = Playlist::create(['name' => $this->newPlaylist]);

        $this->reset('newPlaylist');
        unset($this->playlists);

        $this->dispatch('library-changed');
        $this->dispatch('toast', message: "Playlist «{$playlist->name}» creada");
    }

    public function uploadAudio(): void
    {
        $validated = $this->validate([
            'audioVideoUrl' => ['required', 'string', 'max:255'],
            'audioTitle' => ['required', 'string', 'max:180'],
            'audioArtist' => ['nullable', 'string', 'max:180'],
            'audioUpload' => [
                'required',
                'file',
                'max:51200',
                'mimes:mp3,m4a,aac,wav,ogg,oga,opus,webm,flac',
                'extensions:mp3,m4a,aac,wav,ogg,oga,opus,webm,flac',
            ],
        ], [
            'audioVideoUrl.required' => 'Pega el enlace de la canción de YouTube que corresponde a esta ficha de Onda.',
            'audioTitle.required' => 'Escribe el nombre de la canción.',
            'audioUpload.required' => 'Selecciona un archivo de audio.',
            'audioUpload.max' => 'El archivo no puede superar 50 MB.',
            'audioUpload.mimes' => 'Usa un archivo MP3, M4A, AAC, WAV, OGG, OPUS, WebM o FLAC.',
            'audioUpload.extensions' => 'La extensión del archivo no coincide con un formato de audio permitido.',
        ]);

        $videoId = $this->extractVideoId($validated['audioVideoUrl']);

        if ($videoId === null) {
            $this->addError('audioVideoUrl', 'No reconozco esa URL. Pega una URL de YouTube con el video de 11 caracteres.');

            return;
        }

        $upload = $validated['audioUpload'];
        $path = $upload->store('user-audio/'.auth()->id(), 'local');

        if (! $path) {
            $this->addError('audioUpload', 'No se pudo guardar el archivo en el servidor.');

            return;
        }

        $existing = UploadedTrack::where('video_id', $videoId)->first();
        $oldPath = $existing?->file_path;

        UploadedTrack::updateOrCreate(
            ['video_id' => $videoId],
            [
                'title' => trim($validated['audioTitle']),
                'artist' => trim((string) ($validated['audioArtist'] ?? '')),
                'file_path' => $path,
                'mime_type' => (string) $upload->getMimeType(),
                'size_bytes' => (int) $upload->getSize(),
            ],
        );

        if ($oldPath && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }

        $this->reset('audioVideoUrl', 'audioTitle', 'audioArtist', 'audioUpload');
        $this->dispatch('toast', message: 'Archivo añadido. Descargar y Offline usarán tu audio en esta cuenta.');
    }

    public function removeUploadedAudio(int $trackId): void
    {
        $track = UploadedTrack::findOrFail($trackId);
        Storage::disk('local')->delete($track->file_path);
        $track->delete();

        $this->dispatch('toast', message: 'Archivo propio eliminado.');
    }

    private function extractVideoId(string $value): ?string
    {
        $value = trim($value);

        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $value)) {
            return $value;
        }

        $parts = parse_url($value);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = trim((string) ($parts['path'] ?? ''), '/');
        $allowedHosts = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtu.be', 'www.youtu.be'];

        if (! in_array($host, $allowedHosts, true)) {
            return null;
        }

        parse_str((string) ($parts['query'] ?? ''), $query);
        $id = $host === 'youtu.be' || $host === 'www.youtu.be'
            ? explode('/', $path)[0]
            : (string) ($query['v'] ?? (preg_match('~^(?:embed|shorts|live)/([A-Za-z0-9_-]{11})$~', $path, $match) ? $match[1] : ''));

        return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : null;
    }

    /**
     * Devuelve una canción excluida a las listas y búsquedas.
     */
    public function restoreTrack(string $videoId): void
    {
        ExcludedTrack::where('video_id', $videoId)->delete();
        unset($this->excludedIds);

        $this->dispatch('toast', message: 'Canción restaurada');
    }

    public function render(): View
    {
        return view('livewire.library', [
            'collections' => Playlist::query()
                ->withCount('tracks')
                ->with(['tracks' => fn ($tracks) => $tracks->limit(self::MOSAIC_COVERS)])
                ->latest('updated_at')
                ->latest('id')
                ->get(),
            'favoriteCovers' => Favorite::latest('id')->limit(self::MOSAIC_COVERS)->pluck('thumbnail_url')->all(),
            'offlineTracks' => OfflineTrack::latest('updated_at')->get(),
            'uploadedTracks' => UploadedTrack::latest('updated_at')->get(),
            'excluded' => ExcludedTrack::latest('id')->get(),
        ]);
    }
}
