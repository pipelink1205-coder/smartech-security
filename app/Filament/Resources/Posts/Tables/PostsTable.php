<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Models\Post;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->label(' ')
                    ->getStateUsing(fn (Post $record) => $record->image_url)
                    ->checkFileExistence(false)
                    ->square()
                    ->size(48),
                TextColumn::make('title')
                    ->label('Título')
                    ->searchable()
                    ->limit(50)
                    ->wrap()
                    ->description(fn (Post $record) => $record->service?->name),
                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Post::TYPES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        Post::TYPE_OFERTA => 'warning',
                        Post::TYPE_PROMOCION => 'success',
                        default => 'info',
                    }),
                TextColumn::make('lifecycle')
                    ->label('Estado')
                    ->getStateUsing(fn (Post $record) => $record->lifecycle())
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'en_vivo' => 'success',
                        'programada' => 'info',
                        'finalizada' => 'gray',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'en_vivo' => 'En vivo',
                        'programada' => 'Programada',
                        'finalizada' => 'Finalizada',
                        default => 'Borrador',
                    }),
                TextColumn::make('starts_at')->label('Desde')->dateTime('d M Y H:i')->placeholder('—')->sortable(),
                TextColumn::make('ends_at')->label('Hasta')->dateTime('d M Y H:i')->placeholder('—')->sortable(),
                TextColumn::make('priority')->label('Pri.')->sortable()->alignCenter(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('type')->label('Tipo')->options(Post::TYPES),
                SelectFilter::make('service_id')->label('Servicio')->relationship('service', 'name'),
                TernaryFilter::make('is_published')->label('Publicadas'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('Ver')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->url(fn (Post $record): string => $record->url)
                    ->visible(fn (Post $record): bool => $record->isVisible())
                    ->openUrlInNewTab(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
