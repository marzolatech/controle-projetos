<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Projeto extends Model
{
    use PertenceAEmpresa;

    public const FASE_MAXIMA = 7;

    protected $table = 'projetos';

    protected $fillable = ['nome', 'descricao', 'inicio_previsto', 'fim_previsto'];

    protected function casts(): array
    {
        return ['inicio_previsto' => 'date', 'fim_previsto' => 'date'];
    }

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsavel_id');
    }

    public function itens(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'projeto_itens', 'projeto_id', 'item_id')->withPivot('entregavel')->withTimestamps();
    }

    /** Subprojetos exigidos por este projeto. */
    public function vinculos(): HasMany
    {
        return $this->hasMany(ProjetoVinculo::class, 'projeto_id')->orderBy('para_fase_pai');
    }

    /** Projetos que exigem este como subprojeto. */
    public function vinculadoA(): HasMany
    {
        return $this->hasMany(ProjetoVinculo::class, 'subprojeto_id');
    }

    public function portoes(): HasMany
    {
        return $this->hasMany(ProjetoPortao::class, 'projeto_id')->orderByDesc('id');
    }

    public function nomeDaFase(?int $fase = null): string
    {
        return config('engenharia.fases')[$fase ?? $this->fase_atual] ?? '-';
    }
}
