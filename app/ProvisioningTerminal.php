<?php

namespace App;

use RuntimeException;
use Throwable;

class ProvisioningTerminal
{
    public function isInteractive(): bool
    {
        return defined('STDIN') && defined('STDOUT') && is_resource(STDIN) && is_resource(STDOUT)
            && stream_isatty(STDIN) && stream_isatty(STDOUT);
    }

    public function present(InitialAdminCredentials $credentials): void
    {
        try {
            if (! $this->isInteractive()) {
                throw new RuntimeException('Interactive terminal unavailable.');
            }
            $remaining = 'Password sementara: '.$credentials->consumeTemporaryPassword().PHP_EOL;
            while ($remaining !== '') {
                $written = @fwrite(STDOUT, $remaining);
                if ($written === false || $written === 0) {
                    throw new RuntimeException('Credential output failed.');
                }
                $remaining = substr($remaining, $written);
            }
        } catch (Throwable) {
            throw new RuntimeException('Credential handoff was not completed.');
        }
    }
}
