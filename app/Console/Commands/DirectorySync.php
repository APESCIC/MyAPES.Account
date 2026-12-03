<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class DirectorySync extends Command
{
    protected $signature = 'myapes:directory-sync
        {--source=manual : Ignored. Catalogue sync was retired in v0.86.0.}';

    protected $description = 'Retired in v0.86.0. Past directory sync runs stay in history; membership is applied on Staff sign-in.';

    public function handle(): int
    {
        $this->components->info(
            'Directory catalogue sync is retired. Past runs stay in history; membership is applied on Staff sign-in.',
        );

        return self::SUCCESS;
    }
}
