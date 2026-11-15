<?php

namespace App\Filament\Admin\Resources\Rts\Pages;

use App\Filament\Admin\Resources\Rts\RtResource;
use App\LocalAreaService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateRt extends CreateRecord
{
    protected static string $resource = RtResource::class;

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(LocalAreaService::class)->saveRt($data);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())->mapWithKeys(fn (array $messages, string $field): array => ["data.$field" => $messages])->all());
        }
    }
}
