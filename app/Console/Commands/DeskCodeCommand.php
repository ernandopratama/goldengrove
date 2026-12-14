<?php

namespace App\Console\Commands;

use App\Domain\Staff\Enums\DeskRole;
use App\Models\ActivityLog;
use App\Models\DeskCode;
use Illuminate\Console\Command;

/** Pengganti fn_set_desk_code / fn_disable_desk_code. Kode diketik saat diminta, tidak lewat argumen. */
class DeskCodeCommand extends Command
{
    protected $signature = 'desk:code {name : Nama staf} {role? : admin, finance, front_office, owner, manager} {--disable : Nonaktifkan kode staf ini}';

    protected $description = 'Buat, ganti, atau nonaktifkan kode 6 angka staf';

    public function handle(): int
    {
        $name = (string) $this->argument('name');

        if ($this->option('disable')) {
            $found = DeskCode::where('name', $name)->update(['is_active' => false]);
            if ($found) {
                ActivityLog::record('staff-code.disabled', changes: ['name' => $name], actor: 'console');
            }

            $this->components->{$found ? 'info' : 'error'}($found ? "Kode {$name} dinonaktifkan." : "Tidak ada staf bernama {$name}.");

            return $found ? self::SUCCESS : self::FAILURE;
        }

        $role = DeskRole::tryFrom((string) $this->argument('role'));

        if ($role === null) {
            $this->components->error('Peran harus salah satu: '.implode(', ', array_column(DeskRole::cases(), 'value')));

            return self::FAILURE;
        }

        $code = (string) $this->secret('Kode 6 angka');

        if (preg_match('/^\d{6}$/', $code) !== 1) {
            $this->components->error('Kode harus tepat 6 angka.');

            return self::FAILURE;
        }

        $hash = DeskCode::hashCode($code);

        if (DeskCode::where('code_hash', $hash)->where('name', '!=', $name)->exists()) {
            $this->components->error('Kode itu sudah dipakai. Pilih kode lain.');

            return self::FAILURE;
        }

        DeskCode::updateOrCreate(['name' => $name], ['role' => $role, 'code_hash' => $hash, 'is_active' => true]);
        ActivityLog::record('staff-code.saved', changes: ['name' => $name, 'role' => $role->value], actor: 'console');
        $this->components->info("Kode {$name} ({$role->value}) disimpan.");

        return self::SUCCESS;
    }
}
