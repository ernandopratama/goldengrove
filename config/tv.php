<?php

// Layar TV lobi (SR-06a). Alamatnya /tv/{token}; kosong atau lebih pendek dari 32 karakter berarti mati.
// Ganti nilainya untuk mencabut tautan lama.
return [
    'token' => env('TV_TOKEN'),
];
