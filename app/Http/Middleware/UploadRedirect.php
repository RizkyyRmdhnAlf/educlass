<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Unggahan lewat skrip menerima alamat tujuan sebagai JSON, supaya pesan sekali-tampil tidak hilang di tengah jalan. */
class UploadRedirect
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        return $request->hasHeader('X-Upload') && $response instanceof RedirectResponse
            ? response()->json(['ok' => true, 'redirect' => $response->getTargetUrl()])
            : $response;
    }
}
