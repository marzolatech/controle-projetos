<?php

namespace App\Console\Commands;

use App\Models\Projeto;
use App\Models\ProjetoAprovador;
use App\Services\AprovacaoEtapas;
use Illuminate\Console\Command;

class LembrarAprovacoes extends Command
{
    protected $signature = 'projetos:lembrar-aprovacoes';

    protected $description = 'Avisa por e-mail quem tem aprovação de fase pendente (na vez ou atrasada)';

    public function handle(): int
    {
        $total = 0;
        $ids = ProjetoAprovador::withoutGlobalScopes()->distinct()->pluck('projeto_id');
        foreach (Projeto::withoutGlobalScopes()->whereIn('id', $ids)->get() as $projeto) {
            $total += AprovacaoEtapas::avisarPendentes($projeto);
        }
        $this->info("Avisos enviados: {$total}");

        return self::SUCCESS;
    }
}
