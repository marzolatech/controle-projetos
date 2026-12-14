<?php

namespace App\Models;

use App\Support\Permissoes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cargo extends Model
{
    protected $table = 'cargos';

    protected $fillable = ['nome', 'descricao'];

    protected function casts(): array
    {
        return ['administrador' => 'boolean', 'sistema' => 'boolean', 'permissoes' => 'array'];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function convites(): HasMany
    {
        return $this->hasMany(Convite::class);
    }

    public function scopeDaEmpresa(Builder $consulta, int $empresaId): Builder
    {
        return $consulta->where('empresa_id', $empresaId);
    }

    /** @return list<string> permissoes efetivas do cargo (administrador tem todas, inclusive as futuras) */
    public function permissoesEfetivas(): array
    {
        return $this->administrador ? Permissoes::codigos() : Permissoes::filtrar($this->permissoes ?? []);
    }

    public function podeSerEditado(): bool
    {
        return ! $this->sistema;
    }
}
