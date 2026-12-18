<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** "tarefa" so pode comecar depois que "predecessora" terminar (fim-inicio), mais "atraso_dias" de folga. */
class ProjetoTarefaDependencia extends Model
{
    use PertenceAEmpresa;

    protected $table = 'projeto_tarefa_dependencias';

    protected $guarded = [];

    public function tarefa(): BelongsTo
    {
        return $this->belongsTo(ProjetoTarefa::class, 'tarefa_id');
    }

    public function predecessora(): BelongsTo
    {
        return $this->belongsTo(ProjetoTarefa::class, 'predecessora_id');
    }
}
