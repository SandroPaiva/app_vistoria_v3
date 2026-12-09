<?php

namespace app\Controllers;

use app\Core\Controller;
use app\Models\FaixaHora;
use Exception;

class FaixaHoraController extends Controller {
    public function index() {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente', 'Supervisor']);

        $faixas = FaixaHora::all();

        $data = [
            'pageTitle' => 'Faixas de Horas e Turnos',
            'faixas' => $faixas
        ];

        $this->view('layout/header', $data);
        $this->view('faixas_horas/index', $data);
        $this->view('layout/footer');
    }

    public function create() {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente', 'Supervisor']);

        $data = [
            'pageTitle' => 'Nova Faixa de Horas',
            'diasSemana' => FaixaHora::DIAS_SEMANA,
            'diasSemanaCurto' => FaixaHora::DIAS_SEMANA_CURTO,
        ];

        $this->view('layout/header', $data);
        $this->view('faixas_horas/novo', $data);
        $this->view('layout/footer');
    }

    public function store() {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente', 'Supervisor']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nome = trim($_POST['nome'] ?? '');
            $descricao = trim($_POST['descricao'] ?? '') ?: null;
            $diasRaw = $_POST['dias_semana'] ?? [];
            $blocosPorDiaRaw = $this->extractBlocosPorDiaFromPost();

            $validation = FaixaHora::validatePayload($nome, is_array($diasRaw) ? $diasRaw : [], $blocosPorDiaRaw);

            if (!$validation['valid']) {
                $_SESSION['flash_error'] = implode(' ', $validation['errors']);
                $this->redirect('/faixas-horas/novo');
            }

            try {
                FaixaHora::create([
                    'nome' => $nome,
                    'descricao' => $descricao,
                    'dias_semana' => $validation['dias_csv'],
                    'ativo' => 1,
                ], $validation['blocos_por_dia']);

                $_SESSION['flash_success'] = 'Faixa de horas cadastrada com sucesso!';
                $this->redirect('/faixas-horas');
            } catch (Exception $e) {
                error_log('[FaixaHoraController::store] ' . $e->getMessage());
                $_SESSION['flash_error'] = 'Erro ao salvar faixa de horas. Tente novamente.';
                $this->redirect('/faixas-horas/novo');
            }
        }
    }

    public function edit($id) {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente', 'Supervisor']);

        $faixa = FaixaHora::findById((int)$id);
        if (!$faixa) {
            $_SESSION['flash_error'] = 'Faixa de horas não encontrada.';
            $this->redirect('/faixas-horas');
        }

        $data = [
            'pageTitle' => 'Editar Faixa de Horas',
            'faixa' => $faixa,
            'diasSemana' => FaixaHora::DIAS_SEMANA,
            'diasSemanaCurto' => FaixaHora::DIAS_SEMANA_CURTO,
        ];

        $this->view('layout/header', $data);
        $this->view('faixas_horas/editar', $data);
        $this->view('layout/footer');
    }

    public function update() {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente', 'Supervisor']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            $faixaAtual = FaixaHora::findById($id);
            if (!$faixaAtual) {
                $_SESSION['flash_error'] = 'Faixa de horas não encontrada.';
                $this->redirect('/faixas-horas');
            }

            $nome = trim($_POST['nome'] ?? '');
            $descricao = trim($_POST['descricao'] ?? '') ?: null;
            $diasRaw = $_POST['dias_semana'] ?? [];
            $ativo = isset($_POST['ativo']) ? (int)$_POST['ativo'] : (int)$faixaAtual['ativo'];
            $blocosPorDiaRaw = $this->extractBlocosPorDiaFromPost();

            $validation = FaixaHora::validatePayload($nome, is_array($diasRaw) ? $diasRaw : [], $blocosPorDiaRaw);

            if (!$validation['valid']) {
                $_SESSION['flash_error'] = implode(' ', $validation['errors']);
                $this->redirect('/faixas-horas/editar/' . $id);
            }

            try {
                FaixaHora::update($id, [
                    'nome' => $nome,
                    'descricao' => $descricao,
                    'dias_semana' => $validation['dias_csv'],
                    'ativo' => $ativo,
                ], $validation['blocos_por_dia']);

                $_SESSION['flash_success'] = 'Faixa de horas atualizada com sucesso!';
                $this->redirect('/faixas-horas');
            } catch (Exception $e) {
                error_log('[FaixaHoraController::update] ' . $e->getMessage());
                $_SESSION['flash_error'] = 'Erro ao atualizar faixa de horas. Tente novamente.';
                $this->redirect('/faixas-horas/editar/' . $id);
            }
        }
    }

    public function deactivate($id) {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente', 'Supervisor']);

        FaixaHora::deactivate((int)$id);
        $_SESSION['flash_success'] = 'Faixa de horas desativada com sucesso.';
        $this->redirect('/faixas-horas');
    }

    public function activate($id) {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente', 'Supervisor']);

        FaixaHora::activate((int)$id);
        $_SESSION['flash_success'] = 'Faixa de horas reativada com sucesso.';
        $this->redirect('/faixas-horas');
    }

    public function tecnicosDisponiveis() {
        $this->requireLogin();
        header('Content-Type: application/json; charset=utf-8');

        $dataAgendamento = trim($_GET['data_agendamento'] ?? '');
        $ignoreVistoriaId = !empty($_GET['ignore_vistoria_id']) ? (int)$_GET['ignore_vistoria_id'] : null;
        $duracaoMinutos = FaixaHora::sanitizeDuracao($_GET['duracao_minutos'] ?? 60);

        if ($dataAgendamento === '') {
            echo json_encode([
                'valid' => false,
                'dia_permitido' => true,
                'horario_permitido' => true,
                'tecnicos' => [],
                'mensagem' => 'Selecione uma data e horário para verificar os técnicos disponíveis.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $result = FaixaHora::getAvailableTecnicosForDateTime($dataAgendamento, $ignoreVistoriaId, $duracaoMinutos);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Lê o JSON serializado (blocos_por_dia_json) enviado pelo editor por dia da semana.
     */
    private function extractBlocosPorDiaFromPost(): array {
        $jsonRaw = $_POST['blocos_por_dia_json'] ?? '';
        if (is_string($jsonRaw) && trim($jsonRaw) !== '') {
            $decoded = json_decode($jsonRaw, true);
            if (is_array($decoded)) {
                $porDia = [];
                foreach ($decoded as $diaKey => $lista) {
                    if (is_numeric($diaKey) && is_array($lista)) {
                        $d = (int)$diaKey;
                        if ($d >= 0 && $d <= 6) {
                            $porDia[$d] = $lista;
                        }
                    }
                }
                return $porDia;
            }
        }
        return [];
    }
}
