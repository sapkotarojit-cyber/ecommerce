<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Mail\PaymentSuccessfulMail;
use App\Models\Order;
use App\Services\OrderInventoryService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'user',
                'dokan',
                'shippingAddress',
                'orderItems.varient',
            ]))
            ->defaultSort('created_at', 'desc')

            ->columns([
                // Product Image
                ImageColumn::make('product_image')
                    ->label('Image')
                    ->state(function (Order $record) {
                        $orderItem = $record->orderItems->first();

                        if (! $orderItem) {
                            return null;
                        }

                        $variant = $orderItem->varient;

                        if (! $variant || empty($variant->images)) {
                            return null;
                        }

                        $images = $variant->images;

                        if (is_string($images)) {
                            $decoded = json_decode($images, true);

                            if (is_array($decoded)) {
                                $images = $decoded;
                            }
                        }

                        if (is_array($images)) {
                            return $images[0] ?? null;
                        }

                        return $images;
                    })
                    ->disk('public')
                    ->square()
                    ->defaultImageUrl(url('/images/placeholder.png')),

                ImageColumn::make('product_image')
                    ->label('Image')
                    ->state(function (Order $record): ?string {
                        $orderItem = $record->orderItems->first();
                        $variant = $orderItem?->varient;

                        $path = null;

                        if ($variant && ! empty($variant->images)) {
                            $images = $variant->images;

                            if (is_string($images)) {
                                $decoded = json_decode($images, true);
                                if (is_array($decoded)) {
                                    $images = $decoded;
                                }
                            }

                            $path = is_array($images) ? ($images[0] ?? null) : $images;
                        }

                        if (blank($path)) {
                            $path = $record->walkin_image;
                        }

                        if (blank($path) || ! is_string($path)) {
                            return null;
                        }

                        $path = ltrim($path, '/');
                        $path = preg_replace('#^(storage|public)/#', '', $path);

                        return filled($path) ? $path : null;
                    })
                    ->disk('public')
                    ->square()
                    ->defaultImageUrl(url('/images/placeholder.png')),
                // Tracking Number
                TextColumn::make('tracking_number')
                    ->label('Tracking Number')
                    ->searchable()
                    ->sortable(),

                // Customer (registered user or guest name/email)
                TextColumn::make('customer_display')
                    ->label('Customer')
                    ->state(function (Order $record): string {
                        $name = method_exists($record, 'recipientName')
                            ? $record->recipientName()
                            : ($record->user?->name ?: ($record->guest_name ?: 'Walk-in Customer'));

                        if ($record->user_id === null && filled($record->guest_email)) {
                            return "{$name} ({$record->guest_email})";
                        }

                        return $name;
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search): void {
                            $q->whereHas('user', fn (Builder $uq) => $uq->where('name', 'like', "%{$search}%"))
                                ->orWhere('guest_name', 'like', "%{$search}%")
                                ->orWhere('guest_email', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderBy('guest_name', $direction);
                    }),

                // Vendor
                TextColumn::make('dokan.company_name')
                    ->label('Vendor')
                    ->searchable()
                    ->sortable(),

                // Shipping Address
                TextColumn::make('shippingAddress.full_address')
                    ->label('Shipping Address')
                    ->state(function (Order $record): string {
                        $shipping = $record->shippingAddress;

                        if (! $shipping) {
                            return 'Walk-in / No Shipping';
                        }

                        if (filled($shipping->full_address)) {
                            return (string) $shipping->full_address;
                        }

                        return implode(', ', array_filter([
                            $shipping->name,
                            $shipping->phone,
                            $shipping->address,
                            $shipping->landmark,
                            $shipping->region,
                        ])) ?: 'Walk-in / No Shipping';
                    })
                    ->badge(fn (Order $record): bool => $record->shippingAddress === null)
                    ->color(fn (Order $record): string => $record->shippingAddress === null ? 'gray' : 'primary')
                    ->wrap()
                    ->limit(60),

                // Total Amount
                TextColumn::make('total_amount')
                    ->label('Total Amount')
                    ->numeric()
                    ->sortable(),

                // Order Status
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->searchable(),

                // Payment Receipt
                TextColumn::make('payment_receipt')
                    ->label('Receipt')
                    ->formatStateUsing(
                        fn ($state) => filled($state)
                            ? 'Uploaded'
                            : 'Not Uploaded'
                    )
                    ->badge()
                    ->color(
                        fn ($state) => filled($state)
                            ? 'success'
                            : 'gray'
                    ),

                // Payment Method
                TextColumn::make('payment_method')
                    ->label('Payment Method')
                    ->badge(),

                // Payment Status
                TextColumn::make('payment_status')
                    ->label('Payment Status')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'paid' => 'success',
                        'failed' => 'danger',
                        default => 'warning',
                    })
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
                Action::make('viewReceipt')
                    ->label('Receipt')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('info')
                    ->visible(fn (Order $record) => filled($record->payment_receipt))
                    ->url(fn (Order $record) => asset('storage/' . $record->payment_receipt))
                    ->openUrlInNewTab(),

                Action::make('approvePayment')
                    ->label('Approve Payment')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Payment')
                    ->modalDescription(
                        'Approve this bank transfer? The order will be marked as paid and confirmed.'
                    )
                    ->visible(fn (Order $record) => $record->payment_method === 'bank'
                        && $record->payment_status === 'pending'
                        && filled($record->payment_receipt))
                    ->action(function (Order $record): void {
                        $approvedOrderIds = [];

                        DB::transaction(function () use ($record, &$approvedOrderIds): void {
                            $query = Order::query()
                                ->orderBy('id')
                                ->lockForUpdate();

                            if (filled($record->payment_group_id)) {
                                $query->where('payment_group_id', $record->payment_group_id);

                                if ($record->user_id !== null) {
                                    $query->where('user_id', $record->user_id);
                                }
                            } else {
                                $query->where('id', $record->id);
                            }

                            $orders = $query->get();

                            if ($orders->isEmpty()) {
                                throw new \RuntimeException('Payment group not found.');
                            }

                            $target = $orders->firstWhere('id', $record->id);

                            if (! $target) {
                                throw new \RuntimeException('Order not found in its payment group.');
                            }

                            if ($target->payment_method !== 'bank') {
                                throw new \RuntimeException('This is not a bank-transfer order.');
                            }

                            if ($target->payment_status === 'paid') {
                                return;
                            }

                            if ($target->payment_status !== 'pending' || ! filled($target->payment_receipt)) {
                                throw new \RuntimeException('This order is not eligible for approval.');
                            }

                            $inventory = app(OrderInventoryService::class);
                            $inventory->deductForPayment($target);
                            $inventory->removePurchasedCartItems($target);

                            $target->payment_status = 'paid';
                            $target->status = 'confirmed';
                            $target->save();

                            $approvedOrderIds[] = $target->id;
                        });

                        if ($approvedOrderIds !== []) {
                            $approvedOrder = Order::with(['user', 'dokan', 'orderItems.product', 'orderItems.varient'])
                                ->find($approvedOrderIds[0]);

                            $recipient = $approvedOrder
                                ? (method_exists($approvedOrder, 'recipientEmail')
                                    ? $approvedOrder->recipientEmail()
                                    : ($approvedOrder->user?->email ?: $approvedOrder->guest_email))
                                : null;

                            if ($approvedOrder && filled($recipient)) {
                                try {
                                    Mail::to($recipient)->queue(new PaymentSuccessfulMail($approvedOrder));
                                } catch (\Throwable $e) {
                                    Log::warning('Failed to queue payment approval email', [
                                        'order_id' => $approvedOrder->id,
                                        'recipient' => $recipient,
                                        'error' => $e->getMessage(),
                                    ]);
                                }
                            }
                        }
                    })
                    ->successNotificationTitle('Payment approved successfully'),

                Action::make('rejectPayment')
                    ->label('Reject Payment')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Reject Payment')
                    ->modalDescription('Are you sure you want to reject this payment?')
                    ->visible(fn (Order $record) => $record->payment_status === 'pending')
                    ->action(function (Order $record): void {
                        $record->update([
                            'payment_status' => 'failed',
                        ]);
                    })
                    ->successNotificationTitle('Payment rejected'),

                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}