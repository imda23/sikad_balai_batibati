<?php

namespace App\Filament\Admin\Resources\Kaders\Pages;

use App\Filament\Admin\Resources\Kaders\KaderResource;
use App\KaderService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateKader extends CreateRecord
{
    protected static string $resource = KaderResource::class;

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(KaderService::class)->save($data, deriveDomicile: true);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())->mapWithKeys(fn (array $messages, string $field): array => ["data.$field" => $messages])->all());
        }
    }
}
