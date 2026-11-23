<?php

namespace App\Filament\Admin\Resources\KelompokKegiatans\Pages;

use App\Filament\Admin\Resources\KelompokKegiatans\KelompokKegiatanResource;
use App\PoktanService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateKelompokKegiatan extends CreateRecord
{
    protected static string $resource = KelompokKegiatanResource::class;

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(PoktanService::class)->save($data, static::getResource()::KIND);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())->mapWithKeys(fn (array $messages, string $field): array => ["data.$field" => $messages])->all());
        }
    }
}
