<?php

namespace App\Filament\Admin\Resources\KelompokKegiatans\Pages;

use App\Filament\Admin\Resources\KelompokKegiatans\KelompokKegiatanResource;
use App\PoktanService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditKelompokKegiatan extends EditRecord
{
    protected static string $resource = KelompokKegiatanResource::class;

    /** @param array<string, mixed> $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(PoktanService::class)->save($data, static::getResource()::KIND, $record->getKey());
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())->mapWithKeys(fn (array $messages, string $field): array => ["data.$field" => $messages])->all());
        }
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->label('Hapus')->using(function (Model $record): bool {
            app(PoktanService::class)->delete($record->getKey());

            return true;
        })];
    }
}
