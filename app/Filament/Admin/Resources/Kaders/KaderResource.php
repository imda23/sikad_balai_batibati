<?php

namespace App\Filament\Admin\Resources\Kaders;

use App\Filament\Admin\Resources\Kaders\Pages\CreateKader;
use App\Filament\Admin\Resources\Kaders\Pages\EditKader;
use App\Filament\Admin\Resources\Kaders\Pages\ListKaders;
use App\Filament\Admin\Resources\Kaders\Pages\ViewKader;
use App\Filament\Admin\Resources\PenugasanKaderWilayahs\PenugasanKaderWilayahResource;
use App\KaderService;
use App\Models\Kader;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class KaderResource extends Resource
{
    protected static ?string $model = Kader::class;

    protected static ?string $modelLabel = 'Kader';

    protected static ?string $pluralModelLabel = 'Kader';

    protected static ?string $recordTitleAttribute = 'nama_lengkap';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationParentItem = 'admin-master-data-kader';

    protected static ?string $navigationLabel = 'Data Kader';

    /** @return array<string, string> */
    private static function labels(): array
    {
        return ['nik' => 'NIK', 'nama_lengkap' => 'Nama lengkap', 'jenis_kelamin' => 'Jenis kelamin', 'tempat_lahir' => 'Tempat lahir (opsional)', 'tanggal_lahir' => 'Tanggal lahir', 'no_telepon' => 'Nomor telepon (opsional)', 'provinsi_domisili_kode' => 'Provinsi domisili', 'kabupaten_kota_domisili_kode' => 'Kabupaten/Kota domisili', 'kecamatan_domisili_kode' => 'Kecamatan domisili', 'desa_kelurahan_domisili_kode' => 'Desa/Kelurahan domisili', 'rw_domisili' => 'RW domisili (opsional)', 'rt_domisili' => 'RT domisili (opsional)', 'alamat_lengkap_tambahan' => 'Alamat tambahan (opsional)'];
    }

    public static function form(Schema $schema): Schema
    {
        $fields = [];
        $levels = [
            'provinsi_domisili_kode' => ['provinsiDomisili', null, null],
            'kabupaten_kota_domisili_kode' => ['kabupatenKotaDomisili', 'provinsi_kode', 'provinsi_domisili_kode'],
            'kecamatan_domisili_kode' => ['kecamatanDomisili', 'kabupaten_kota_kode', 'kabupaten_kota_domisili_kode'],
            'desa_kelurahan_domisili_kode' => ['desaKelurahanDomisili', 'kecamatan_kode', 'kecamatan_domisili_kode'],
        ];
        foreach (KaderService::rules() as $name => $rules) {
            if (isset($levels[$name])) {
                [$relation, $parentColumn, $parentField] = $levels[$name];
                $children = array_slice(array_keys($levels), array_search($name, array_keys($levels), true) + 1);
                $field = Select::make($name)->relationship($relation, 'nama', function (Builder $query, Get $get) use ($parentColumn, $parentField): Builder {
                    return $parentColumn === null ? $query : $query->where($parentColumn, $get($parentField) ?? '');
                })->searchable(['nama', 'kode'])->optionsLimit(50)->live()
                    ->afterStateUpdated(function (Set $set) use ($children): void {
                        foreach ($children as $child) {
                            $set($child, null);
                        }
                    });
            } else {
                $field = match ($name) {
                    'jenis_kelamin' => Select::make($name)->options(['Laki-laki' => 'Laki-laki', 'Perempuan' => 'Perempuan']),
                    'tanggal_lahir' => DatePicker::make($name)->maxDate(today())->displayFormat('j F Y')->locale('id'),
                    'alamat_lengkap_tambahan' => Textarea::make($name),
                    default => TextInput::make($name),
                };
            }
            $fields[] = $field->label(self::labels()[$name])->rules($rules)->required(in_array('required', $rules, true));
        }
        $fields[] = Textarea::make('alasan')->label('Alasan koreksi NIK')->helperText('Wajib bila NIK berubah. Jangan menulis data pribadi.')->maxLength(1000);

        return $schema->components($fields);
    }

    public static function infolist(Schema $schema): Schema
    {
        $fields = [];
        $relations = ['provinsi_domisili_kode' => 'provinsiDomisili.nama', 'kabupaten_kota_domisili_kode' => 'kabupatenKotaDomisili.nama', 'kecamatan_domisili_kode' => 'kecamatanDomisili.nama', 'desa_kelurahan_domisili_kode' => 'desaKelurahanDomisili.nama'];
        foreach (self::labels() as $name => $label) {
            $entry = TextEntry::make($relations[$name] ?? $name)->label($label)->placeholder('—');
            if ($name === 'tanggal_lahir') {
                $entry->formatStateUsing(fn (mixed $state): string => CarbonImmutable::parse($state)->locale('id')->translatedFormat('j F Y'));
            }
            $fields[] = $entry;
        }

        return $schema->components($fields);
    }

    public static function table(Table $table): Table
    {
        return $table->heading('Identitas Kader')->searchPlaceholder('Cari nama atau domisili')->stackedOnMobile()->columns([
            TextColumn::make('nama_lengkap')->label('Nama lengkap')->searchable()->sortable(),
            TextColumn::make('nik')->label('NIK')->formatStateUsing(fn (string $state): string => substr($state, 0, 6).'******'.substr($state, -4)),
            TextColumn::make('desaKelurahanDomisili.nama')->label('Desa/Kelurahan domisili')->searchable(),
            TextColumn::make('penugasan_wilayah_count')->label('Tugas Wilayah aktif'),
        ])->filters([
            SelectFilter::make('desa_kelurahan_domisili_kode')->label('Domisili')->relationship('desaKelurahanDomisili', 'nama')->searchable(),
        ])->recordActionsColumnLabel('Aksi')->recordActions([
            ViewAction::make()->label('Lihat detail'), EditAction::make()->label('Ubah'),
            Action::make('history')->label('Riwayat Wilayah')->url(fn (Kader $record): string => PenugasanKaderWilayahResource::getUrl('index', ['filters' => ['kader_id' => ['value' => $record->id]]])),
        ])->defaultSort(fn (Builder $query): Builder => $query->orderBy('nama_lengkap')->orderBy('id'))
            ->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)->emptyStateHeading('Belum ada Kader');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['desaKelurahanDomisili'])->withCount(['penugasanWilayah' => fn (Builder $query): Builder => $query->active()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListKaders::route('/'), 'create' => CreateKader::route('/create'), 'view' => ViewKader::route('/{record}'), 'edit' => EditKader::route('/{record}/edit')];
    }
}
