<?php

namespace App\Support\Ui;

/**
 * Status yang dapat ditampilkan sebagai badge: label teks + tone warna semantik + ikon,
 * sehingga warna tidak pernah menjadi satu-satunya pembeda (DESIGN_SYSTEM §2.3).
 */
interface HasBadge
{
    /** Teks label dalam bahasa aktif. */
    public function label(): string;

    /** Salah satu: success, warning, danger, info, neutral (DESIGN_SYSTEM §2.2). */
    public function tone(): string;

    /** Nama ikon Lucide di resources/svg/lucide. */
    public function icon(): string;
}
