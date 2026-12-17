<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Item extends Model
{
    use PertenceAEmpresa;

    protected $table = 'itens';

    // Codigo e tipo definem a identidade do item: so na criacao.
    protected $fillable = ['descricao', 'unidade', 'controle', 'fabricante', 'codigo_fabricante', 'observacoes'];

    protected function casts(): array
    {
        return ['perfis' => 'array'];
    }

    public function revisoes(): HasMany
    {
        return $this->hasMany(ItemRevisao::class, 'item_id')->orderBy('id');
    }

    public function revisaoVigente(): HasOne
    {
        return $this->hasOne(ItemRevisao::class, 'item_id')->where('status', 'liberada');
    }

    public function revisaoEmAberto(): ?ItemRevisao
    {
        return $this->revisoes()->whereIn('status', ['rascunho', 'em_revisao'])->first();
    }

    public function projetos(): BelongsToMany
    {
        return $this->belongsToMany(Projeto::class, 'projeto_itens', 'item_id', 'projeto_id')->withPivot('entregavel')->withTimestamps();
    }

    public function nomeDoTipo(): string
    {
        return config('engenharia.tipos_item')[$this->tipo] ?? $this->tipo;
    }

    /** @return list<string> */
    public function perfisValidos(): array
    {
        return array_values(array_filter($this->perfis ?? [], fn ($p) => array_key_exists($p, config('perfis'))));
    }
}
