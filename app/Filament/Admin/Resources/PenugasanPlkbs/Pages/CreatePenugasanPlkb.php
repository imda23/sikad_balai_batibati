<?php

namespace App\Filament\Admin\Resources\PenugasanPlkbs\Pages;

use App\Filament\Admin\Resources\PenugasanPlkbs\PenugasanPlkbResource;
use App\PlkbService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreatePenugasanPlkb extends CreateRecord
{
    protected static string $resource = PenugasanPlkbResource::class;

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(PlkbService::class)->assign($data);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())->mapWithKeys(fn (array $messages, string $field): array => ["data.$field" => $messages])->all());
        }
    }
}
