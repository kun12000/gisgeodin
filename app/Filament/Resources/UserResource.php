<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Filament\Resources\UserResource\RelationManagers\LayersRelationManager;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;
use Spatie\Permission\Models\Role;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'User Management';

    protected static ?string $navigationLabel = 'User';

    protected static ?string $modelLabel = 'User';

    protected static ?string $pluralModelLabel = 'User';

    protected static ?int $navigationSort = 1;

    // ---------------------------------------------------------------
    // FORM
    // ---------------------------------------------------------------
    public static function form(Form $form): Form
    {
        return $form->schema([

            // ----------------------------------------------------------
            // Section: Foto & Identitas Utama
            // ----------------------------------------------------------
            Forms\Components\Section::make('Identitas Pengguna')
                ->description('Informasi dasar akun pengguna.')
                ->icon('heroicon-o-user-circle')
                ->columns(3)
                ->schema([

                    // Avatar (full width di kolom ke-1, span 1)
                    Forms\Components\FileUpload::make('avatar')
                        ->label('Foto Profil')
                        ->image()
                        ->avatar()
                        ->imageEditor()
                        ->circleCropper()
                        ->directory('avatars')
                        ->visibility('public')
                        ->maxSize(2048)
                        ->columnSpan(1),

                    // Grid detail identitas (span 2 kolom)
                    Forms\Components\Group::make()
                        ->columnSpan(2)
                        ->columns(2)
                        ->schema([
                            Forms\Components\TextInput::make('name')
                                ->label('Nama Lengkap')
                                ->required()
                                ->maxLength(100)
                                ->placeholder('John Doe')
                                ->columnSpanFull(),

                            Forms\Components\TextInput::make('email')
                                ->label('Email')
                                ->email()
                                ->required()
                                ->unique(User::class, 'email', ignoreRecord: true)
                                ->maxLength(150)
                                ->placeholder('john@example.com'),

                            Forms\Components\TextInput::make('phone')
                                ->label('No. Telepon')
                                ->tel()
                                ->maxLength(20)
                                ->placeholder('+62 812 3456 7890'),

                            Forms\Components\TextInput::make('organization')
                                ->label('Instansi / Organisasi')
                                ->maxLength(150)
                                ->placeholder('Dinas Pekerjaan Umum'),

                            Forms\Components\TextInput::make('position')
                                ->label('Jabatan')
                                ->maxLength(100)
                                ->placeholder('Analis GIS'),
                        ]),
                ]),

            // ----------------------------------------------------------
            // Section: Akses & Keamanan
            // ----------------------------------------------------------
            Forms\Components\Section::make('Akses & Keamanan')
                ->description('Atur role, status akun, dan password pengguna.')
                ->icon('heroicon-o-shield-check')
                ->columns(2)
                ->schema([

                    Forms\Components\Select::make('roles')
                        ->label('Role')
                        ->relationship('roles', 'name')
                        ->options(Role::query()->pluck('name', 'id'))
                        ->disabled(fn () => !auth()->user()->hasRole('super_admin'))
                        ->searchable()
                        ->preload()
                        ->required()
                        ->native(false)
                        ->placeholder('Pilih role...')
                        ->helperText('Role menentukan hak akses pengguna di dalam sistem.'),

                    Forms\Components\Select::make('status')
                        ->label('Status Akun')
                        ->options([
                            'active'    => 'Aktif',
                            'inactive'  => 'Tidak Aktif',
                            'suspended' => 'Ditangguhkan',
                        ])
                        ->default('active')
                        ->disabled(fn () => !auth()->user()->hasRole('super_admin'))
                        ->required()
                        ->native(false),

                    // Password — hanya wajib saat create, opsional saat edit
                    Forms\Components\TextInput::make('password')
                        ->label('Password')
                        ->password()
                        ->revealable()
                        ->dehydrateStateUsing(fn($state) => filled($state) ? Hash::make($state) : null)
                        ->dehydrated(fn($state) => filled($state))
                        ->required(fn(string $operation) => $operation === 'create')
                        ->minLength(8)
                        ->confirmed()
                        ->placeholder(fn(string $operation) => $operation === 'edit' ? 'Kosongkan jika tidak diubah' : 'Min. 8 karakter'),

                    Forms\Components\TextInput::make('password_confirmation')
                        ->label('Konfirmasi Password')
                        ->password()
                        ->revealable()
                        ->dehydrated(false)
                        ->required(fn(string $operation) => $operation === 'create')
                        ->placeholder('Ulangi password'),
                ]),

            // ----------------------------------------------------------
            // Section: Info Login (readonly, hanya di edit)
            // ----------------------------------------------------------
            Forms\Components\Section::make('Informasi Login Terakhir')
                ->description('Data ini diisi otomatis oleh sistem.')
                ->icon('heroicon-o-clock')
                ->columns(3)
                ->collapsed()
                ->visibleOn('edit')
                ->schema([
                    Forms\Components\Placeholder::make('last_login_at')
                        ->label('Login Terakhir')
                        ->content(fn(User $record) => $record->last_login_at
                            ? $record->last_login_at->diffForHumans() . ' (' . $record->last_login_at->format('d M Y, H:i') . ')'
                            : new HtmlString('<span class="text-gray-400 italic">Belum pernah login</span>')),

                    Forms\Components\Placeholder::make('last_login_ip')
                        ->label('IP Terakhir')
                        ->content(fn(User $record) => $record->last_login_ip
                            ?? new HtmlString('<span class="text-gray-400 italic">-</span>')),

                    Forms\Components\Placeholder::make('email_verified_at')
                        ->label('Email Terverifikasi')
                        ->content(fn(User $record) => $record->email_verified_at
                            ? $record->email_verified_at->format('d M Y, H:i')
                            : new HtmlString('<span class="text-red-500 italic">Belum terverifikasi</span>')),

                    Forms\Components\Placeholder::make('created_at')
                        ->label('Dibuat')
                        ->content(fn(User $record) => $record->created_at->format('d M Y, H:i')),

                    Forms\Components\Placeholder::make('updated_at')
                        ->label('Diperbarui')
                        ->content(fn(User $record) => $record->updated_at->format('d M Y, H:i')),
                ]),
        ]);
    }

    // ---------------------------------------------------------------
    // TABLE
    // ---------------------------------------------------------------
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // Avatar + Nama + Email
                Tables\Columns\ImageColumn::make('avatar')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn(User $record) => 'https://ui-avatars.com/api/?name=' . urlencode($record->name) . '&background=0f172a&color=fff&size=64')
                    ->size(40),

                Tables\Columns\TextColumn::make('name')
                    ->label('Pengguna')
                    ->description(fn(User $record) => $record->email)
                    ->searchable(['name', 'email'])
                    ->sortable()
                    ->weight('semibold'),

                Tables\Columns\TextColumn::make('roles.name')
                    ->label('Role')
                    ->badge()
                    ->color(fn(string $state) => match ($state) {
                        'super_admin' => 'danger',
                        'admin'       => 'warning',
                        'viewer'      => 'info',
                        default       => 'gray',
                    })
                    ->formatStateUsing(fn(string $state) => match ($state) {
                        'super_admin' => 'Super Admin',
                        'admin'       => 'Admin',
                        'viewer'      => 'Viewer',
                        default       => ucfirst($state),
                    }),

                Tables\Columns\TextColumn::make('organization')
                    ->label('Instansi')
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('position')
                    ->label('Jabatan')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('phone')
                    ->label('Telepon')
                    ->placeholder('-')
                    ->icon('heroicon-m-phone')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'success' => 'active',
                        'gray'    => 'inactive',
                        'danger'  => 'suspended',
                    ])
                    ->formatStateUsing(fn(string $state) => match ($state) {
                        'active'    => 'Aktif',
                        'inactive'  => 'Tidak Aktif',
                        'suspended' => 'Ditangguhkan',
                        default     => $state,
                    }),

                Tables\Columns\TextColumn::make('last_login_at')
                    ->label('Login Terakhir')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('Belum pernah')
                    ->sortable()
                    ->since()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Bergabung')
                    ->date('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('roles')
                    ->label('Role')
                    ->relationship('roles', 'name')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'active'    => 'Aktif',
                        'inactive'  => 'Tidak Aktif',
                        'suspended' => 'Ditangguhkan',
                    ]),

                Tables\Filters\Filter::make('unverified')
                    ->label('Email Belum Terverifikasi')
                    ->query(fn(Builder $query) => $query->whereNull('email_verified_at')),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),

                    // Suspend / Aktifkan toggle
                    Tables\Actions\Action::make('toggleStatus')
                        ->label(fn(User $record) => $record->status === 'active' ? 'Tangguhkan' : 'Aktifkan')
                        ->icon(fn(User $record) => $record->status === 'active' ? 'heroicon-o-no-symbol' : 'heroicon-o-check-circle')
                        ->color(fn(User $record) => $record->status === 'active' ? 'danger' : 'success')
                        ->visible(fn () => auth()->user()->hasRole('super_admin'))
                        ->requiresConfirmation()
                        ->action(function (User $record) {
                            $record->update([
                                'status' => $record->status === 'active' ? 'suspended' : 'active',
                            ]);
                            Notification::make()
                                ->title('Status akun diperbarui.')
                                ->success()
                                ->send();
                        }),

                    // Reset password ke default
                    Tables\Actions\Action::make('resetPassword')
                        ->label('Reset Password')
                        ->icon('heroicon-o-key')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalDescription('Password akan direset ke "password". Pengguna wajib menggantinya setelah login.')
                        ->visible(fn () => auth()->user()->hasRole('super_admin')) // Hanya muncul untuk super admin
                        ->action(function (User $record) {
                            $record->update(['password' => Hash::make('password')]);
                            Notification::make()
                                ->title('Password berhasil direset ke "password".')
                                ->warning()
                                ->send();
                        }),

                    Tables\Actions\DeleteAction::make()
                        ->hidden(fn(User $record) => $record->id === auth()->id()),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function ($records) {
                            $records->each(function ($record) {
                                // Tidak bisa hapus diri sendiri via bulk action
                                if ($record->id !== auth()->id()) {
                                    $record->delete();
                                }
                            });
                        }),

                    Tables\Actions\BulkAction::make('suspendSelected')
                        ->label('Tangguhkan Terpilih')
                        ->icon('heroicon-o-no-symbol')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn($records) => $records->each->update(['status' => 'suspended']))
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\BulkAction::make('activateSelected')
                        ->label('Aktifkan Terpilih')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(fn($records) => $records->each->update(['status' => 'active']))
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateIcon('heroicon-o-users')
            ->emptyStateHeading('Belum ada pengguna')
            ->emptyStateDescription('Tambahkan pengguna pertama dengan klik tombol di atas.');
    }

    public static function getRelations(): array
    {
        return [
       LayersRelationManager::class,
    ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'view'   => Pages\ViewUser::route('/{record}'),
            'edit'   => Pages\EditUser::route('/{record}/edit'),
        ];
    }

 public static function getEloquentQuery(): Builder
{
    $query = parent::getEloquentQuery();

    // Jika user yang login BUKAN super_admin, batasi hanya melihat dirinya sendiri
    if (!auth()->user()->hasRole('super_admin')) {
        $query->where('id', auth()->id());
    }

    return $query;
}
}