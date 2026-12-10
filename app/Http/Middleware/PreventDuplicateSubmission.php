<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencegah form yang sama diproses dua kali (klik berulang / spam tombol kirim).
 *
 * Setiap form membawa token acak (`_form_token`, diisi otomatis oleh JavaScript di layout).
 * Token hanya bisa dipakai sekali: permintaan kedua dengan token yang sama tidak
 * diproses lagi, tetapi diarahkan ke halaman tujuan permintaan pertama.
 */
class PreventDuplicateSubmission
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->input('_form_token');

        if ($request->getRealMethod() !== 'POST' || ! is_string($token) || $token === '') {
            return $next($request);
        }

        $kunci = 'form_token:' . auth()->id() . ':' . substr(hash('sha256', $token), 0, 40);

        // Cache::add bersifat atomik: hanya satu permintaan yang berhasil menyimpan kunci
        if (! Cache::add($kunci, '', now()->addMinutes(5))) {
            return redirect()->to(Cache::get($kunci) ?: url()->previous());
        }

        $response = $next($request);

        // Simpan tujuan redirect agar permintaan duplikat diarahkan ke tempat yang sama
        if ($response->isRedirection()) {
            Cache::put($kunci, $response->headers->get('Location'), now()->addMinutes(5));
        }

        return $response;
    }
}