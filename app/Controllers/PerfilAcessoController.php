<?php

namespace app\Controllers;

use app\Core\Controller;
use app\Models\PerfilAcesso;
use PDOException;

class PerfilAcessoController extends Controller {
    public function index() {
        $this->requireLogin();
        $this->requirePermission('perfis.gerenciar');

        $perfis = PerfilAcesso::all();
        $totalPermissoesSistema = count(PerfilAcesso::getAllPermissionKeys());

        $data = [
            'pageTitle' => 'Perfis de Acesso e Permissões',
            'perfis' => $perfis,
            'totalPermissoesSistema' => $totalPermissoesSistema,
        ];

        $this->view('layout/header', $data);
        $this->view('perfis_acesso/index', $data);
        $this->view('layout/footer');
    }

    public function create() {
        $this->requireLogin();
        $this->requirePermission('perfis.gerenciar');

        $perfisModelo = PerfilAcesso::all();
        $copiarDeId = !empty($_GET['copiar_de']) ? (int)$_GET['copiar_de'] : null;
        $perfilBase = $copiarDeId ? PerfilAcesso::findById($copiarDeId) : null;

        $data = [
            'pageTitle' => $perfilBase ? ('Clonar Perfil: ' . $perfilBase['nome']) : 'Novo Perfil de Acesso',
            'catalogo' => PerfilAcesso::getCatalogoPermissoes(),
            'perfisModelo' => $perfisModelo,
            'perfilBase' => $perfilBase,
        ];

        $this->view('layout/header', $data);
        $this->view('perfis_acesso/novo', $data);
        $this->view('layout/footer');
    }

    public function store() {
        $this->requireLogin();
        $this->requirePermission('perfis.gerenciar');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nome = trim($_POST['nome'] ?? '');
            $descricao = trim($_POST['descricao'] ?? '') ?: null;
            $permissoes = isset($_POST['permissoes']) && is_array($_POST['permissoes']) ? $_POST['permissoes'] : [];

            $nomeLen = function_exists('mb_strlen') ? mb_strlen($nome, 'UTF-8') : strlen($nome);
            if ($nomeLen < 2) {
                $_SESSION['flash_error'] = 'Informe um nome válido para o perfil (mínimo 2 caracteres).';
                $this->redirect('/perfis/novo');
            }

            $cleanPerms = PerfilAcesso::sanitizePermissoes($permissoes);
            if (empty($cleanPerms)) {
                $_SESSION['flash_error'] = 'Selecione pelo menos uma permissão para o perfil.';
                $this->redirect('/perfis/novo');
            }

            try {
                PerfilAcesso::create($nome, $descricao, $cleanPerms);
                $_SESSION['flash_success'] = "Perfil '{$nome}' criado com sucesso! Agora você já pode atribuí-lo aos usuários.";
                $this->redirect('/perfis');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $_SESSION['flash_error'] = "Já existe um perfil de acesso cadastrado com o nome '{$nome}'.";
                } else {
                    error_log('[PerfilAcessoController::store] ' . $e->getMessage());
                    $_SESSION['flash_error'] = 'Erro ao criar perfil de acesso. Tente novamente.';
                }
                $this->redirect('/perfis/novo');
            }
        }
    }

    public function edit($id) {
        $this->requireLogin();
        $this->requirePermission('perfis.gerenciar');

        $perfil = PerfilAcesso::findById((int)$id);
        if (!$perfil) {
            $_SESSION['flash_error'] = 'Perfil de acesso não encontrado.';
            $this->redirect('/perfis');
        }

        $perfisModelo = PerfilAcesso::all();

        $data = [
            'pageTitle' => 'Editar Perfil de Acesso: ' . $perfil['nome'],
            'perfil' => $perfil,
            'catalogo' => PerfilAcesso::getCatalogoPermissoes(),
            'perfisModelo' => $perfisModelo,
        ];

        $this->view('layout/header', $data);
        $this->view('perfis_acesso/editar', $data);
        $this->view('layout/footer');
    }

    public function update() {
        $this->requireLogin();
        $this->requirePermission('perfis.gerenciar');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            $atual = PerfilAcesso::findById($id);
            if (!$atual) {
                $_SESSION['flash_error'] = 'Perfil de acesso não encontrado.';
                $this->redirect('/perfis');
            }

            $nome = trim($_POST['nome'] ?? '');
            $descricao = trim($_POST['descricao'] ?? '') ?: null;
            $ativo = isset($_POST['ativo']) ? (int)$_POST['ativo'] : (int)$atual['ativo'];
            $permissoes = isset($_POST['permissoes']) && is_array($_POST['permissoes']) ? $_POST['permissoes'] : [];

            $nomeLen = function_exists('mb_strlen') ? mb_strlen($nome, 'UTF-8') : strlen($nome);
            if ($nomeLen < 2) {
                $_SESSION['flash_error'] = 'Informe um nome válido para o perfil (mínimo 2 caracteres).';
                $this->redirect('/perfis/editar/' . $id);
            }

            $cleanPerms = PerfilAcesso::sanitizePermissoes($permissoes);
            if (empty($cleanPerms) && empty($atual['is_admin_master'])) {
                $_SESSION['flash_error'] = 'Selecione pelo menos uma permissão para o perfil.';
                $this->redirect('/perfis/editar/' . $id);
            }

            try {
                PerfilAcesso::update($id, $nome, $descricao, $ativo, $cleanPerms);
                $_SESSION['flash_success'] = "Perfil '{$nome}' atualizado com sucesso! As permissões já estão em vigor.";
                $this->redirect('/perfis');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $_SESSION['flash_error'] = "Já existe outro perfil com o nome '{$nome}'.";
                } else {
                    error_log('[PerfilAcessoController::update] ' . $e->getMessage());
                    $_SESSION['flash_error'] = 'Erro ao atualizar perfil de acesso. Tente novamente.';
                }
                $this->redirect('/perfis/editar/' . $id);
            }
        }
    }

    public function deactivate($id) {
        $this->requireLogin();
        $this->requirePermission('perfis.gerenciar');

        $id = (int)$id;
        $perfil = PerfilAcesso::findById($id);
        if (!$perfil) {
            $_SESSION['flash_error'] = 'Perfil de acesso não encontrado.';
            $this->redirect('/perfis');
        }

        if (!empty($perfil['is_admin_master'])) {
            $_SESSION['flash_error'] = 'O perfil Administrador principal não pode ser desativado.';
            $this->redirect('/perfis');
        }

        PerfilAcesso::deactivate($id);
        $_SESSION['flash_success'] = "Perfil '{$perfil['nome']}' desativado com sucesso.";
        $this->redirect('/perfis');
    }

    public function activate($id) {
        $this->requireLogin();
        $this->requirePermission('perfis.gerenciar');

        $id = (int)$id;
        $perfil = PerfilAcesso::findById($id);
        if ($perfil) {
            PerfilAcesso::activate($id);
            $_SESSION['flash_success'] = "Perfil '{$perfil['nome']}' reativado com sucesso.";
        }
        $this->redirect('/perfis');
    }
}
