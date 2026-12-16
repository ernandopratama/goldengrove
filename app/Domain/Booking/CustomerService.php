<?php

namespace App\Domain\Booking;

use App\Models\Customer;

class CustomerService
{
    /** Nama yang sama (tanpa beda huruf besar) dipakai lagi; nomor yang kosong dilengkapi (BR-66). */
    public function findOrCreate(string $name, ?string $phone = null): Customer
    {
        $name = self::cleanName($name);
        $phone = self::normalizePhone($phone);
        $customer = Customer::where('is_active', true)->whereRaw('lower(full_name) = ?', [mb_strtolower($name)])->first();

        if ($customer === null) {
            return $this->add($name, $phone);
        }

        if ($customer->phone === null && $phone !== null) {
            $customer->update(['phone' => $phone]);
        }

        return $customer;
    }

    private function add(string $name, ?string $phone): Customer
    {
        $last = Customer::orderByDesc('code')->lockForUpdate()->value('code');

        return Customer::create([
            'code' => 'C'.str_pad((string) ((int) substr((string) $last, 1) + 1), 5, '0', STR_PAD_LEFT),
            'full_name' => $name,
            'phone' => $phone,
        ]);
    }

    /**
     * Untuk pengisi anonim (booking online): data lama dipakai hanya bila nama DAN nomornya cocok,
     * supaya orang yang mengetik nama customer lain tidak menempel ke datanya.
     */
    public function findOrCreateByPhone(string $name, string $phone): Customer
    {
        $name = self::cleanName($name);
        $phone = self::normalizePhone($phone);

        return Customer::where('is_active', true)->where('phone', $phone)->whereRaw('lower(full_name) = ?', [mb_strtolower($name)])->first()
            ?? $this->add($name, $phone);
    }

    public static function cleanName(string $name): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $name));
    }

    public static function normalizePhone(?string $phone): ?string
    {
        $digits = (string) preg_replace('/\D/', '', (string) $phone);

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return $digits === '' ? null : substr($digits, 0, 20);
    }
}
