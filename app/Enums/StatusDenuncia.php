<?php

namespace App\Enums;

/**
 * Status fixos das denúncias no sistema Zelo Urbano.
 *
 * 0 - Cancelado: denúncia cancelada pelo admin com justificativa.
 * 1 - Em Análise: status inicial — admin verifica e encaminha.
 * 2 - Em Andamento: colaborador atribuído, verificando in loco.
 * 3 - Pré-Finalizado: colaborador enviou relatório, admin revisa.
 * 4 - Finalizado: encerrado, cidadão notificado.
 */
enum StatusDenuncia: int
{
    case CANCELADO = 0;
    case EM_ANALISE = 1;
    case EM_ANDAMENTO = 2;
    case PRE_FINALIZADO = 3;
    case FINALIZADO = 4;
    case ATRIBUIDO = 5;

    /**
     * Retorna o rótulo legível do status.
     */
    public function label(): string
    {
        return match ($this) {
            self::CANCELADO      => 'Cancelado',
            self::EM_ANALISE     => 'Pendente',
            self::EM_ANDAMENTO   => 'Em Andamento',
            self::PRE_FINALIZADO => 'Aguardando Revisão',
            self::FINALIZADO     => 'Finalizado',
            self::ATRIBUIDO      => 'Atribuído',
        };
    }

    /**
     * Retorna a cor hex associada ao status.
     */
    public function cor(): string
    {
        return match ($this) {
            self::CANCELADO      => '#6b7280',
            self::EM_ANALISE     => '#ef4444',
            self::EM_ANDAMENTO   => '#f59e0b',
            self::PRE_FINALIZADO => '#3b82f6',
            self::FINALIZADO     => '#10b981',
            self::ATRIBUIDO      => '#8b5cf6',
        };
    }

    /**
     * Retorna o status como array associativo (para API JSON).
     */
    public function toArray(): array
    {
        return [
            'id'   => $this->value,
            'nome' => $this->label(),
            'cor'  => $this->cor(),
        ];
    }

    /**
     * Retorna todos os status como lista de arrays.
     */
    public static function allToArray(): array
    {
        return array_map(fn (self $s) => $s->toArray(), self::cases());
    }
}
