<?php

namespace App;

use Closure;
use Illuminate\Support\Facades\DB;
use LogicException;

class LocalAreaTransaction
{
    public function run(Closure $operation): mixed
    {
        $root = DB::connection();
        if ($root->getDriverName() !== 'mysql' || $root->transactionLevel() !== 0 || $root->getPdo()->inTransaction()) {
            throw new LogicException('Local area mutation requires a top-level MySQL transaction.');
        }
        $alias = 'local_area_'.bin2hex(random_bytes(8));
        $configuration = array_replace($root->getConfig(), ['name' => $alias]);
        $pinned = new PinnedMySqlConnection($root->getPdo(), $root->getDatabaseName(), $root->getTablePrefix(), $configuration);
        config(['database.connections.'.$alias => $configuration]);
        DB::extend($alias, static fn (): PinnedMySqlConnection => $pinned);
        try {
            return DB::connection($alias)->transaction(fn (): mixed => $operation($alias), 3);
        } finally {
            if ($pinned->transactionLevel() > 0) {
                $pinned->rollBack(0);
            }
            $pinned->closeForCleanup();
            DB::purge($alias);
            DB::forgetExtension($alias);
            $connections = config('database.connections');
            unset($connections[$alias]);
            config(['database.connections' => $connections]);
        }
    }
}
