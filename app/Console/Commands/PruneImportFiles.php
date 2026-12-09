<?php

namespace App\Console\Commands;

use App\Services\Import\ImportService;
use Illuminate\Console\Command;

class PruneImportFiles extends Command
{
    protected $signature = 'imports:prune';

    protected $description = 'Remove arquivos temporários de importação vencidos';

    public function handle(ImportService $import): int
    {
        $this->info("{$import->prune()} arquivo(s) removido(s).");

        return self::SUCCESS;
    }
}
