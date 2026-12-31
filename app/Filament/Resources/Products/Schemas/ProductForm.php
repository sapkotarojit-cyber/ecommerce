<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Category;
use App\Models\Dokan;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class ProductForm
{
    private const LADIES_SHOE_SIZES = [
        'EUR' => [
            'EUR 35' => 'EUR 35',
            'EUR 36' => 'EUR 36',
            'EUR 37' => 'EUR 37',
            'EUR 38' => 'EUR 38',
            'EUR 39' => 'EUR 39',
            'EUR 40' => 'EUR 40',
            'EUR 41' => 'EUR 41',
            'EUR 42' => 'EUR 42',
        ],
        'UK' => [
            'UK 2.5' => 'UK 2.5',
            'UK 3.5' => 'UK 3.5',
            'UK 4' => 'UK 4',
            'UK 5' => 'UK 5',
            'UK 5.5' => 'UK 5.5',
            'UK 6' => 'UK 6',
            'UK 7' => 'UK 7',
            'UK 8' => 'UK 8',
        ],
        'US' => [
            'US 5' => 'US 5',
            'US 6' => 'US 6',
            'US 6.5' => 'US 6.5',
            'US 7.5' => 'US 7.5',
            'US 8' => 'US 8',
            'US 9' => 'US 9',
            'US 10' => 'US 10',
            'US 11' => 'US 11',
        ],
    ];

    private const GENTS_SHOE_SIZES = [
        'EUR' => [
            'EUR 39' => 'EUR 39',
            'EUR 40' => 'EUR 40',
            'EUR 41' => 'EUR 41',
            'EUR 42' => 'EUR 42',
            'EUR 43' => 'EUR 43',
            'EUR 44' => 'EUR 44',
            'EUR 45' => 'EUR 45',
            'EUR 46' => 'EUR 46',
            'EUR 47' => 'EUR 47',
        ],
        'UK' => [
            'UK 5.5' => 'UK 5.5',
            'UK 6' => 'UK 6',
            'UK 7' => 'UK 7',
            'UK 8' => 'UK 8',
            'UK 9' => 'UK 9',
            'UK 9.5' => 'UK 9.5',
            'UK 10.5' => 'UK 10.5',
            'UK 11' => 'UK 11',
            'UK 12' => 'UK 12',
        ],
        'US' => [
            'US 6.5' => 'US 6.5',
            'US 7' => 'US 7',
            'US 8' => 'US 8',
            'US 9' => 'US 9',
            'US 10' => 'US 10',
            'US 10.5' => 'US 10.5',
            'US 11.5' => 'US 11.5',
            'US 12' => 'US 12',
            'US 13' => 'US 13',
        ],
    ];

    private static function shoeSizeOptions(?string $gender): array
    {
        $groups = match ($gender) {
            'ladies' => self::LADIES_SHOE_SIZES,
            'gents' => self::GENTS_SHOE_SIZES,
            default => self::mergedShoeSizes(),
        };

        // Flatten to string => string so Filament/Select never receives nested arrays
        $flat = [];
        foreach ($groups as $region => $sizes) {
            foreach ($sizes as $key => $label) {
                $flat[(string) $key] = (string) $label;
            }
        }

        return $flat;
    }

    private static function mergedShoeSizes(): array
    {
        $merged = [];

        foreach ([self::LADIES_SHOE_SIZES, self::GENTS_SHOE_SIZES] as $groups) {
            foreach ($groups as $region => $sizes) {
                $merged[$region] = array_replace($merged[$region] ?? [], $sizes);
            }
        }

        return $merged;
    }

    public static function configure(Schema $schema): Schema
    {
        $categorySelect = Select::make('category_id')
            ->label('Category')
            ->options(fn (): array => Category::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->toArray())
            ->searchable()
            ->preload()
            ->required()
            ->rules([
                'integer',
                'exists:categories,id',
            ])
            ->createOptionForm([
                TextInput::make('name')
                    ->label('Category Name')
                    ->required()
                    ->string()
                    ->minLength(1)
                    ->maxLength(255)
                    ->rule(fn () => Rule::unique('categories', 'name')),

                TextInput::make('slug')
                    ->label('Category Slug')
                    ->required()
                    ->string()
                    ->minLength(1)
                    ->maxLength(255)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                    ->rule(fn () => Rule::unique('categories', 'slug')),
            ])
            ->createOptionUsing(function (array $data): int {
                $category = Category::create([
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'is_active' => true,
                ]);

                return $category->getKey();
            });

        return $schema->components([
            $categorySelect,

            TextInput::make('title')
                ->label('Product Title')
                ->required()
                ->string()
                ->minLength(1)
                ->maxLength(255),

            Textarea::make('description')
                ->label('Description')
                ->required()
                ->string()
                ->minLength(1)
                ->maxLength(10000)
                ->columnSpanFull(),

            Repeater::make('varients')
                ->relationship('varients')
                ->schema([
                    TextInput::make('title')
                        ->label('Variant Title (e.g. Red / XL)')
                        ->required()
                        ->string()
                        ->minLength(1)
                        ->maxLength(255),

                    Select::make('gender')
                        ->label('Size Gender')
                        ->options([
                            'ladies' => 'Ladies',
                            'gents' => 'Gents',
                        ])
                        ->default('gents')
                        ->live()
                        ->afterStateUpdated(fn ($set) => $set('size', null))
                        ->nullable(),

                    Select::make('size')
                        ->label('Shoe Size')
                        ->options(fn (callable $get): array => self::shoeSizeOptions($get('gender')))
                        ->searchable()
                        ->preload()
                        ->nullable(),

                    TextInput::make('price')
                        ->label('Price')
                        ->required()
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(9999999999.99)
                        ->step(0.01)
                        ->prefix('Rs.'),

                    TextInput::make('discount')
                        ->label('Discount')
                        ->required()
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(100)
                        ->default(0)
                        ->suffix('%'),

                    TextInput::make('qty')
                        ->label('Stock Quantity')
                        ->required()
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(2147483647)
                        ->default(1),

                    FileUpload::make('images')
                        ->label('Product Images')
                        ->multiple()
                        ->image()
                        ->disk('public')
                        ->directory('product-variants')
                        ->required(false)
                        ->columnSpanFull(),
                ])
                ->columns(3)
                ->defaultItems(1)
                ->columnSpanFull()
                ->label('Product Variants'),

            Select::make('dokan_id')
                ->label('Seller')
                ->options(function (): array {
                    return Dokan::query()
                        ->where('status', Dokan::STATUS_APPROVED)
                        ->orderBy('company_name')
                        ->get()
                        ->mapWithKeys(fn (Dokan $dokan): array => [
                            $dokan->id => ($dokan->company_name ?: $dokan->name ?: $dokan->email)
                                . ' (' . $dokan->email . ')',
                        ])
                        ->all();
                })
                ->searchable()
                ->preload()
                ->required()
                ->rules([
                    'integer',
                    'exists:dokans,id',
                ]),
        ]);
    }
}