<?php

namespace App\Filament\Resources\PackagePurchases;

use App\Enums\PackagePurchaseStatus;
use App\Models\PackagePurchase;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class PackagePurchaseResource extends Resource
{
    protected static ?string $model = PackagePurchase::class;

    protected static ?string $slug = 'package-purchases';

    protected static ?string $navigationLabel = 'Purchase history';

    protected static ?string $navigationIcon = 'heroicon-o-receipt-refund';

    protected static ?string $navigationGroup = 'Billing';

    protected static ?int $navigationSort = 20;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('organization.name')
                    ->label('Organization')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('package.name')
                    ->label('Package')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                Tables\Columns\TextColumn::make('credits')
                    ->label('Credits')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (PackagePurchaseStatus $state): string => $state->label())
                    ->color(fn (PackagePurchaseStatus $state): string => match ($state) {
                        PackagePurchaseStatus::Completed => 'success',
                        PackagePurchaseStatus::Pending => 'warning',
                        PackagePurchaseStatus::Failed => 'danger',
                        PackagePurchaseStatus::Cancelled, PackagePurchaseStatus::Expired => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('gateway')
                    ->placeholder('Not set')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('gateway_reference')
                    ->label('Gateway reference')
                    ->searchable()
                    ->placeholder('Not set')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('purchased_at')
                    ->dateTime()
                    ->placeholder('Not completed')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('organization_id')
                    ->label('Organization')
                    ->relationship(
                        'organization',
                        'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query->withTrashed()->orderBy('name'),
                    )
                    ->searchable(),
                Tables\Filters\SelectFilter::make('package_id')
                    ->label('Package')
                    ->relationship(
                        'package',
                        'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query->withTrashed()->orderBy('name'),
                    )
                    ->searchable(),
                Tables\Filters\SelectFilter::make('status')
                    ->options(PackagePurchaseStatus::options()),
                Tables\Filters\Filter::make('purchased_at')
                    ->label('Purchase date')
                    ->form([
                        Forms\Components\DatePicker::make('purchased_from')->label('From'),
                        Forms\Components\DatePicker::make('purchased_until')->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (filled($data['purchased_from'] ?? null)) {
                            $query->where('package_purchases.purchased_at', '>=', $data['purchased_from']);
                        }

                        if (filled($data['purchased_until'] ?? null)) {
                            $query->where(
                                'package_purchases.purchased_at',
                                '<',
                                Carbon::parse($data['purchased_until'])->addDay()->startOfDay(),
                            );
                        }

                        return $query;
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->persistFiltersInSession();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPackagePurchases::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['organization', 'package']);
    }

    public static function canViewAny(): bool
    {
        return Gate::allows('viewAny', PackagePurchase::class);
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
