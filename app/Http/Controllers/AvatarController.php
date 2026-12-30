<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sirve las fotos de perfil desde el disco «public».
 *
 * En algunos hostings (Hostinger) el servidor web no sigue el enlace
 * public/storage, y las fotos darían 404. Si el enlace funciona, el servidor
 * entrega el archivo directamente y esta ruta ni se llama.
 */
class AvatarController extends Controller
{
    public function __invoke(string $file): StreamedResponse
    {
        $path = User::AVATAR_DIRECTORY.'/'.$file;

        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, $file, [
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
