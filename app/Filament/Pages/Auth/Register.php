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
        return DB::transaction(function () use ($data): Model {
            if (Admin::query()->lockForUpdate()->exists()) {
                throw new HttpException(404, 'Admin registration is closed.');
            }

            return Admin::query()->create([
                'name' => trim((string) $data['name']),
                'email' => strtolower(trim((string) $data['email'])),
                'password' => $data['password'],
            ]);
        });
    }
}