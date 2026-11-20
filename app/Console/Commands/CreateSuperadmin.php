<?php

namespace App\Console\Commands;

use App\Domain\Activity\ActivityLog;
use App\Domain\Users\Models\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('gg:create-superadmin {email} {--name=Superadmin : Nama tampilan}')]
#[Description('Buat akun Superadmin pertama. Password diminta lewat prompt, tidak lewat argumen.')]
class CreateSuperadmin extends Command
{
    public function handle(): int
    {
        $role = Role::where('name', 'superadmin')->first();
        if (! $role) {
            $this->error('Role belum ada. Jalankan: php artisan db:seed --class=RolePermissionSeeder');

            return self::FAILURE;
        }

        $password = $this->secret('Password (min. 8 karakter)');

        $validator = Validator::make(
            ['email' => $this->argument('email'), 'password' => $password, 'name' => $this->option('name')],
            [
                'email' => ['required', 'email', 'max:190', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8', 'max:255'],
                'name' => ['required', 'string', 'max:120'],
            ],
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $user = User::create([
            ...$validator->validated(),
            'user_type' => User::TYPE_STAFF,
            'is_active' => true,
        ]);
        $user->roles()->attach($role);
        ActivityLog::record('user.created', $user, ['role' => 'superadmin'], userId: null);

        $this->info("Superadmin dibuat: {$user->email}");

        return self::SUCCESS;
    }
}
