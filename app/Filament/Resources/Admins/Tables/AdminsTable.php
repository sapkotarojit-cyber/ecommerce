<?php

namespace App\Filament\Resources\Admins\Tables;

use App\Models\Admin;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class AdminsTable
{
    public static function configure(Table $table): Table
    {
        $canManageDeletions = static fn (): bool => Admin::query()->count() > 1;

        return $table
            ->defaultSort('created_at', 'desc')

            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(function (Admin $record): bool {
                        $currentAdminId = Auth::guard('admin')->id();

                        if ($currentAdminId !== null && (int) $record->getKey() === (int) $currentAdminId) {
                            return false;
                        }

                        return Admin::query()->count() > 1;
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible($canManageDeletions)
                        ->action(function (Collection $records): void {
                            $currentAdminId = Auth::guard('admin')->id();

                            $deletable = $records->reject(function ($record) use ($currentAdminId): bool {
                                return $currentAdminId !== null && (int) $record->getKey() === (int) $currentAdminId;
                            });

                            $totalAdmins = Admin::query()->count();
                            $maxDeletable = max(0, $totalAdmins - 1);

                            $deletable->take($maxDeletable)->each(function ($record): void {
                                $record->delete();
                            });
                        }),
                ])->visible($canManageDeletions),
            ]);
    }
}