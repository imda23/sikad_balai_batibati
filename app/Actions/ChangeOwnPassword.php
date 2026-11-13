<?php

namespace App\Actions;

use SensitiveParameter;

class ChangeOwnPassword
{
    /** @param array<string, mixed> $input */
    public function handle(#[SensitiveParameter] array $input): void {}
}
