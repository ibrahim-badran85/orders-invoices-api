<?php

use Illuminate\Support\Facades\Route;

/*
| The React dashboard is built into public/ by `npm --prefix frontend run build`.
| Every route that is not the API or the health check is handed the single page,
| so client-side routes survive a refresh.
*/
Route::get('/{any?}', function () {
    $index = public_path('index.html');

    if (! is_file($index)) {
        return response()->json([
            'message' => 'The dashboard has not been built yet. Run `npm --prefix frontend ci && npm --prefix frontend run build`, or use the Vite dev server with `npm --prefix frontend run dev`.',
        ], 503);
    }

    return response(file_get_contents($index), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
})->where('any', '^(?!api|up).*$');
