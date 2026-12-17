<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class PlaceholderController extends Controller
{
    public function __invoke(Request $request): View
    {
        $meta = $request->route()->defaults;

        return view('placeholders.coming-soon', [
            'title' => $meta['title'] ?? 'Modul Dalam Pengembangan',
            'subtitle' => $meta['subtitle'] ?? 'Fitur ini akan tersedia pada tahap pengembangan berikutnya.',
            'moduleGroup' => $meta['group'] ?? 'Modul',
        ]);
    }
}
