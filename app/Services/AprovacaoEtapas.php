<?php

namespace App\Services;

use App\Models\Projeto;
use App\Models\ProjetoAprovador;
use App\Models\ProjetoVoto;
use App\Models\User;
use App\Notifications\AprovacaoPendenteNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Aprovacao de fase em etapas: mesma etapa = em paralelo (todos aprovam); etapas em ordem = sequencial.
 * Sem aprovadores cadastrados, vale a regra simples (uma pessoa com permissao decide).
 */
class AprovacaoEtapas
{
    /** @return Collection<int, ProjetoAprovador> */
    public static function aprovadores(Projeto $projeto): Collection
    {
        return ProjetoAprovador::with('usuario')->where('projeto_id', $projeto->id)->orderBy('etapa')->orderBy('id')->get();
    }

    public static function configurado(Projeto $projeto): bool
    {
        return ProjetoAprovador::where('projeto_id', $projeto->id)->exists();
    }

    /** Votos da fase atual e rodada atual. @return Collection<int, ProjetoVoto> */
    public static function votos(Projeto $projeto): Collection
    {
        return ProjetoVoto::with('usuario')->where('projeto_id', $projeto->id)
            ->where('fase', $projeto->fase_atual)->where('rodada', $projeto->rodada_aprovacao)->orderBy('id')->get();
    }

    /** @return Collection<int, ProjetoAprovador> aprovadores da etapa atual que ainda nao aprovaram */
    public static function pendentes(Projeto $projeto): Collection
    {
        $aprovaram = self::votos($projeto)->where('decisao', 'aprovado')->pluck('user_id');
        $faltam = self::aprovadores($projeto)->reject(fn ($a) => $aprovaram->contains($a->user_id));
        $etapa = $faltam->min('etapa');

        return $etapa === null ? collect() : $faltam->where('etapa', $etapa)->values();
    }

    public static function etapaAtual(Projeto $projeto): ?int
    {
        return self::pendentes($projeto)->min('etapa');
    }

    /** Este voto de aprovacao deixaria o fluxo completo (ultima etapa, ultimo pendente)? */
    public static function finalizaCom(Projeto $projeto, User $usuario): bool
    {
        $pendentes = self::pendentes($projeto);
        $meu = $pendentes->firstWhere('user_id', $usuario->id);
        if (! $meu) {
            return false;
        }

        return $pendentes->count() === 1 && self::aprovadores($projeto)->max('etapa') === $meu->etapa;
    }

    public static function votar(Projeto $projeto, User $usuario, int $etapa, string $decisao, ?string $parecer): ProjetoVoto
    {
        $voto = new ProjetoVoto(['fase' => $projeto->fase_atual, 'rodada' => $projeto->rodada_aprovacao, 'etapa' => $etapa, 'decisao' => $decisao, 'parecer' => $parecer ?: null]);
        $voto->empresa_id = $projeto->empresa_id;
        $voto->projeto_id = $projeto->id;
        $voto->user_id = $usuario->id;
        $voto->save();

        return $voto;
    }

    /** Quando a etapa atual comecou: ultimo voto de aprovacao da etapa anterior, ou o inicio da rodada. */
    public static function inicioDaEtapa(Projeto $projeto, int $etapa): Carbon
    {
        $anterior = self::votos($projeto)->where('decisao', 'aprovado')->where('etapa', '<', $etapa)->max('criado_em');

        return Carbon::parse($anterior ?? $projeto->aprovacao_iniciada_em ?? $projeto->created_at);
    }

    public static function prazoDe(Projeto $projeto, ProjetoAprovador $aprovador): ?Carbon
    {
        return $aprovador->prazo_dias === null ? null : self::inicioDaEtapa($projeto, $aprovador->etapa)->copy()->addDays($aprovador->prazo_dias);
    }

    /** Fase mudou (aprovada ou devolvida): comeca uma rodada nova. */
    public static function novaRodada(Projeto $projeto): void
    {
        $projeto->forceFill(['rodada_aprovacao' => $projeto->rodada_aprovacao + 1, 'aprovacao_iniciada_em' => now()])->save();
    }

    /** Avisa quem esta na vez. $atrasadas: so os que passaram do prazo, no maximo um aviso por dia. */
    public static function avisarPendentes(Projeto $projeto, bool $atrasadas = false): int
    {
        if (! config('seguranca.email_ativo') || $projeto->fase_atual >= Projeto::FASE_MAXIMA) {
            return 0;
        }

        $enviados = 0;
        foreach (self::pendentes($projeto) as $aprovador) {
            $prazo = self::prazoDe($projeto, $aprovador);
            $atrasada = $prazo !== null && $prazo->isPast();
            if ($atrasadas && ! $atrasada) {
                continue;
            }
            $chave = 'aprovacao-aviso:'.$projeto->id.':'.$projeto->rodada_aprovacao.':'.$aprovador->user_id.':'.($atrasada ? now()->format('Ymd') : 'inicial');
            if (! Cache::add($chave, 1, now()->addDays(2))) {
                continue;
            }
            if (! $aprovador->usuario?->podeAcessar()) {
                continue;
            }
            try {
                $aprovador->usuario->notify(new AprovacaoPendenteNotification($projeto, $atrasada));
                $enviados++;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $enviados;
    }
}
