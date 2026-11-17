<?php

namespace App\Filament\Admin\Resources\KeanggotaanPoktans\Pages;

use App\Filament\Admin\Resources\KeanggotaanPoktans\KeanggotaanPoktanResource;
use App\PoktanService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateKeanggotaanPoktan extends CreateRecord
{
    protected static string $resource = KeanggotaanPoktanResource::class;

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(PoktanService::class)->assign($data);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())->mapWithKeys(fn (array $messages, string $field): array => ["data.$field" => $messages])->all());
        }
    }
}
