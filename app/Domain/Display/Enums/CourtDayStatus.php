<?php

namespace App\Domain\Display\Enums;

/**
 * Status harian satu court di kalender kartu "Jadwal court" (beranda Hari ini).
 * Tersedia, Sebagian terisi, dan Penuh diturunkan dari sesi aktif. Perawatan dan Libur diatur manual oleh admin;
 * aturannya belum diputuskan (OQ-39), jadi hanya tampil dengan data contoh di prototipe.
 */
enum CourtDayStatus: string
{
    case Available = 'available';
    case Partial = 'partial';
    case Full = 'full';
    case Maintenance = 'maintenance';
    case Holiday = 'holiday';

    public function label(): string
    {
        return __('status.court_day.'.$this->value);
    }

    /** Status yang ditandai admin (belum diputuskan, OQ-39); selain itu turunan dari sesi. */
    public function isManual(): bool
    {
        return in_array($this, [self::Maintenance, self::Holiday], true);
    }
}
