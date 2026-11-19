<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Galeri komponen internal (D-041): hanya di APP_ENV=local, 404 di lingkungan lain.
 * Parameter ?theme=light|dark mengunci tema untuk pemeriksaan; ?lang= ditangani SetLocale.
 */
class ComponentGalleryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $theme = $request->query('theme');

        return view('dev.components', [
            'theme' => in_array($theme, ['light', 'dark'], true) ? $theme : null,
        ]);
    }
}
