<?php

namespace App\Console\Commands;

use App\Models\Auditoria;
use Illuminate\Console\Command;

class VerificarAuditoria extends Command
{
    protected $signature = 'app:verificar-auditoria';

    protected $description = 'Confere a integridade da trilha de auditoria (encadeamento de hashes)';

    public function handle(): int
    {
        $resultado = Auditoria::verificarCadeia();

        if ($resultado['ok']) {
            $this->info('Trilha de auditoria íntegra ('.Auditoria::count().' registros).');

            return self::SUCCESS;
        }

        $this->error("Integridade violada a partir do registro {$resultado['falha_em']}.");

        return self::FAILURE;
    }
}
