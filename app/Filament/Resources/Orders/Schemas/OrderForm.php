<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use App\Models\ProductVarient;
use App\Models\ShippingAddress;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Toggle::make('is_manual_order')
                    ->label('Manual / Walk-in Order (No Shipping Address)')
                    ->default(true)
                    ->live()
                    ->dehydrated(false)
                    ->visibleOn('create')
                    ->columnSpanFull(),

                TextInput::make('tracking_number')
                    ->label('Tracking Number')
                    ->placeholder('Auto-generated on create')
                    ->disabled()
                    ->dehydrated(false),

                Select::make('user_id')
                    ->label('Customer')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->live()
                    ->nullable()
                    ->exists('users', 'id'),

                TextInput::make('guest_name')
                    ->label('Guest Name')
                    ->maxLength(255)
                    ->nullable()
                    ->visible(fn (callable $get, string $operation): bool => $operation === 'create' && blank($get('user_id'))),

                TextInput::make('guest_email')
                    ->label('Guest Email (for Order Mail & Receipt)')
                    ->email()
                    ->maxLength(255)
                    ->nullable()
                    ->helperText('Used when no registered customer is selected.')
                    ->visible(fn (callable $get, string $operation): bool => $operation === 'create' && blank($get('user_id'))),

                Select::make('dokan_id')
                    ->label('Vendor')
                    ->relationship('dokan', 'company_name')
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(fn (callable $set) => $set('manual_items', []))
                    ->required()
                    ->exists('dokans', 'id'),

                Repeater::make('manual_items')
                    ->label('Product Variants (Decrease Stock)')
                    ->schema([
                        Select::make('varient_id')
                            ->label('Variant')
                            ->options(function (callable $get): array {
                                $query = ProductVarient::query()
                                    ->with('product')
                                    ->where('qty', '>', 0);

                                if ($dokanId = $get('../../dokan_id')) {
                                    $query->whereHas('product', fn ($q) => $q->where('dokan_id', $dokanId));
                                }

                                return $query->get()
                                    ->mapWithKeys(fn (ProductVarient $v): array => [
                                        $v->id => trim(implode(' — ', array_filter([
                                            $v->product?->title,
                                            $v->title,
                                            $v->size,
                                            "Stock: {$v->qty}",
                                            $v->price !== null ? "Rs. {$v->price}" : null,
                                        ]))),
                                    ])
                                    ->all();
                            })
                            ->searchable()
                            ->preload()
                            ->required()
                            ->distinct()
                            ->columnSpan(2),

                        TextInput::make('qty')
                            ->label('Qty')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->default(1)
                            ->required()
                            ->columnSpan(1),
                    ])
                    ->columns(3)
                    ->defaultItems(1)
                    ->addActionLabel('Add Variant')
                    ->reorderable(false)
                    ->dehydrated(false)
                    ->visible(fn (callable $get, string $operation): bool => $operation === 'create' && (bool) $get('is_manual_order'))
                    ->columnSpanFull(),

                Select::make('shipping_address_id')
                    ->label('Shipping Address')
                    ->options(function (callable $get): array {
                        $query = ShippingAddress::query()->orderByDesc('id');

                        if ($userId = $get('user_id')) {
                            $query->where('user_id', $userId);
                        }

                        return $query->get()
                            ->mapWithKeys(fn (ShippingAddress $shipping): array => [
                                $shipping->id => implode(', ', array_filter([
                                    $shipping->name,
                                    $shipping->phone,
                                    $shipping->address,
                                    $shipping->landmark,
                                    $shipping->region,
                                ])),
                            ])
                            ->all();
                    })
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->visible(fn (callable $get, string $operation): bool => $operation === 'create' && ! (bool) $get('is_manual_order'))
                    ->columnSpanFull(),

                TextInput::make('shipping_address_display')
                    ->label('Shipping Address')
                    ->formatStateUsing(function ($state, ?Order $record): string {
                        $shipping = $record?->shippingAddress;

                        if (! $shipping) {
                            return 'No Address (Manual / Walk-in)';
                        }

                        return implode(', ', array_filter([
                            $shipping->name,
                            $shipping->phone,
                            $shipping->address,
                            $shipping->landmark,
                            $shipping->region,
                        ]));
                    })
                    ->disabled()
                    ->dehydrated(false)
                    ->visible(fn (string $operation): bool => $operation !== 'create')
                    ->columnSpanFull(),

                TextInput::make('total_amount')
                    ->label('Total Amount')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rs.')
                    ->required(),

                Select::make('status')
                    ->label('Order Status')
                    ->options([
                        'pending' => 'Pending',
                        'processing' => 'Processing',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ])
                    ->default('completed')
                    ->required(),

                Select::make('payment_method')
                    ->label('Payment Method')
                    ->options([
                        'cod' => 'Cash on Delivery',
                        'esewa' => 'eSewa',
                        'bank' => 'Bank Transfer',
                    ])
                    ->default('cod')
                    ->required(),

                Select::make('payment_status')
                    ->label('Payment Status')
                    ->options([
                        'pending' => 'Pending',
                        'paid' => 'Paid',
                        'failed' => 'Failed',
                    ])
                    ->default('pending')
                    ->required(),

                FileUpload::make('walkin_image')
                    ->label('Product Images (Walk-in Order)')
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->appendFiles()
                    ->maxFiles(10)
                    ->disk('public')
                    ->directory('walkin-orders')
                    ->imageEditor()
                    ->nullable()
                    ->visible(fn (callable $get, string $operation): bool => $operation === 'create' && (bool) $get('is_manual_order'))
                    ->columnSpanFull(),

                FileUpload::make('payment_receipt')
                    ->label('Payment Receipt')
                    ->disk('public')
                    ->directory('payment_receipts')
                    ->acceptedFileTypes([
                        'image/jpeg',
                        'image/png',
                        'image/webp',
                        'application/pdf',
                    ])
                    ->openable()
                    ->downloadable()
                    ->disabled()
                    ->dehydrated(false)
                    ->columnSpanFull(),
            ]);
    }
}