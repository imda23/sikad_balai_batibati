<?php

namespace App\Filament\Admin\Resources\Rws\Pages;

use App\Filament\Admin\Resources\Rws\RwResource;
use App\LocalAreaService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateRw extends CreateRecord
{
    protected static string $resource = RwResource::class;

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(LocalAreaService::class)->saveRw($data);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())->mapWithKeys(fn (array $messages, string $field): array => ["data.$field" => $messages])->all());
        }
    }
}
