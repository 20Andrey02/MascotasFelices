<?php 

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\RelationManagers;
use App\Filament\Resources\OrderResource\RelationManagers\AddressRelationManager;
use App\Models\Order;
use Filament\Forms;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\DeleteAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Set;
use App\Models\Product;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Get;
use Filament\Forms\Components\Placeholder;
use Filament\Support\Facades\Number;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Group::make()
                    ->schema([
                        Section::make('Order Information')
                            ->schema([
                                Select::make('user_id')
                                    ->label('Customer')
                                    ->relationship('user', 'name')
                                    ->required()
                                    ->searchable()
                                    ->preload(),

                                Select::make('payment_method')
                                    ->options([
                                        'stripe' => 'Stripe',
                                        'cod' => 'Cash on Delivery'
                                    ])
                                    ->required(),

                                Select::make('payment_status')
                                    ->options([
                                        'pending' => 'Pending',
                                        'paid' => 'Paid',
                                        'failed' => 'Failed'
                                    ])
                                    ->default('pending')
                                    ->required(),

                                ToggleButtons::make('status')
                                    ->inline()
                                    ->default('new')
                                    ->required()
                                    ->options([
                                        'new' => 'New',
                                        'processing' => 'Processing',
                                        'shipped' => 'Shipped',
                                        'delivered' => 'Delivered',
                                        'cancelled' => 'Cancelled'
                                    ])
                                    ->colors([
                                        'new' => 'info',
                                        'processing' => 'warning',
                                        'shipped' => 'success',
                                        'delivered' => 'success',
                                        'cancelled' => 'danger'
                                    ])
                                    ->icons([
                                        'new' => 'heroicon-m-sparkles',
                                        'processing' => 'heroicon-m-arrow-path',
                                        'shipped' => 'heroicon-m-truck',
                                        'delivered' => 'heroicon-m-check-badge',
                                        'cancelled' => 'heroicon-m-x-circle'
                                    ]),

                                Select::make('currency')
                                    ->options([
                                        'usd' => 'USD',
                                        'inr' => 'INR',
                                        'eur' => 'EUR',
                                        'gbp' => 'GBP'
                                    ])
                                    ->default('usd')
                                    ->required(),

                                Select::make('shipping_method')
                                    ->options([
                                        'fedex' => 'FedEx',
                                        'ups' => 'UPS',
                                        'dhl' => 'DHL',
                                        'usps' => 'USPS'
                                    ]),

                                Textarea::make('notes')
                                    ->columnSpanFull()
                            ])->columns(2),

                        // 🔹 Sección de Order Items
Section::make('Order Items')->schema([
    Repeater::make('items')
        ->relationship()
        ->schema([
            Select::make('product_id')
                ->label('Product')
                ->relationship('product', 'name')
                ->required()
                ->searchable()
                ->preload()
                ->distinct()
                ->afterStateUpdated(function ($state, Set $set) {
                    $product = \App\Models\Product::find($state);
                    $price = $product?->price ?? 0;
                    $set('unit_amount', $price);
                    $set('total_amount', $price);
                })
                ->columnSpan(4),

            TextInput::make('quantity')
                ->numeric()
                ->required()
                ->default(1)
                ->minValue(1)
                ->reactive()
                ->afterStateUpdated(fn ($state, Set $set, Get $get) =>
                    $set('total_amount', $state * ($get('unit_amount') ?? 0))
                )
                ->columnSpan(2),

            TextInput::make('unit_amount')
                ->numeric()
                ->required()
                ->disabled()
                ->dehydrated()
                ->columnSpan(3),

            TextInput::make('total_amount')
                ->numeric()
                ->required()
                ->disabled()
                ->columnSpan(3),
        ])
        ->columns(12)
        ->reactive() 
        ->afterStateHydrated(function (array $state, Set $set) {
                $total = collect($state)->sum('total_amount');
                $set('../../grand_total', $total);
            }),
            Placeholder::make('grand_total_placeholder')
                ->label('Grand Total')
                ->content(function (Get $get, Set $set) {
                    $items = $get('items') ?? [];
                    $total = collect($items)->sum('total_amount');
                    $set('grand_total', $total);
                    return '$' . number_format($total, 2);
                })
                ->reactive()
                ->afterStateHydrated(function (Get $get, Set $set) {
                    $items = $get('items') ?? [];
                    $total = collect($items)->sum('total_amount');
                    $set('grand_total', $total);
                }),

    Hidden::make('grand_total')
        ->default(0),
                        ])
                    ])->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Customer')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('grand_total')
                    ->numeric()
                    ->sortable()
                    ->money('USD'),

                TextColumn::make('payment_method')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('payment_status')
                    ->searchable()
                    ->sortable(),
                
                TextColumn::make('currency')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('shipping_method')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->sortable(),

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
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            AddressRelationManager::class
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return static::getModel()::count() > 10 ? 'danger' : 'success';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'view' => Pages\ViewOrder::route('/{record}'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
