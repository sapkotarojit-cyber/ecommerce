<?php

namespace App\Filament\Pages\Auth;

use App\Models\Admin;
use Filament\Auth\Pages\Register as BaseRegister;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class Register extends BaseRegister
{
    public function mount(): void
    {
        if (Admin::query()->exists()) {
            abort(404);
        }

        parent::mount();
    }

    protected function handleRegistration(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            if (Admin::lockForUpdate()->exists()) {
                throw new HttpException(404, 'Admin registration is closed.');
            }

            $password = $data['password'];

            // If App\Models\Admin casts 'password' => 'hashed', pass plain $password instead of bcrypt().
            $casts = (new Admin())->getCasts();
            if (($casts['password'] ?? null) !== 'hashed') {
                $password = bcrypt($password);
            }

            return Admin::create([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'password' => $password,
            ]);
        });
    }
}