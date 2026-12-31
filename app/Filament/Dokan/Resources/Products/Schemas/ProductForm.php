<?php

namespace App\Filament\Dokan\Resources\Products\Schemas;

use App\Models\Category;
use App\Models\Dokan;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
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

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            /*
            |--------------------------------------------------------------------------
            | CATEGORY
            |--------------------------------------------------------------------------
            */

            Select::make('category_id')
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
                        ->maxLength(255)
                        ->rule(fn () => Rule::unique('categories', 'name')),

                    TextInput::make('slug')
                        ->label('Category Slug')
                        ->required()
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

                    return (int) $category->getKey();
                }),

            /*
            |--------------------------------------------------------------------------
            | PRODUCT TITLE
            |--------------------------------------------------------------------------
            */

            TextInput::make('title')
                ->required()
                ->maxLength(255),

            /*
            |--------------------------------------------------------------------------
            | DESCRIPTION
            |--------------------------------------------------------------------------
            */

            Textarea::make('description')
                ->required()
                ->columnSpanFull(),

            /*
            |--------------------------------------------------------------------------
            | PRODUCT VARIANTS
            |--------------------------------------------------------------------------
            */

            Repeater::make('varients')
                ->relationship('varients')
                ->schema([
                    TextInput::make('title')
                        ->label('Variant Title (e.g. Red / XL)')
                        ->required()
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
                        ->options(function (callable $get): array {
                            return match ($get('gender')) {
                                'ladies' => self::LADIES_SHOE_SIZES,
                                'gents' => self::GENTS_SHOE_SIZES,
                                default => array_merge_recursive(self::LADIES_SHOE_SIZES, self::GENTS_SHOE_SIZES),
                            };
                        })
                        ->searchable()
                        ->preload()
                        ->nullable(),

                    TextInput::make('price')
                        ->label('Price')
                        ->numeric()
                        ->minValue(1)
                        ->prefix('Rs.')
                        ->required(),

                    TextInput::make('discount')
                        ->label('Discount')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->default(0)
                        ->suffix('%'),

                    TextInput::make('qty')
                        ->label('Stock Quantity')
                        ->numeric()
                        ->minValue(0)
                        ->required()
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
                ->required()
                ->label('Product Variants'),

            /*
            |--------------------------------------------------------------------------
            | DOKAN
            |--------------------------------------------------------------------------
            */

            Hidden::make('dokan_id')
                ->default(function () {
                    $user = Filament::auth()->user()
                        ?? auth()->guard('dokan')->user();

                    if (! $user) {
                        return null;
                    }

                    if ($user instanceof Dokan) {
                        return $user->id;
                    }

                    return Dokan::where('user_id', $user->id)->value('id')
                        ?? $user->dokan_id;
                }),
        ]);
    }
}