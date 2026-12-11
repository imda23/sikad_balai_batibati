<?php

namespace App\Filament\Admin\Pages;

use App\AccountAuthorization;
use App\KaderAccounts;
use App\Models\Kader;
use App\Models\User;
use App\Username;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class AkunKader extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Manajemen Akun';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 50;

    protected string $view = 'filament.admin.pages.akun-kader';

    public static function canAccess(): bool
    {
        return config('balai.kader_panel_enabled') === true && AccountAuthorization::isAdmin(auth('web')->user());
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createKaderAccount')->label('Buat akun Kader')->authorize(static::canAccess(...))
                ->schema([
                    Select::make('kader_id')->label('Kader')->required()->rule('integer')->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => ! static::canAccess() ? [] : Kader::query()->whereDoesntHave('user')
                            ->whereLike('nama_lengkap', '%'.$search.'%')->orderBy('nama_lengkap')->limit(50)->pluck('nama_lengkap', 'id')->all())
                        ->getOptionLabelUsing(fn (mixed $value): ?string => ! static::canAccess() || ! is_numeric($value) ? null : Kader::query()->whereDoesntHave('user')->find($value)?->nama_lengkap),
                    $this->usernameField(),
                ])
                ->action(function (array $data, KaderAccounts $accounts, Schema $schema): void {
                    $password = $this->validateAction($schema, fn (): string => $accounts->create((int) $data['kader_id'], $data['username']));
                    $this->dispatch('kader-password-issued', username: Username::normalize($data['username']), password: $password);
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table->heading('Akun Kader')->query(fn () => User::query()->where('role', 'kader')->whereHas('kader')
            ->when(! static::canAccess(), fn ($query) => $query->whereRaw('1 = 0'))->with('kader'))
            ->columns([
                TextColumn::make('kader.nama_lengkap')->label('Nama Kader')->searchable(),
                TextColumn::make('username')->label('Username')->searchable()->sortable(),
                TextColumn::make('status_aktif')->label('Status akun')->state(fn (User $record): string => $record->status_aktif ? 'Aktif' : 'Nonaktif')->badge(),
            ])
            ->defaultSort('username')
            ->recordActionsColumnLabel('Aksi')->recordActions([ActionGroup::make([
                Action::make('rename')->label('Ubah nama pengguna')->authorize(static::canAccess(...))
                    ->fillForm(fn (User $record): array => ['username' => $record->username])
                    ->schema([$this->usernameField(), $this->reasonField()])
                    ->action(function (User $record, array $data, KaderAccounts $accounts, Schema $schema): void {
                        $this->validateAction($schema, fn () => $accounts->rename($record->id, $data['username'], $data['reason']));
                        Notification::make()->success()->title('Username diperbarui')->send();
                    }),
                Action::make('resetPassword')->label('Atur ulang kata sandi')->color('warning')->authorize(static::canAccess(...))
                    ->modalDescription('Kader perlu masuk kembali dengan password sementara, lalu menggantinya.')
                    ->schema([$this->reasonField()])
                    ->action(function (User $record, array $data, KaderAccounts $accounts, Schema $schema): void {
                        $password = $this->validateAction($schema, fn (): string => $accounts->reset($record->id, $data['reason']));
                        $this->dispatch('kader-password-issued', username: $record->username, password: $password);
                    }),
                $this->statusAction(true),
                $this->statusAction(false),
            ])->label('Aksi lainnya')->tooltip('Aksi lainnya')])
            ->emptyStateHeading('Belum ada akun Kader');
    }

    private function statusAction(bool $active): Action
    {
        return Action::make($active ? 'activate' : 'deactivate')
            ->label($active ? 'Aktifkan akun' : 'Nonaktifkan akun')
            ->color($active ? 'primary' : 'danger')
            ->authorize(static::canAccess(...))
            ->visible(fn (User $record): bool => $record->status_aktif !== $active)
            ->modalDescription($active ? 'Kader dapat masuk kembali dengan kredensial yang berlaku.' : 'Akses dan sesi Kader dicabut. Riwayat penugasan tetap tersimpan.')
            ->schema([$this->reasonField()])
            ->action(function (User $record, array $data, KaderAccounts $accounts, Schema $schema) use ($active): void {
                $this->validateAction($schema, fn () => $accounts->setActive($record->id, $active, $data['reason']));
                Notification::make()->success()->title($active ? 'Akun diaktifkan' : 'Akun dinonaktifkan')->send();
            });
    }

    private function validateAction(Schema $schema, Closure $operation): mixed
    {
        try {
            return $operation();
        } catch (ValidationException $exception) {
            $path = $schema->getStatePath();

            throw ValidationException::withMessages(collect($exception->errors())
                ->mapWithKeys(fn (array $messages, string $field): array => [$path.'.'.$field => $messages])->all());
        }
    }

    private function usernameField(): TextInput
    {
        return TextInput::make('username')->label('Username')->required()
            ->mutateStateForValidationUsing(fn (mixed $state): mixed => Username::normalize($state))
            ->rules(Username::rules())
            ->helperText('3–30 karakter. Gunakan huruf a–z, angka, titik, garis bawah, atau tanda hubung.');
    }

    private function reasonField(): Textarea
    {
        return Textarea::make('reason')->label('Alasan')->required()->maxLength(500);
    }
}
