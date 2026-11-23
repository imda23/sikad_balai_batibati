<?php

namespace App;

use Illuminate\Support\Facades\Validator;

final class Username
{
    public static function normalize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return strtolower(preg_replace('/\A[\s\p{Z}]+|[\s\p{Z}]+\z/u', '', $value) ?? $value);
    }

    public static function validated(mixed $value): string
    {
        return Validator::make(['username' => self::normalize($value)], [
            'username' => self::rules(),
        ])->validate()['username'];
    }

    /** @return list<string> */
    public static function rules(): array
    {
        return ['bail', 'required', 'string', 'min:3', 'max:30', 'regex:/\A[a-z0-9._-]+\z/'];
    }
}
