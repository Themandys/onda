<?php

namespace App\Http\Controllers;

use App\Models\UploadedTrack;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Descarga directa de una canción al dispositivo del usuario.
 *
 * Los archivos que subiste se entregan con `Content-Disposition: attachment`.
 * Las canciones de YouTube no se bajan desde aquí: se abre Downer, el descargador.
 */
class DownloadController extends Controller
{
    public function __invoke(Request $request, string $videoId): BinaryFileResponse|JsonResponse|RedirectResponse
    {
        $uploaded = UploadedTrack::where('video_id', $videoId)->first();

        if ($request->boolean('check')) {
            return response()->json($uploaded
                ? ['ok' => true]
                : ['ok' => false, 'downloader_url' => self::downloaderUrl()]);
        }

        if ($uploaded) {
            $name = $uploaded->artist !== '' ? $uploaded->artist.' - '.$uploaded->title : $uploaded->title;
            $name = str_replace(['/', chr(92), ':', '*', '?', chr(34), '<', '>', '|'], ' ', $name);
            $extension = match (true) {
                str_contains($uploaded->mime_type, 'mpeg') => 'mp3',
                str_contains($uploaded->mime_type, 'mp4') => 'm4a',
                str_contains($uploaded->mime_type, 'wav') => 'wav',
                str_contains($uploaded->mime_type, 'ogg') => 'ogg',
                str_contains($uploaded->mime_type, 'opus') => 'opus',
                str_contains($uploaded->mime_type, 'flac') => 'flac',
                str_contains($uploaded->mime_type, 'aac') => 'aac',
                default => 'webm',
            };

            return response()->download(
                Storage::disk('local')->path($uploaded->file_path),
                Str::limit($name !== '' ? $name : $videoId, 110, '').'.'.$extension,
                ['Content-Type' => $uploaded->mime_type, 'Cache-Control' => 'private, no-store'],
            );
        }

        return redirect()->away(self::downloaderUrl());
    }

    /** Página del descargador al que se mandan las canciones de YouTube. */
    public static function downloaderUrl(): string
    {
        return (string) config('services.downer.url');
    }
}
