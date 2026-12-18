<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class CampoProjeto extends Model
{
    use PertenceAEmpresa;

    protected $table = 'campos_projeto';

    public const TIPOS = ['texto' => 'Texto', 'numero' => 'Número', 'data' => 'Data', 'lista' => 'Lista de opções', 'sim_nao' => 'Sim ou não'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['opcoes' => 'array', 'ativo' => 'boolean'];
    }

    /** Opcoes de escolha para campos de lista e sim/nao: valor => texto. @return array<string, string> */
    public function escolhas(): array
    {
        return match ($this->tipo) {
            'sim_nao' => ['sim' => 'Sim', 'nao' => 'Não'],
            'lista' => collect($this->opcoes ?? [])->mapWithKeys(fn ($o) => [$o => $o])->all(),
            default => [],
        };
    }

    public function exibir(?string $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        return match ($this->tipo) {
            'sim_nao' => $valor === 'sim' ? 'Sim' : 'Não',
            'data' => Carbon::parse($valor)->format('d/m/Y'),
            default => $valor,
        };
    }
}
