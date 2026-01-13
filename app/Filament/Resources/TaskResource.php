<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TaskResource\Pages;
use App\Filament\Resources\TaskResource\RelationManagers;
use App\Filament\Resources\TaskResource\RelationManagers\CommentsRelationManager;
use App\Models\Task;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TaskResource extends Resource
{
    protected static ?string $model = Task::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Card::make()->schema([
                    Forms\Components\TextInput::make('title')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\RichEditor::make('description')
                        ->required()
                        ->columnSpanFull(),
                    Forms\Components\Select::make('status_id')
                        ->label('Status')
                        ->relationship('status', 'name')
                        ->required()
                        ->native(false)
                        ->live() // Penting: Agar perubahan status langsung mentrigger field lain (finish_date)
                        ->options(function () {
                            $user = auth()->user();
                            $query = \App\Models\Status::query();

                            if ($user->isAdmin()) {
                                // Admin bisa melihat semua status
                                return $query->pluck('name', 'id');
                            }

                            // Developer hanya bisa pilih 'In Progress' dan 'Completed'
                            return $query->whereIn('name', ['In Progress', 'Completed'])
                                ->pluck('name', 'id');
                        })
                        ->afterStateUpdated(function ($state, Forms\Set $set) {
                            // Logika Bonus: Auto-set finish_date jika status adalah 'Completed'
                            $status = \App\Models\Status::find($state);

                            if ($status && $status->name === 'Completed') {
                                $set('finish_date', now()->format('Y-m-d'));
                            } else {
                                $set('finish_date', null);
                            }
                        })
                        ->rules([
                            function () {
                                return function (string $attribute, $value, \Closure $fail) {
                                    $user = auth()->user();
                                    $status = \App\Models\Status::find($value);

                                    if ($user->isDeveloper() && $status && !in_array($status->name, ['In Progress', 'Completed'])) {
                                        $fail("Developer hanya diperbolehkan mengubah status ke In Progress atau Completed.");
                                    }
                                };
                            },
                        ]),

                    Forms\Components\DatePicker::make('finish_date')
                        ->readonly() // Mencegah user edit manual
                        ->dehydrated() // Memastikan nilai tetap dikirim ke database saat save
                        ->helperText('Otomatis terisi saat status "Completed"'),
                    Forms\Components\Select::make('severity_id')
                        ->relationship('severity', 'name')
                        ->required()
                        ->native(false),

                    // Hanya Admin yang bisa menunjuk Developer
                    Forms\Components\Select::make('developer_id')
                        ->relationship('developer', 'name', fn($query) => $query->where('role', 'developer'))
                        ->visible(fn() => auth()->user()->isAdmin())
                        ->searchable(),

                    Forms\Components\Grid::make(3)->schema([
                        Forms\Components\DatePicker::make('start_date')->required(),
                        Forms\Components\DatePicker::make('due_date')->required(),
                        Forms\Components\DatePicker::make('finish_date')
                            ->disabled() // Hanya diisi otomatis oleh sistem nanti
                            ->placeholder('Auto-set on Completed'),
                    ]),

                    // Hidden field untuk menyimpan siapa yang membuat task
                    Forms\Components\Hidden::make('created_by')
                        ->default(auth()->id()),
                ])->columns(2)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                // Jika bukan admin, hanya tampilkan task yang di-assign ke dia
                if (!auth()->user()->isAdmin()) {
                    $query->where('developer_id', auth()->id());
                }
            })
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->sortable(),

                // Badge Status dengan warna (Bonus UX)
                Tables\Columns\TextColumn::make('status.name')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'Waiting' => 'gray',
                        'In Progress' => 'warning',
                        'Completed' => 'success',
                        'Closed' => 'danger',
                        default => 'primary',
                    }),

                // Badge Severity dengan warna dari database (Poin Opsi)
                Tables\Columns\TextColumn::make('severity.name')
                    ->badge()
                    ->color(fn($record) => $record->severity->color ?? 'primary'),

                Tables\Columns\TextColumn::make('developer.name')
                    ->label('Assigned To')
                    ->visible(fn() => auth()->user()->isAdmin()),

                Tables\Columns\TextColumn::make('due_date')->date()->sortable(),
            ])
            ->filters([
                // Bonus: Multi-filter sesuai permintaan assessment
                Tables\Filters\SelectFilter::make('status')->relationship('status', 'name'),
                Tables\Filters\SelectFilter::make('severity')->relationship('severity', 'name'),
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
            CommentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTasks::route('/'),
            'create' => Pages\CreateTask::route('/create'),
            'edit' => Pages\EditTask::route('/{record}/edit'),
        ];
    }
}
