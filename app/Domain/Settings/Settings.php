<?php

namespace App\Domain\Settings;

/**
 * Pengaturan M13 (FR-66, FR-08, BR-37, BR-52, BR-63). Nilai bisnis yang berubah tinggal di database, bukan di kode.
 * Kunci yang belum diisi bernilai null: modul pemakai harus menolak/menandai, bukan menebak.
 *
 * Definisi: type = string|text|time|integer; `sensitive` = nilai tidak ditulis ke activity log (SR-20).
 * Belum ada: logo (butuh penyimpanan file) dan template reminder (menunggu modul M11).
 */
final class Settings
{
    /** @return array<string, array<string, mixed>> kunci => definisi, dikelompokkan lewat `group` */
    public static function definitions(): array
    {
        return [
            'business.name' => ['group' => 'business', 'type' => 'string', 'max' => 100, 'required' => true],
            'operating.open' => ['group' => 'operating', 'type' => 'time', 'required' => true],
            'operating.close' => ['group' => 'operating', 'type' => 'time', 'required' => true],
            'payment.bank_account' => ['group' => 'payment', 'type' => 'text', 'max' => 500, 'sensitive' => true],
            'ball_boy.fee_per_hour' => ['group' => 'pricing', 'type' => 'integer', 'min' => 0, 'max' => 100000000],
            'crm.active_days' => ['group' => 'crm', 'type' => 'integer', 'min' => 1, 'max' => 3650],
            'crm.returning_days' => ['group' => 'crm', 'type' => 'integer', 'min' => 1, 'max' => 3650],
            'crm.inactive_days' => ['group' => 'crm', 'type' => 'integer', 'min' => 1, 'max' => 3650],
        ];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        abort_unless(isset(self::definitions()[$key]), 500, "Unknown setting: $key");

        return Setting::where('key', $key)->first()?->value ?? $default;
    }

    /** @return array<string, mixed> semua kunci terdefinisi; belum diisi = null */
    public static function all(): array
    {
        $stored = Setting::pluck('value', 'key');

        return collect(self::definitions())->map(fn ($d, $key) => $stored[$key] ?? null)->all();
    }

    /** Nilai null/kosong menghapus baris (kembali "belum diisi"). */
    public static function put(string $key, mixed $value, ?int $userId = null): void
    {
        abort_unless(isset(self::definitions()[$key]), 500, "Unknown setting: $key");

        if ($value === null || $value === '') {
            Setting::where('key', $key)->delete();

            return;
        }

        Setting::updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => $userId]);
    }
}
