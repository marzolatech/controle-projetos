<?php

namespace App\Models;

use App\Services\CargosPadrao;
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

    protected static function booted(): void
    {
        static::created(fn (Empresa $empresa) => CargosPadrao::criarPara($empresa));
    }

    public function cargos(): HasMany
    {
        return $this->hasMany(Cargo::class);
    }

    public function cargo(string $nome): Cargo
    {
        return $this->cargos()->where('nome', $nome)->firstOrFail();
    }

    /** Modo do segmento normativo: o configurado pela empresa ou o padrao do catalogo. */
    public function modoDoSegmento(string $segmento): string
    {
        $registro = EmpresaSegmento::where('empresa_id', $this->id)->where('segmento', $segmento)->first();

        return $registro?->modo ?? config("segmentos.segmentos.{$segmento}.padrao", 'desligado');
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
