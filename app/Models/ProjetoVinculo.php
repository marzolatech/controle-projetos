<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Subprojeto exigido por um projeto: o pai so entra na fase "para_fase_pai"
 * quando o subprojeto ja chegou a "fase_exigida". Um subprojeto pode servir a varios pais.
 */
class ProjetoVinculo extends Model
{
    use PertenceAEmpresa;

    protected $table = 'projeto_vinculos';

    protected $guarded = [];

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class, 'projeto_id');
    }

    public function subprojeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class, 'subprojeto_id');
    }

    public function atendido(): bool
    {
        return $this->subprojeto->fase_atual >= $this->fase_exigida;
    }
}
