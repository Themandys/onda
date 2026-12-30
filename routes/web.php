<?php

use App\Http\Controllers\AvatarController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\StreamController;
use App\Livewire\Artist;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Favorites;
use App\Livewire\Genre;
use App\Livewire\Home;
use App\Livewire\Library;
use App\Livewire\NewReleases;
use App\Livewire\Profile;
use App\Livewire\Recap;
use App\Livewire\Search;
use App\Livewire\ShowPlaylist;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
 | Páginas públicas y archivos para buscadores y agentes de IA.
 */
Route::get('/storage/avatars/{file}', AvatarController::class)
    ->where('file', '[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp|gif)')
    ->name('avatars.show');

Route::view('/about', 'public.about')->name('about');
Route::view('/contact', 'public.contact')->name('contact');
Route::view('/terms', 'public.terms')->name('terms');

Route::get('/llms.txt', fn () => response()
    ->view('agents.llms')
    ->header('Content-Type', 'text/markdown; charset=UTF-8'))
    ->name('llms');

Route::get('/sitemap.xml', fn () => response()
    ->view('agents.sitemap', [
        'pages' => array_map(fn (string $name): string => route($name), ['login', 'register', 'about', 'contact', 'terms']),
        'lastModified' => date('Y-m-d', (int) filemtime(resource_path('views/public/about.blade.php'))),
    ])
    ->header('Content-Type', 'application/xml; charset=UTF-8'))
    ->name('sitemap');

Route::middleware('guest')->group(function () {
    Route::livewire('/login', Login::class)->name('login');
    Route::livewire('/register', Register::class)->name('register');
});

Route::middleware('auth')->group(function () {
    Route::livewire('/', Home::class)->name('home');
    Route::livewire('/search', Search::class)->name('search');
    Route::livewire('/new', NewReleases::class)->name('new-releases');
    Route::livewire('/genres/{genre}', Genre::class)->name('genres.show');
    Route::livewire('/artist', Artist::class)->name('artist');
    Route::livewire('/library', Library::class)->name('library');
    Route::livewire('/favorites', Favorites::class)->name('favorites');
    Route::livewire('/playlists/{playlist}', ShowPlaylist::class)->name('playlists.show');
    Route::livewire('/recap', Recap::class)->name('recap');
    Route::livewire('/profile', Profile::class)->name('profile');
    Route::get('/download/{videoId}', DownloadController::class)->name('download');

    Route::post('/logout', LogoutController::class)->name('logout');
});

/*
 | Modo sin conexión: una página sin datos de la cuenta (lee las canciones
 | guardadas en el navegador) que el service worker conserva en el
 | dispositivo. Es pública porque sin red no se puede comprobar la sesión.
 */
Route::view('/offline', 'offline')->name('offline');

/*
 | El proxy de audio no usa sesión (el navegador lo llama decenas de veces por
 | canción), así que se protege con una URL firmada que solo se entrega a
 | quien ya ha iniciado sesión y que caduca con el propio enlace del stream.
 */
Route::get('/stream/{videoId}/{index?}', StreamController::class)
    ->whereNumber('index')
    ->middleware('signed:relative')
    ->withoutMiddleware([
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ])
    ->name('stream');
