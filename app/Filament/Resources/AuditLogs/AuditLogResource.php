<?php

namespace App\Filament\Resources\AuditLogs;

use App\Models\AuditLog;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $slug = 'audit-logs';

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Security';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'Audit log';

    protected static ?string $pluralModelLabel = 'Audit logs';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->label('When'),
                Tables\Columns\TextColumn::make('event')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('category')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        AuditLog::CATEGORY_TRANSACTION => 'success',
                        AuditLog::CATEGORY_AUTH => 'danger',
                        AuditLog::CATEGORY_ORGANIZATION => 'info',
                        AuditLog::CATEGORY_SYSTEM => 'gray',
                        default => 'warning',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('User')
                    ->getStateUsing(fn (AuditLog $record): string => $record->actorLabel())
                    ->sortable(),
                Tables\Columns\TextColumn::make('description')
                    ->limit(60)
                    ->wrap()
                    ->searchable(),
                Tables\Columns\TextColumn::make('actor_type')
                    ->label('Actor')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('subject_type')
                    ->label('Subject')
                    ->formatStateUsing(fn (?string $state, AuditLog $record): string => $state ? class_basename($state).' #'.$record->subject_id : '-')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->options(self::categoryOptions()),
                Tables\Filters\SelectFilter::make('actor_type')
                    ->options(self::actorOptions()),
                Tables\Filters\SelectFilter::make('event')
                    ->options(fn (): array => AuditLog::query()
                        ->select('event')
                        ->distinct()
                        ->orderBy('event')
                        ->pluck('event', 'event')
                        ->all()),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('From'),
                        Forms\Components\DatePicker::make('to')->label('To'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->betweenDates($data['from'] ?? null, $data['to'] ?? null);
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('details')
                    ->label('Details')
                    ->icon('heroicon-m-eye')
                    ->modalHeading(fn (AuditLog $record): string => $record->event)
                    ->modalContent(fn (AuditLog $record) => view('filament.resources.audit-logs.details', ['log' => $record]))
                    ->modalSubmitAction(false),
            ])
            ->defaultSort('created_at', 'desc')
            ->persistFiltersInSession();
    }

    /**
     * @return array<string, string>
     */
    public static function categoryOptions(): array
    {
        return [
            AuditLog::CATEGORY_TRANSACTION => 'Transaction',
            AuditLog::CATEGORY_AUTH => 'Auth & Security',
            AuditLog::CATEGORY_DOMAIN => 'Domain',
            AuditLog::CATEGORY_ORGANIZATION => 'Organization',
            AuditLog::CATEGORY_SYSTEM => 'System',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function actorOptions(): array
    {
        return [
            AuditLog::ACTOR_USER => 'User',
            AuditLog::ACTOR_SYSTEM => 'System',
            AuditLog::ACTOR_WEBHOOK => 'Webhook',
            AuditLog::ACTOR_JOB => 'Background job',
            AuditLog::ACTOR_COMMAND => 'Command',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAuditLogs::route('/'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Gate::allows('view-audit-logs');
    }

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->isSuperAdmin() ?? false;
    }
}
