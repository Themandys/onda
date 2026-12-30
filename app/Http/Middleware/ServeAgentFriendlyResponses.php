<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ayudas para agentes de IA en las páginas públicas:
 *
 * - Si piden Markdown (`Accept: text/markdown`), reciben el resumen de llms.txt
 *   en lugar del HTML, que cuesta muchos menos tokens.
 * - Cada respuesta anuncia ese resumen con una cabecera `Link` (RFC 8288).
 */
class ServeAgentFriendlyResponses
{
    /** Rutas que tienen una versión en Markdown. */
    private const MARKDOWN_PATHS = ['/', 'login', 'register', 'about', 'contact', 'terms'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodCacheable() && $this->wantsMarkdown($request) && in_array($request->path(), self::MARKDOWN_PATHS, true)) {
            return response()
                ->view('agents.llms')
                ->header('Content-Type', 'text/markdown; charset=UTF-8')
                ->header('Vary', 'Accept');
        }

        $response = $next($request);

        if ($request->isMethodCacheable() && ! $response->headers->has('Link')) {
            $response->headers->set('Link', '<'.url('/llms.txt').'>; rel="alternate"; type="text/markdown"');
        }

        return $response;
    }

    private function wantsMarkdown(Request $request): bool
    {
        $accept = strtolower((string) $request->header('Accept'));

        return str_contains($accept, 'text/markdown') && ! str_contains(strtok($accept, ',') ?: '', 'text/html');
    }
}
