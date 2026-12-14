<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empresa extends Model
{
    public const LIMITE_USUARIOS = 5;

    protected $fillable = ['nome', 'cnpj'];

    protected function casts(): array
    {
        return ['ativa' => 'boolean'];
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function convites(): HasMany
    {
        return $this->hasMany(Convite::class);
    }

    /** Vagas = limite - usuarios - convites ainda validos (evita passar de 5 por convites pendentes). */
    public function vagasDisponiveis(): int
    {
        $pendentes = $this->convites()->pendentes()->count();

        return max(0, self::LIMITE_USUARIOS - $this->usuarios()->count() - $pendentes);
    }
}
