<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AtendimentoDenuncia;
use App\Models\Denuncia;
use App\Models\Notificacao;
use App\Models\User;
use App\Enums\StatusDenuncia;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DenunciaController extends Controller
{
    /**
     * Lista denúncias com filtros opcionais.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Denuncia::with([
                            'fotos:id_foto,id_denuncia,caminho_foto,tipo', 
                            'usuario:id,nome_usuario', 
                            'atendimentos.usuario:id,nome_usuario,departamento_id', 
                            'prioridade',
                            'tipo'
                         ])
                         ->leftJoin('prioridades', 'denuncias.prioridade_id', '=', 'prioridades.id')
                         ->select('denuncias.*')
                         ->orderByRaw('CASE WHEN prioridades.ordem IS NULL THEN 0 ELSE prioridades.ordem END DESC')
                         ->orderBy('denuncias.id_denuncia', 'DESC');

        if ($request->has('id_user')) {
            $query->where('id_user', $request->id_user);
        }

        // Filtra denúncias atribuídas a um colaborador específico (usado no app mobile)
        if ($request->has('id_colaborador')) {
            $query->whereIn('status_denuncia', [
                StatusDenuncia::ATRIBUIDO->value,
                StatusDenuncia::EM_ANDAMENTO->value
            ])->whereHas('atendimentos', function ($q) use ($request) {
                $q->where('id_user', $request->id_colaborador)
                  ->whereIn('status_atendimento', [
                      StatusDenuncia::ATRIBUIDO->value, 
                      StatusDenuncia::EM_ANDAMENTO->value
                  ]);
            });
        }

        if ($request->has('all')) {
            $denuncias = $query->get();
        } else {
            $denuncias = $query->paginate(100); // Aumentado para 100 por padrão
        }

        return response()->json([
            'status' => true,
            'denuncias' => $denuncias
        ], 200);
    }

    /**
     * Mostra uma denúncia específica.
     */
    public function show($id): JsonResponse
    {
        $denuncia = Denuncia::with(['fotos', 'usuario', 'atendimentos.usuario', 'tipo', 'prioridade'])->find($id);

        if (!$denuncia) {
            return response()->json([
                'status' => false,
                'message' => 'Denúncia não encontrada'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'denuncia' => $denuncia
        ], 200);
    }

    /**
     * Cria uma nova denúncia (cidadão).
     * Status inicial sempre é "Em Análise" (1).
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'titulo_denuncia'    => 'required|string|max:255',
                'tipo_denuncia'      => 'required|integer',
                'descricao_denuncia' => 'required|string',
                'latitude_denuncia'  => 'required|numeric',
                'longitude_denuncia' => 'required|numeric',
                'id_user'            => 'required|exists:users,id',
            ], [
                'titulo_denuncia.required'    => 'O título da denúncia é obrigatório',
                'tipo_denuncia.required'      => 'O tipo de problema é obrigatório',
                'descricao_denuncia.required' => 'A descrição da denúncia é obrigatória',
                'latitude_denuncia.required'  => 'A localização (latitude) é obrigatória',
                'longitude_denuncia.required' => 'A localização (longitude) é obrigatória',
                'id_user.required'            => 'O ID do usuário é obrigatório',
                'id_user.exists'              => 'O usuário informado não existe no sistema',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Erro de validação',
                'errors' => $e->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $denuncia = Denuncia::create([
                'data_denuncia'      => now(),
                'titulo_denuncia'    => $request->titulo_denuncia,
                'tipo_denuncia'      => $request->tipo_denuncia,
                'descricao_denuncia' => $request->descricao_denuncia,
                'status_denuncia'    => StatusDenuncia::EM_ANALISE,
                'latitude_denuncia'  => $request->latitude_denuncia,
                'longitude_denuncia' => $request->longitude_denuncia,
                'id_user'            => $request->id_user,
            ]);
            DB::commit();
            return response()->json([
                'status' => true,
                'denuncia' => $denuncia,
                'message' => 'Denúncia criada com sucesso'
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao criar denúncia',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Atualiza dados básicos da denúncia (admin).
     */
    public function update(Request $request, Denuncia $denuncia): JsonResponse
    {
        DB::beginTransaction();

        try {
            $data = $request->only([
                'titulo_denuncia',
                'tipo_denuncia',
                'descricao_denuncia',
                'latitude_denuncia',
                'longitude_denuncia',
            ]);

            // Se for admin, permitir mudar status e prioridade diretamente
            if ($request->user() && (int)$request->user()->tipo_usuario === 1) {
                if ($request->has('status_denuncia')) {
                    $data['status_denuncia'] = $request->status_denuncia;
                }
                if ($request->has('prioridade_id')) {
                    $data['prioridade_id'] = $request->prioridade_id;
                }
            }

            $denuncia->update($data);

            DB::commit();
            return response()->json([
                'status' => true,
                'denuncia' => $denuncia->fresh(),
                'message' => 'Denúncia atualizada com sucesso'
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao atualizar denúncia',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Deleta uma denúncia (admin).
     */
    public function destroy(Denuncia $denuncia): JsonResponse
    {
        DB::beginTransaction();

        try {
            $denuncia->delete();

            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Denúncia deletada com sucesso'
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao deletar denúncia',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    // ========================================================================
    // AÇÕES DE NEGÓCIO (Transições de Status)
    // ========================================================================

    /**
     * ATENDER — Admin atribui colaborador (Status 1 → 2).
     *
     * Apenas denúncias "Em Análise" podem ser atendidas.
     * Permite reatribuição se já estiver "Em Andamento".
     */
    public function atender(Request $request, Denuncia $denuncia): JsonResponse
    {
        // Validar: status deve ser Em Análise ou Atribuído (reatribuição)
        if (!in_array($denuncia->status_denuncia, [StatusDenuncia::EM_ANALISE, StatusDenuncia::ATRIBUIDO, StatusDenuncia::EM_ANDAMENTO])) {
            return response()->json([
                'status' => false,
                'message' => 'Apenas denúncias pendentes, atribuídas ou em andamento podem ser gerenciadas.'
            ], 422);
        }

        $request->validate([
            'id_colaborador' => 'required|exists:users,id',
            'descricao'      => 'nullable|string|max:1000',
            'prioridade_id'  => 'nullable|exists:prioridades,id',
        ], [
            'id_colaborador.required' => 'Selecione um colaborador.',
            'id_colaborador.exists'   => 'Colaborador não encontrado.',
            'prioridade_id.exists'    => 'Prioridade inválida.',
        ]);

        $colaborador = User::findOrFail($request->id_colaborador);

        if ((int) $colaborador->tipo_usuario !== 2) {
            return response()->json([
                'status' => false,
                'message' => 'O usuário selecionado não é um colaborador.'
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Se já existe um atendimento ativo (atribuído ou em andamento), reatribui
            $atendimentoAtivo = AtendimentoDenuncia::where('id_denuncia', $denuncia->id_denuncia)
                ->whereIn('status_atendimento', [2, 5])
                ->orderBy('id_atendimento', 'DESC')
                ->first();

            if ($atendimentoAtivo) {
                $atendimentoAtivo->update([
                    'id_user' => $colaborador->id,
                    'descricao_atendimento' => $request->input('descricao', 'Colaborador reatribuído pelo administrador.'),
                    'status_atendimento'    => 5, // Volta para Atribuído se for reatribuído
                    'data_inicio_atendimento' => null, // Reseta tempos
                ]);
            } else {
                AtendimentoDenuncia::create([
                    'id_denuncia'           => $denuncia->id_denuncia,
                    'id_user'               => $colaborador->id,
                    'descricao_atendimento' => $request->input('descricao', 'Atendimento atribuído pelo administrador.'),
                    'data_atendimento'      => now(),
                    'status_atendimento'    => 5,
                ]);
            }

            $denuncia->update([
                'status_denuncia' => StatusDenuncia::ATRIBUIDO,
                'prioridade_id'   => $request->prioridade_id ?? $denuncia->prioridade_id,
            ]);

            DB::commit();

            return response()->json([
                'status'   => true,
                'message'  => 'Colaborador atribuído com sucesso.',
                'denuncia' => $denuncia->fresh()->load(['fotos', 'usuario', 'atendimentos.usuario', 'prioridade'])
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => false,
                'message' => 'Erro ao atribuir colaborador.',
                'error'   => $e->getMessage()
            ], 400);
        }
    }
    /**
     * INICIAR ATENDIMENTO — Colaborador sinaliza que começou o trabalho (Status 5 → 2).
     */
    public function iniciarAtendimento(Request $request, Denuncia $denuncia): JsonResponse
    {
        if ($denuncia->status_denuncia !== StatusDenuncia::ATRIBUIDO) {
            return response()->json([
                'status' => false,
                'message' => 'Apenas denúncias atribuídas podem ser iniciadas.'
            ], 422);
        }

        $user = $request->user();
        $atendimento = AtendimentoDenuncia::where('id_denuncia', $denuncia->id_denuncia)
            ->where('id_user', $user->id)
            ->where('status_atendimento', StatusDenuncia::ATRIBUIDO->value)
            ->orderBy('id_atendimento', 'DESC')
            ->first();

        if (!$atendimento) {
            // Se não encontrou como Atribuído, verifica se já está Em Andamento
            $estaEmAndamento = AtendimentoDenuncia::where('id_denuncia', $denuncia->id_denuncia)
                ->where('id_user', $user->id)
                ->where('status_atendimento', StatusDenuncia::EM_ANDAMENTO->value)
                ->exists();

            if ($estaEmAndamento) {
                return response()->json([
                    'status' => false,
                    'message' => 'Este atendimento já foi iniciado.'
                ], 422);
            }

            return response()->json([
                'status' => false,
                'message' => 'Você não tem permissão para iniciar esta denúncia ou ela não está atribuída a você.'
            ], 403);
        }

        DB::beginTransaction();
        try {
            $atendimento->update([
                'status_atendimento' => 2,
                'data_inicio_atendimento' => now(),
            ]);

            $denuncia->update([
                'status_denuncia' => StatusDenuncia::EM_ANDAMENTO,
            ]);

            DB::commit();
            return response()->json([
                'status'   => true,
                'message'  => 'Atendimento iniciado com sucesso. O tempo começou a contar!',
                'denuncia' => $denuncia->fresh()->load(['fotos', 'usuario', 'atendimentos.usuario', 'prioridade'])
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => false,
                'message' => 'Erro ao iniciar atendimento.',
                'error'   => $e->getMessage()
            ], 400);
        }
    }

    /**
     * PARAR — Colaborador interrompe a atividade e volta para "Atribuído" (Status 2 → 5).
     */
    public function pararAtendimento(Request $request, Denuncia $denuncia): JsonResponse
    {
        if ($denuncia->status_denuncia !== StatusDenuncia::EM_ANDAMENTO) {
            return response()->json([
                'status' => false,
                'message' => 'Apenas denúncias em andamento podem ser paradas.'
            ], 422);
        }

        $user = $request->user();
        $atendimento = AtendimentoDenuncia::where('id_denuncia', $denuncia->id_denuncia)
            ->where('id_user', $user->id)
            ->where('status_atendimento', 2)
            ->orderBy('id_atendimento', 'DESC')
            ->first();

        if (!$atendimento) {
            return response()->json([
                'status' => false,
                'message' => 'Você não tem permissão para parar esta denúncia ou ela não está em andamento com você.'
            ], 403);
        }

        DB::beginTransaction();
        try {
            // Calcula o tempo desta sessão e soma ao acumulado
            $tempoSessao = 0;
            if ($atendimento->data_inicio_atendimento) {
                $inicio = \Illuminate\Support\Carbon::parse($atendimento->data_inicio_atendimento);
                // Usamos abs e (int) para garantir um número inteiro positivo
                $tempoSessao = (int) abs(now()->diffInSeconds($inicio));
            }

            $atendimento->update([
                'status_atendimento' => 5,
                'tempo_acumulado'    => (int) ($atendimento->tempo_acumulado ?? 0) + $tempoSessao,
                'data_inicio_atendimento' => null,
            ]);

            $denuncia->update([
                'status_denuncia' => StatusDenuncia::ATRIBUIDO,
            ]);

            DB::commit();
            return response()->json([
                'status'   => true,
                'message'  => 'Atendimento interrompido e movido para Atribuído.',
                'denuncia' => $denuncia->fresh()->load(['fotos', 'usuario', 'atendimentos.usuario', 'prioridade'])
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error("Erro em pararAtendimento: " . $e->getMessage(), [
                'exception' => $e,
                'denuncia_id' => $denuncia->id_denuncia
            ]);
            return response()->json([
                'status'  => false,
                'message' => 'Erro ao interromper atendimento: ' . $e->getMessage(),
                'error'   => $e->getMessage()
            ], 400);
        }
    }

    /**
     * PRÉ-FINALIZAR — Colaborador envia relatório ao admin (Status 2 → 3).
     *
     * O colaborador descreve o que foi feito no local.
     */
    public function preFinalizar(Request $request, Denuncia $denuncia): JsonResponse
    {
        if ($denuncia->status_denuncia !== StatusDenuncia::EM_ANDAMENTO) {
            return response()->json([
                'status' => false,
                'message' => 'Apenas denúncias em andamento podem ser pré-finalizadas.'
            ], 422);
        }

        $request->validate([
            'relatorio' => 'required|string|min:10|max:2000',
        ], [
            'relatorio.required' => 'O relatório do serviço é obrigatório.',
            'relatorio.min'      => 'O relatório deve ter pelo menos 10 caracteres.',
        ]);

        // Verificar que o colaborador autenticado é quem tem o atendimento ativo
        $user = $request->user();
        $atendimentoAtivo = AtendimentoDenuncia::where('id_denuncia', $denuncia->id_denuncia)
            ->where('id_user', $user->id)
            ->where('status_atendimento', 2)
            ->first();

        if (!$atendimentoAtivo) {
            return response()->json([
                'status' => false,
                'message' => 'Você não possui atendimento ativo para esta denúncia.'
            ], 403);
        }

        DB::beginTransaction();
        try {
            // Calcula o tempo final acumulado
            $tempoSessao = 0;
            if ($atendimentoAtivo->data_inicio_atendimento) {
                $inicio = \Illuminate\Support\Carbon::parse($atendimentoAtivo->data_inicio_atendimento);
                $tempoSessao = (int) abs(now()->diffInSeconds($inicio));
            }

            $atendimentoAtivo->update([
                'relatorio_colaborador' => $request->relatorio,
                'observacao_colaborador' => $request->relatorio,
                'status_atendimento' => 3, // Pré-finalizado
                'data_fim_atendimento' => now(),
                'tempo_acumulado'    => (int) ($atendimentoAtivo->tempo_acumulado ?? 0) + $tempoSessao,
            ]);

            // Salvar fotos se houver
            if ($request->hasFile('fotos')) {
                foreach ($request->file('fotos') as $foto) {
                    $path = $foto->store('denuncias', 'public');
                    \App\Models\FotoDenuncia::create([
                        'id_denuncia'  => $denuncia->id_denuncia,
                        'caminho_foto' => $path,
                        'tipo'         => 2, // Foto de Execução
                    ]);
                }
            }

            $denuncia->update(['status_denuncia' => StatusDenuncia::PRE_FINALIZADO]);

            DB::commit();
            return response()->json([
                'status'   => true,
                'message'  => 'Relatório e fotos enviados. Aguardando revisão do administrador.',
                'denuncia' => $denuncia->fresh()->load('fotos')
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error("Erro em preFinalizar: " . $e->getMessage(), [
                'exception' => $e,
                'denuncia_id' => $denuncia->id_denuncia
            ]);
            return response()->json([
                'status'  => false,
                'message' => 'Erro ao pré-finalizar denúncia: ' . $e->getMessage(),
                'error'   => $e->getMessage()
            ], 400);
        }
    }

    /**
     * FINALIZAR — Admin encerra a denúncia (Status 3 → 4).
     *
     * Admin pode escrever uma mensagem para o cidadão.
     * Cria notificação para o cidadão.
     */
    public function finalizar(Request $request, Denuncia $denuncia): JsonResponse
    {
        if ($denuncia->status_denuncia !== StatusDenuncia::PRE_FINALIZADO) {
            return response()->json([
                'status' => false,
                'message' => 'Apenas denúncias pré-finalizadas podem ser finalizadas.'
            ], 422);
        }

        $request->validate([
            'mensagem_cidadao' => 'nullable|string|max:2000',
        ]);

        // Verificar que é admin
        $user = $request->user();
        if ((int) $user->tipo_usuario !== 1) {
            return response()->json([
                'status' => false,
                'message' => 'Apenas administradores podem finalizar denúncias.'
            ], 403);
        }

        DB::beginTransaction();
        try {
            $denuncia->update([
                'status_denuncia' => StatusDenuncia::FINALIZADO,
                'mensagem_cidadao' => $request->mensagem_cidadao,
            ]);

            // Encerrar atendimento ativo
            AtendimentoDenuncia::where('id_denuncia', $denuncia->id_denuncia)
                ->where('status_atendimento', 3) // pré-finalizado
                ->update(['status_atendimento' => 4]); // finalizado

            // Criar notificação para o cidadão
            Notificacao::create([
                'id_user'      => $denuncia->id_user,
                'id_denuncia'  => $denuncia->id_denuncia,
                'titulo'       => 'Denúncia Finalizada',
                'mensagem'     => $request->mensagem_cidadao
                    ?? 'Sua denúncia "' . $denuncia->titulo_denuncia . '" foi finalizada.',
                'tipo'         => 'finalizado',
            ]);

            DB::commit();
            return response()->json([
                'status'   => true,
                'message'  => 'Denúncia finalizada com sucesso.',
                'denuncia' => $denuncia->fresh()
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => false,
                'message' => 'Erro ao finalizar denúncia.',
                'error'   => $e->getMessage()
            ], 400);
        }
    }

    /**
     * CANCELAR — Admin cancela a denúncia de qualquer status (exceto Finalizado).
     *
     * Requer justificativa. Cria notificação para o cidadão.
     */
    public function cancelar(Request $request, Denuncia $denuncia): JsonResponse
    {
        if ($denuncia->status_denuncia === StatusDenuncia::FINALIZADO) {
            return response()->json([
                'status' => false,
                'message' => 'Denúncias finalizadas não podem ser canceladas.'
            ], 422);
        }

        if ($denuncia->status_denuncia === StatusDenuncia::CANCELADO) {
            return response()->json([
                'status' => false,
                'message' => 'Esta denúncia já está cancelada.'
            ], 422);
        }

        $request->validate([
            'justificativa' => 'required|string|min:10|max:2000',
        ], [
            'justificativa.required' => 'A justificativa do cancelamento é obrigatória.',
            'justificativa.min'      => 'A justificativa deve ter pelo menos 10 caracteres.',
        ]);

        // Verificar que é admin
        $user = $request->user();
        if ((int) $user->tipo_usuario !== 1) {
            return response()->json([
                'status' => false,
                'message' => 'Apenas administradores podem cancelar denúncias.'
            ], 403);
        }

        DB::beginTransaction();
        try {
            $denuncia->update([
                'status_denuncia'            => StatusDenuncia::CANCELADO,
                'justificativa_cancelamento' => $request->justificativa,
            ]);

            // Encerrar atendimentos ativos
            AtendimentoDenuncia::where('id_denuncia', $denuncia->id_denuncia)
                ->whereIn('status_atendimento', [1, 2, 3])
                ->update(['status_atendimento' => 0]); // cancelado

            // Criar notificação para o cidadão
            Notificacao::create([
                'id_user'      => $denuncia->id_user,
                'id_denuncia'  => $denuncia->id_denuncia,
                'titulo'       => 'Denúncia Cancelada',
                'mensagem'     => $request->justificativa,
                'tipo'         => 'cancelamento',
            ]);

            DB::commit();
            return response()->json([
                'status'   => true,
                'message'  => 'Denúncia cancelada com sucesso.',
                'denuncia' => $denuncia->fresh()
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => false,
                'message' => 'Erro ao cancelar denúncia.',
                'error'   => $e->getMessage()
            ], 400);
        }
    }

    /**
     * REJEITAR — Admin rejeita a pré-finalização (Status 3 → 2).
     *
     * Devolve para o colaborador refazer o serviço.
     */
    public function rejeitar(Request $request, Denuncia $denuncia): JsonResponse
    {
        if ($denuncia->status_denuncia !== StatusDenuncia::PRE_FINALIZADO) {
            return response()->json([
                'status' => false,
                'message' => 'Apenas denúncias pré-finalizadas podem ser rejeitadas.'
            ], 422);
        }

        $request->validate([
            'motivo' => 'required|string|min:10|max:2000',
        ], [
            'motivo.required' => 'O motivo da rejeição é obrigatório.',
            'motivo.min'      => 'O motivo deve ter pelo menos 10 caracteres.',
        ]);

        // Verificar que é admin
        $user = $request->user();
        if ((int) $user->tipo_usuario !== 1) {
            return response()->json([
                'status' => false,
                'message' => 'Apenas administradores podem rejeitar pré-finalizações.'
            ], 403);
        }

        DB::beginTransaction();
        try {
            $denuncia->update(['status_denuncia' => StatusDenuncia::EM_ANDAMENTO]);

            // Reabrir o atendimento
            $atendimento = AtendimentoDenuncia::where('id_denuncia', $denuncia->id_denuncia)
                ->where('status_atendimento', 3) // pré-finalizado
                ->latest('id_atendimento')
                ->first();

            if ($atendimento) {
                $atendimento->update([
                    'status_atendimento'    => 2, // volta para em andamento
                    'descricao_atendimento' => 'Rejeitado pelo admin: ' . $request->motivo,
                ]);
            }

            DB::commit();
            return response()->json([
                'status'   => true,
                'message'  => 'Pré-finalização rejeitada. Denúncia devolvida ao colaborador.',
                'denuncia' => $denuncia->fresh()
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => false,
                'message' => 'Erro ao rejeitar pré-finalização.',
                'error'   => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Retorna a lista fixa de status possíveis (para frontends).
     */
    public function statusList(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'lista'  => StatusDenuncia::allToArray(),
        ], 200);
    }

    /**
     * Retorna estatísticas agregadas para o Dashboard.
     */
    public function stats(Request $request): JsonResponse
    {
        // 1. Status Stats (Rosca) - Filtramos para não mostrar Finalizados/Cancelados
        $statusStats = Denuncia::whereNotIn('status_denuncia', [StatusDenuncia::FINALIZADO, StatusDenuncia::CANCELADO])
            ->select('status_denuncia', DB::raw('count(*) as total'))
            ->groupBy('status_denuncia')
            ->get()
            ->map(function($item) {
                $statusEnum = $item->status_denuncia;
                if (!($statusEnum instanceof StatusDenuncia)) {
                    $statusEnum = StatusDenuncia::tryFrom($item->status_denuncia);
                }

                return [
                    'name' => $statusEnum ? $statusEnum->label() : 'Desconhecido',
                    'value' => (int) $item->total,
                    'color' => $statusEnum ? $statusEnum->cor() : '#000'
                ];
            });

        // 2. Status vs Prioridade - Filtramos para não mostrar Finalizados/Cancelados
        $prioridades = \App\Models\Prioridade::orderBy('ordem', 'asc')->get();
        $statusVsPrioridade = [];
        foreach (StatusDenuncia::cases() as $status) {
            // Pula Finalizados e Cancelados no gráfico de prioridade
            if (in_array($status, [StatusDenuncia::FINALIZADO, StatusDenuncia::CANCELADO])) continue;

            $data = ['name' => $status->label()];
            foreach ($prioridades as $p) {
                $count = Denuncia::where('status_denuncia', $status->value)
                    ->where('prioridade_id', $p->id)
                    ->count();
                $data[$p->nome_prioridade] = (int) $count;
            }
            $statusVsPrioridade[] = $data;
        }

        // 3. Denúncias por Departamento
        $deptStats = DB::table('atendimento_denuncias')
            ->join('users', 'atendimento_denuncias.id_user', '=', 'users.id')
            ->join('departamentos', 'users.departamento_id', '=', 'departamentos.id')
            ->whereIn('atendimento_denuncias.status_atendimento', [2, 3])
            ->select('departamentos.nome_departamento as name', DB::raw('count(*) as value'))
            ->groupBy('departamentos.nome_departamento')
            ->get()
            ->map(function($item) {
                return [
                    'name' => $item->name,
                    'value' => (int) $item->value
                ];
            });

        // 4. Timeline (Adaptado para PostgreSQL)
        $year = $request->input('year', date('Y'));
        $timeline = Denuncia::whereYear('data_denuncia', $year)
            ->select(DB::raw('EXTRACT(MONTH FROM data_denuncia) as month'), DB::raw('count(*) as total'))
            ->groupBy(DB::raw('EXTRACT(MONTH FROM data_denuncia)'))
            ->orderBy('month')
            ->get()
            ->map(function($item) {
                $meses = ['', 'Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
                // No PostgreSQL, EXTRACT retorna um float ou numérico, convertemos para int
                $monthIndex = (int) $item->month;
                return [
                    'name' => $meses[$monthIndex] ?? '?',
                    'total' => (int) $item->total
                ];
            });

        // 5. Estatísticas por Tipo
        $tipoStats = DB::table('denuncias')
            ->join('tipos_denuncia', 'denuncias.tipo_denuncia', '=', 'tipos_denuncia.id')
            ->select('tipos_denuncia.nome as name', 'tipos_denuncia.cor as color', DB::raw('count(*) as value'))
            ->groupBy('tipos_denuncia.nome', 'tipos_denuncia.cor')
            ->get()
            ->map(function($item) {
                return [
                    'name' => $item->name,
                    'value' => (int) $item->value,
                    'color' => $item->color ?? '#6b7280'
                ];
            });

        return response()->json([
            'status' => true,
            'status_stats' => $statusStats,
            'priority_stats' => $statusVsPrioridade,
            'dept_stats' => $deptStats,
            'timeline_stats' => $timeline,
            'tipo_stats' => $tipoStats,
            'available_priorities' => $prioridades->map(fn($p) => ['name' => $p->nome_prioridade, 'color' => $p->cor_prioridade])
        ]);
    }
}
