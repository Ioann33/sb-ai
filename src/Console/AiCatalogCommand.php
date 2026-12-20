<?php

namespace SecondBrain\AI\Console;

use Illuminate\Console\Command;
use SecondBrain\AI\Services\AiCatalogSync;

class AiCatalogCommand extends Command
{
    protected $signature = 'ai:catalog';

    protected $description = 'Write the keys, model groups and models of config ai.catalog to the database';

    public function handle(AiCatalogSync $catalog): int
    {
        $catalog->sync((array) config('ai.catalog', []));
        $this->info('AI catalog synced.');

        return self::SUCCESS;
    }
}
