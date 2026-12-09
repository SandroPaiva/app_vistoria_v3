<?php

namespace app\Controllers;

use app\Core\Controller;
use app\Models\Veiculo;
use app\Models\ItemReparo;
use app\Models\Usuario;
use app\Models\Vistoria;
use app\Models\FaixaHora;

class VeiculoController extends Controller {
    public function index() {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente', 'Supervisor']);

        $veiculos = Veiculo::allWithItem();

        $data = [
            'pageTitle' => 'Gerenciamento de Veículos',
            'veiculos' => $veiculos
        ];

        $this->view('layout/header', $data);
        $this->view('veiculos/index', $data);
        $this->view('layout/footer');
    }

    public function create() {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente', 'Supervisor']);

        $itens = ItemReparo::allActive();
        $tecnicos = Usuario::getActiveTecnicos();

        $data = [
            'pageTitle' => 'Novo Veículo',
            'itens' => $itens,
            'tecnicos' => $tecnicos
        ];

        $this->view('layout/header', $data);
        $this->view('veiculos/novo', $data);
        $this->view('layout/footer');
    }

    public function store() {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente', 'Supervisor']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $itemReparoId = !empty($_POST['item_reparo_id']) ? (int)$_POST['item_reparo_id'] : null;
            $dataAgendamento = !empty($_POST['data_agendamento']) ? $_POST['data_agendamento'] : null;
            $duracaoMinutos = FaixaHora::sanitizeDuracao($_POST['duracao_minutos'] ?? 60);
            $localServico = FaixaHora::sanitizeLocalServico($_POST['local_servico'] ?? 'Interno');
            $tecnicoAgendadoId = !empty($_POST['tecnico_agendado_id']) ? (int)$_POST['tecnico_agendado_id'] : null;

            if (!$itemReparoId || !ItemReparo::findById($itemReparoId)) {
                $_SESSION['flash_error'] = 'A seleção do Item de Serviço Alvo é obrigatória.';
                $this->redirect('/veiculos/novo');
            }

            if ($dataAgendamento && !$tecnicoAgendadoId) {
                $_SESSION['flash_error'] = 'Ao informar uma data de agendamento, selecione um técnico disponível.';
                $this->redirect('/veiculos/novo');
            }

            if ($dataAgendamento && $tecnicoAgendadoId) {
                $disp = FaixaHora::validarDisponibilidadeTecnico($tecnicoAgendadoId, $dataAgendamento, null, $duracaoMinutos);
                if (!$disp['ok']) {
                    $_SESSION['flash_error'] = $disp['error'];
                    $this->redirect('/veiculos/novo');
                }
            }

            $veiculoId = Veiculo::create([
                'placa' => strtoupper(trim($_POST['placa'] ?? '')),
                'chassi' => strtoupper(trim($_POST['chassi'] ?? '')) ?: null,
                'fabricante' => trim($_POST['fabricante'] ?? '') ?: null,
                'modelo' => trim($_POST['modelo'] ?? '') ?: null,
                'ano_fabricacao' => !empty($_POST['ano_fabricacao']) ? (int)$_POST['ano_fabricacao'] : null,
                'tipo_veiculo' => $_POST['tipo_veiculo'] ?? 'Carro',
                'nome_proprietario' => trim($_POST['nome_proprietario'] ?? '') ?: null,
                'telefone_proprietario' => trim($_POST['telefone_proprietario'] ?? '') ?: null,
                'item_reparo_id' => $itemReparoId,
                'data_agendamento' => $dataAgendamento,
                'duracao_minutos' => $duracaoMinutos,
                'local_servico' => $localServico,
                'tecnico_agendado_id' => $tecnicoAgendadoId,
                'ativo' => 1
            ]);

            // Se o usuário agendou um serviço no cadastro do veículo, cria a vistoria agendada correspondente
            if ($veiculoId && $dataAgendamento && $tecnicoAgendadoId) {
                Vistoria::create(
                    $veiculoId,
                    $tecnicoAgendadoId,
                    $dataAgendamento,
                    'Agendado',
                    'Primeiro Serviço',
                    'Serviço agendado no cadastro inicial do veículo.',
                    $itemReparoId,
                    $duracaoMinutos,
                    $localServico
                );
            }

            $_SESSION['flash_success'] = 'Veículo cadastrado com sucesso!';
            $this->redirect('/veiculos');
        }
    }

    public function edit($id) {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente', 'Supervisor']);

        $veiculo = Veiculo::findById((int)$id);

        if (!$veiculo) {
            $_SESSION['flash_error'] = 'Veículo não encontrado.';
            $this->redirect('/veiculos');
        }

        $itens = ItemReparo::allActive();
        $tecnicos = Usuario::getActiveTecnicos();
        $proximoAgendado = Vistoria::getNextScheduledByVeiculoId((int)$id);

        $data = [
            'pageTitle' => 'Editar Veículo',
            'veiculo' => $veiculo,
            'itens' => $itens,
            'tecnicos' => $tecnicos,
            'proximoAgendado' => $proximoAgendado
        ];

        $this->view('layout/header', $data);
        $this->view('veiculos/editar', $data);
        $this->view('layout/footer');
    }

    public function update() {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente', 'Supervisor']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            $itemReparoId = !empty($_POST['item_reparo_id']) ? (int)$_POST['item_reparo_id'] : null;
            $dataAgendamento = !empty($_POST['data_agendamento']) ? $_POST['data_agendamento'] : null;
            $duracaoMinutos = FaixaHora::sanitizeDuracao($_POST['duracao_minutos'] ?? 60);
            $localServico = FaixaHora::sanitizeLocalServico($_POST['local_servico'] ?? 'Interno');
            $tecnicoAgendadoId = !empty($_POST['tecnico_agendado_id']) ? (int)$_POST['tecnico_agendado_id'] : null;

            if (!$itemReparoId || !ItemReparo::findById($itemReparoId)) {
                $_SESSION['flash_error'] = 'A seleção do Item de Serviço Alvo é obrigatória.';
                $this->redirect('/veiculos/editar/' . $id);
            }

            $proximo = Vistoria::getNextScheduledByVeiculoId($id);
            $ignoreVistoriaId = $proximo ? (int)$proximo['id'] : null;

            if ($dataAgendamento && !$tecnicoAgendadoId) {
                $_SESSION['flash_error'] = 'Ao informar uma data de agendamento, selecione um técnico disponível.';
                $this->redirect('/veiculos/editar/' . $id);
            }

            if ($dataAgendamento && $tecnicoAgendadoId) {
                $disp = FaixaHora::validarDisponibilidadeTecnico($tecnicoAgendadoId, $dataAgendamento, $ignoreVistoriaId, $duracaoMinutos);
                if (!$disp['ok']) {
                    $_SESSION['flash_error'] = $disp['error'];
                    $this->redirect('/veiculos/editar/' . $id);
                }
            }

            Veiculo::update($id, [
                'placa' => strtoupper(trim($_POST['placa'] ?? '')),
                'chassi' => strtoupper(trim($_POST['chassi'] ?? '')) ?: null,
                'fabricante' => trim($_POST['fabricante'] ?? '') ?: null,
                'modelo' => trim($_POST['modelo'] ?? '') ?: null,
                'ano_fabricacao' => !empty($_POST['ano_fabricacao']) ? (int)$_POST['ano_fabricacao'] : null,
                'tipo_veiculo' => $_POST['tipo_veiculo'] ?? 'Carro',
                'nome_proprietario' => trim($_POST['nome_proprietario'] ?? '') ?: null,
                'telefone_proprietario' => trim($_POST['telefone_proprietario'] ?? '') ?: null,
                'item_reparo_id' => $itemReparoId,
                'data_agendamento' => $dataAgendamento,
                'duracao_minutos' => $duracaoMinutos,
                'local_servico' => $localServico,
                'tecnico_agendado_id' => $tecnicoAgendadoId,
                'ativo' => isset($_POST['ativo']) ? (int)$_POST['ativo'] : 1
            ]);

            // Mantém o próximo agendamento sincronizado (cria se não existir, atualiza se já existir)
            if ($dataAgendamento && $tecnicoAgendadoId) {
                if ($proximo) {
                    Vistoria::updateScheduled((int)$proximo['id'], $tecnicoAgendadoId, $dataAgendamento, $itemReparoId, $duracaoMinutos, $localServico);
                } else {
                    Vistoria::create(
                        $id,
                        $tecnicoAgendadoId,
                        $dataAgendamento,
                        'Agendado',
                        'Primeiro Serviço',
                        'Serviço agendado na edição do veículo.',
                        $itemReparoId,
                        $duracaoMinutos,
                        $localServico
                    );
                }
            }

            $_SESSION['flash_success'] = 'Veículo atualizado com sucesso!';
            $this->redirect('/veiculos');
        }
    }

    public function deactivate($id) {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente', 'Supervisor']);

        Veiculo::deactivate((int)$id);
        $_SESSION['flash_success'] = 'Veículo desativado com sucesso.';
        $this->redirect('/veiculos');
    }

    public function activate($id) {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente', 'Supervisor']);

        Veiculo::activate((int)$id);
        $_SESSION['flash_success'] = 'Veículo reativado com sucesso.';
        $this->redirect('/veiculos');
    }

    public function show($id) {
        $this->requireLogin();

        $id = (int)$id;
        if (isset($_SESSION['user_profile']) && $_SESSION['user_profile'] === 'Técnico') {
            if (!Vistoria::tecnicoHasAccessToVeiculo($id, (int)$_SESSION['user_id'])) {
                $_SESSION['flash_error'] = 'Acesso negado. Você só pode visualizar veículos vinculados aos seus serviços.';
                $this->redirect('/vistorias');
            }
        }

        $veiculo = Veiculo::findByIdWithItem($id);

        if (!$veiculo) {
            $_SESSION['flash_error'] = 'Veículo não encontrado.';
            $this->redirect('/veiculos');
        }

        $proximoAgendado = Vistoria::getNextScheduledByVeiculoId($id);
        $historicoServicos = Vistoria::getHistoryByVeiculoId($id);

        $data = [
            'pageTitle' => 'Histórico e Dados do Veículo',
            'veiculo' => $veiculo,
            'proximoAgendado' => $proximoAgendado,
            'historicoServicos' => $historicoServicos
        ];

        $this->view('layout/header', $data);
        $this->view('veiculos/visualizar', $data);
        $this->view('layout/footer');
    }

    public function novoServicoForm($id) {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente', 'Supervisor']);

        $id = (int)$id;
        $veiculo = Veiculo::findByIdWithItem($id);

        if (!$veiculo) {
            $_SESSION['flash_error'] = 'Veículo não encontrado.';
            $this->redirect('/veiculos');
        }

        $itens = ItemReparo::allActive();
        $tecnicos = Usuario::getActiveTecnicos();
        $historico = Vistoria::getHistoryByVeiculoId($id);

        $data = [
            'pageTitle' => 'Registrar Novo Serviço / Refazer',
            'veiculo' => $veiculo,
            'itens' => $itens,
            'tecnicos' => $tecnicos,
            'historico' => $historico
        ];

        $this->view('layout/header', $data);
        $this->view('veiculos/novo_servico', $data);
        $this->view('layout/footer');
    }

    public function storeNovoServico() {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente', 'Supervisor']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $veiculoId = (int)($_POST['veiculo_id'] ?? 0);
            $tecnicoId = (int)($_POST['tecnico_id'] ?? 0);
            $motivo = trim($_POST['motivo_servico'] ?? '');
            $observacao = trim($_POST['observacao_motivo'] ?? '');
            $itemReparoId = !empty($_POST['item_reparo_id']) ? (int)$_POST['item_reparo_id'] : null;
            $dataAgendamento = !empty($_POST['data_agendamento']) ? $_POST['data_agendamento'] : null;
            $duracaoMinutos = FaixaHora::sanitizeDuracao($_POST['duracao_minutos'] ?? 60);
            $localServico = FaixaHora::sanitizeLocalServico($_POST['local_servico'] ?? 'Interno');

            if (!$veiculoId) {
                $_SESSION['flash_error'] = 'Veículo inválido.';
                $this->redirect('/veiculos');
            }

            if (empty($motivo) || !in_array($motivo, ['Novo Serviço', 'Refazer'], true)) {
                $_SESSION['flash_error'] = "O motivo do serviço ('Novo Serviço' ou 'Refazer') é obrigatório.";
                $this->redirect('/veiculos/novo-servico/' . $veiculoId);
            }

            if (empty($observacao)) {
                $_SESSION['flash_error'] = 'A observação complementar é obrigatória para novos serviços ou retrabalhos.';
                $this->redirect('/veiculos/novo-servico/' . $veiculoId);
            }

            if (!$tecnicoId) {
                $_SESSION['flash_error'] = 'Selecione o técnico responsável.';
                $this->redirect('/veiculos/novo-servico/' . $veiculoId);
            }

            if (!$itemReparoId || !ItemReparo::findById($itemReparoId)) {
                $_SESSION['flash_error'] = 'A seleção do Item de Serviço Alvo é obrigatória.';
                $this->redirect('/veiculos/novo-servico/' . $veiculoId);
            }

            if ($dataAgendamento) {
                $disp = FaixaHora::validarDisponibilidadeTecnico($tecnicoId, $dataAgendamento, null, $duracaoMinutos);
                if (!$disp['ok']) {
                    $_SESSION['flash_error'] = $disp['error'];
                    $this->redirect('/veiculos/novo-servico/' . $veiculoId);
                }
            }

            $veiculo = Veiculo::findById($veiculoId);
            if (!$veiculo) {
                $_SESSION['flash_error'] = 'Veículo não encontrado.';
                $this->redirect('/veiculos');
            }

            $resolvedItemId = $itemReparoId ?: (!empty($veiculo['item_reparo_id']) ? (int)$veiculo['item_reparo_id'] : null);

            // Atualiza apenas item alvo e agendamento, preservando todos os demais dados do veículo
            Veiculo::updateServiceSchedule($veiculoId, $resolvedItemId, $dataAgendamento, $tecnicoId, $duracaoMinutos, $localServico);

            $status = !empty($dataAgendamento) ? 'Agendado' : 'Em Andamento';

            Vistoria::create(
                $veiculoId,
                $tecnicoId,
                $dataAgendamento,
                $status,
                $motivo,
                $observacao,
                $resolvedItemId,
                $duracaoMinutos,
                $localServico
            );

            $_SESSION['flash_success'] = 'Novo serviço registrado no histórico do veículo com sucesso!';
            $this->redirect('/veiculos/visualizar/' . $veiculoId);
        }
    }
}
