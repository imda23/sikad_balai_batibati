<?php

namespace App\Filament\Admin\Resources\PenugasanKaderWilayahs\Pages;

use App\Filament\Admin\Resources\PenugasanKaderWilayahs\PenugasanKaderWilayahResource;
use App\KaderService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreatePenugasanKaderWilayah extends CreateRecord
{
    protected static string $resource = PenugasanKaderWilayahResource::class;

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(KaderService::class)->assign($data);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())->mapWithKeys(fn (array $messages, string $field): array => ["data.$field" => $messages])->all());
        }
    }
}
