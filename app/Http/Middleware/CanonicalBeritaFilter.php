<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirect filter berita lama berbasis query string (?kategori=...) ke URL path
 * yang ramah SEO, serta menormalkan /berita/kategori/home ke /berita.
 */
class CanonicalBeritaFilter
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') || $request->hasHeader('X-Livewire')) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();

        if ($routeName === 'berita' && $request->query->has('kategori')) {
            return redirect()->to(
                $this->buildTarget((string) $request->query('kategori'), $request->except('kategori')),
                301
            );
        }

        if ($routeName === 'berita.kategori' && in_array((string) $request->route('kategori'), ['home', 'semua'], true)) {
            return redirect()->to(route('berita', $request->except('kategori')), 301);
        }

        return $next($request);
    }

    private function buildTarget(string $slug, array $query): string
    {
        if ($slug === '' || in_array($slug, ['home', 'semua'], true)) {
            return route('berita', $query);
        }

        return route('berita.kategori', array_merge(['kategori' => $slug], $query));
    }
}
