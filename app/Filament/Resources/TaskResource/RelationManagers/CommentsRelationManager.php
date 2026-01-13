<?php

namespace App\Filament\Resources\TaskResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CommentsRelationManager extends RelationManager
{
    protected static string $relationship = 'comments';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Textarea::make('body')
                    ->label('Komentar')
                    ->required()
                    ->columnSpanFull(),

                // Dropdown untuk memilih komentar mana yang dibalas (Threading)
                Forms\Components\Select::make('parent_id')
                    ->label('Balas Komentar')
                    ->placeholder('Biarkan kosong jika ini komentar baru')
                    ->options(function (RelationManager $livewire) {
                        return $livewire->getOwnerRecord()->comments()
                            ->whereNull('parent_id') // Hanya bisa membalas komentar utama (level 1)
                            ->pluck('body', 'id')
                            ->map(fn($body) => str()->limit($body, 50));
                    })
                    ->searchable()
                    ->native(false),

                Forms\Components\Hidden::make('user_id')
                    ->default(auth()->id()),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('body')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Penulis')
                    ->description(fn($record) => $record->parent_id ? 'Membalas: ' . str()->limit($record->parent->body, 30) : null)
                    ->sortable(),

                Tables\Columns\TextColumn::make('body')
                    ->label('Pesan')
                    ->wrap(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime()
                    ->since(),
            ])
            ->filters([])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['user_id'] = auth()->id();
                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn($record) => $record->user_id === auth()->id() || auth()->user()->isAdmin()),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn($record) => $record->user_id === auth()->id() || auth()->user()->isAdmin()),
            ]);
    }
}
