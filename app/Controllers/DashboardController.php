<?php

namespace app\Controllers;

use app\Core\Controller;
use app\Models\Veiculo;
use app\Models\Vistoria;
use app\Models\PerfilAcesso;

class DashboardController extends Controller {
    public function index() {
        $this->requireLogin();
        $this->requirePermission('dashboard.ver');

        $canVerVeiculos = PerfilAcesso::can('veiculos.ver');
        $hasVisaoGeral = PerfilAcesso::can('dashboard.visao_geral') || PerfilAcesso::can('servicos.ver_todos');
        $tecnicoId = $hasVisaoGeral ? null : (int)$_SESSION['user_id'];

        // Veículos com informações do item de reparo e histórico (somente se tiver permissão)
        $veiculos = $canVerVeiculos ? Veiculo::allWithItem() : [];

        $vistoriasAndamentoList = Vistoria::byStatusWithDetails('Em Andamento', $tecnicoId);
        $vistoriasConcluidasList = Vistoria::byStatusWithDetails('Concluído', $tecnicoId);
        $vistoriasCanceladasList = Vistoria::byStatusWithDetails('Cancelado', $tecnicoId);

        // Agendamentos de hoje
        $hoje = date('Y-m-d');
        $agendadosHoje = Vistoria::getScheduledForDate($hoje, $tecnicoId);

        // Todos os serviços para alimentar dinamicamente o calendário do mês/ano
        $todosServicos = Vistoria::allWithDetails($tecnicoId);

        $veiculosAtivosCount = count(array_filter($veiculos, fn($v) => !empty($v['ativo'])));
        $servicosRealizadosCount = count($vistoriasConcluidasList);

        $data = [
            'pageTitle' => 'Dashboard Operacional',
            'veiculosCount' => $veiculosAtivosCount,
            'servicosRealizadosCount' => $servicosRealizadosCount,
            'totalAgendadosHoje' => count($agendadosHoje),
            'vistoriasAndamento' => count($vistoriasAndamentoList),
            'vistoriasConcluidas' => count($vistoriasConcluidasList),
            'vistoriasCanceladas' => count($vistoriasCanceladasList),
            'veiculos' => $veiculos,
            'vistoriasAndamentoList' => $vistoriasAndamentoList,
            'vistoriasConcluidasList' => $vistoriasConcluidasList,
            'vistoriasCanceladasList' => $vistoriasCanceladasList,
            'agendadosHoje' => $agendadosHoje,
            'todosServicos' => $todosServicos,
            'isTecnico' => !$hasVisaoGeral || !$canVerVeiculos,
            'hasVisaoGeral' => $hasVisaoGeral,
            'canVerVeiculos' => $canVerVeiculos,
            'dataHoje' => $hoje
        ];

        $this->view('layout/header', $data);
        $this->view('dashboard/index', $data);
        $this->view('layout/footer');
    }
}
