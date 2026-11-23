<?php

namespace App\Filament\Admin\Resources\Plkbs\Pages;

use App\Filament\Admin\Resources\Plkbs\PlkbResource;
use App\PlkbService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreatePlkb extends CreateRecord
{
    protected static string $resource = PlkbResource::class;

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(PlkbService::class)->save($data);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())->mapWithKeys(fn (array $messages, string $field): array => ["data.$field" => $messages])->all());
        }
    }
}
