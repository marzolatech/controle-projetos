<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tarefa de uma fase do projeto (cartao do quadro Kanban e barra do Gantt). */
class ProjetoTarefa extends Model
{
    use PertenceAEmpresa;

    protected $table = 'projeto_tarefas';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['inicio' => 'date', 'fim' => 'date', 'base_inicio' => 'date', 'base_fim' => 'date'];
    }

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class, 'projeto_id');
    }

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsavel_id');
    }

    public function atrasada(): bool
    {
        return $this->status !== 'concluida' && $this->fim !== null && $this->fim->isBefore(today());
    }
}
