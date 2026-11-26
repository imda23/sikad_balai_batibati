<?php

namespace App\Filament\Admin\Resources\Plkbs;

use App\Filament\Admin\Resources\Plkbs\Pages\CreatePlkb;
use App\Filament\Admin\Resources\Plkbs\Pages\EditPlkb;
use App\Filament\Admin\Resources\Plkbs\Pages\ListPlkbs;
use App\Models\Plkb;
use App\PlkbService;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PlkbResource extends Resource
{
    protected static ?string $model = Plkb::class;

    protected static ?string $modelLabel = 'PLKB';

    protected static ?string $pluralModelLabel = 'PLKB';

    protected static ?string $recordTitleAttribute = 'nama_lengkap';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Data PLKB';

    protected static ?string $navigationParentItem = 'admin-master-data-plkb';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        $labels = ['nik' => 'NIK', 'nip' => 'NIP (opsional)', 'nama_lengkap' => 'Nama lengkap', 'jenis_kelamin' => 'Jenis kelamin', 'tempat_lahir' => 'Tempat lahir', 'tanggal_lahir' => 'Tanggal lahir', 'alamat' => 'Alamat', 'no_hp' => 'Nomor HP', 'pangkat_golongan' => 'Pangkat/golongan (opsional)', 'jabatan' => 'Jabatan', 'status_kepegawaian' => 'Status kepegawaian', 'pendidikan_terakhir' => 'Pendidikan terakhir (opsional)', 'tanggal_mulai_tugas' => 'Tanggal mulai tugas', 'status_aktif' => 'Aktif'];
        $fields = [];
        foreach (PlkbService::rules() as $name => $rules) {
            $field = match ($name) {
                'tanggal_lahir', 'tanggal_mulai_tugas' => DatePicker::make($name)->maxDate(today())->displayFormat('j F Y')->locale('id'),
                'alamat' => Textarea::make($name),
                'status_aktif' => Toggle::make($name)->default(true)->helperText('Akhiri seluruh penugasan aktif sebelum menonaktifkan PLKB.'),
                default => TextInput::make($name),
            };
            $field->label($labels[$name])->rules($rules)->required(in_array('required', $rules, true));
            if (in_array($name, ['jabatan', 'status_kepegawaian', 'pangkat_golongan', 'pendidikan_terakhir'], true)) {
                $field->helperText('Teks sesuai dokumen sumber; daftar baku menunggu konfirmasi Balai.');
            }
            $fields[] = $field;
        }
        $fields[] = Textarea::make('alasan')->label('Alasan koreksi NIK/NIP')->helperText('Wajib bila NIK atau NIP berubah. Jangan menulis data pribadi pada alasan.')->maxLength(1000);

        return $schema->components([
            Section::make('Data petugas lapangan')->schema($fields)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->heading('Daftar petugas lapangan')->columns([
            TextColumn::make('nama_lengkap')->label('Nama lengkap')->searchable()->sortable(),
            TextColumn::make('nik')->label('NIK')->formatStateUsing(fn (string $state): string => substr($state, 0, 6).'******'.substr($state, -4)),
            TextColumn::make('jabatan')->label('Jabatan')->searchable(),
            TextColumn::make('penugasan_count')->label('Desa binaan aktif'),
            TextColumn::make('status_aktif')->label('Status')->badge()->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')->color(fn (bool $state): string => $state ? 'success' : 'gray'),
        ])->filters([TernaryFilter::make('status_aktif')->label('Status')->trueLabel('Aktif')->falseLabel('Nonaktif')->placeholder('Semua')])
            ->recordActionsColumnLabel('Aksi')->recordActions([EditAction::make()->label('Ubah')])->defaultSort(fn (Builder $query): Builder => $query->orderBy('nama_lengkap')->orderBy('id'))
            ->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)->emptyStateHeading('Belum ada PLKB');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount(['penugasan' => fn (Builder $query): Builder => $query->active()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListPlkbs::route('/'), 'create' => CreatePlkb::route('/create'), 'edit' => EditPlkb::route('/{record}/edit')];
    }
}
