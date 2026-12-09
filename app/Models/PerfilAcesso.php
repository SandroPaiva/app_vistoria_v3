<?php

namespace app\Models;

use app\Core\Model;
use Exception;

class PerfilAcesso extends Model {
    /**
     * Catálogo completo de módulos e permissões granulares do sistema.
     */
    public static function getCatalogoPermissoes(): array {
        return [
            'dashboard' => [
                'titulo' => 'Dashboard e Calendário',
                'icone' => 'fa-chart-pie',
                'descricao' => 'Controle de acesso ao painel inicial, calendário e indicadores.',
                'permissoes' => [
                    'dashboard.ver' => [
                        'label' => 'Visualizar Dashboard',
                        'hint' => 'Permite acessar o painel inicial e calendário de agendamentos.',
                    ],
                    'dashboard.visao_geral' => [
                        'label' => 'Visão Gerencial Completa',
                        'hint' => 'Exibe todos os serviços e veículos da loja. Sem esta permissão, exibe apenas os serviços do próprio usuário.',
                    ],
                ],
            ],
            'servicos' => [
                'titulo' => 'Serviços e Vistorias',
                'icone' => 'fa-clipboard-list',
                'descricao' => 'Acompanhamento de agenda, execução em campo, laudos e atuação técnica.',
                'permissoes' => [
                    'servicos.ver_proprios' => [
                        'label' => 'Visualizar Próprios Serviços',
                        'hint' => 'Permite ver a lista e escala dos serviços atribuídos ao usuário logado.',
                    ],
                    'servicos.ver_todos' => [
                        'label' => 'Visualizar Todos os Serviços da Equipe',
                        'hint' => 'Permite visualizar e acompanhar os serviços de todos os técnicos.',
                    ],
                    'servicos.criar' => [
                        'label' => 'Criar / Agendar Novo Serviço',
                        'hint' => 'Permite abrir novos atendimentos e agendamentos avulsos (/vistorias/nova).',
                    ],
                    'servicos.executar' => [
                        'label' => 'Executar e Concluir Vistorias',
                        'hint' => 'Permite iniciar serviços, salvar rascunhos, enviar fotos, capturar GPS, coletar assinatura e concluir.',
                    ],
                    'servicos.cancelar' => [
                        'label' => 'Cancelar Serviços',
                        'hint' => 'Permite cancelar atendimentos agendados ou em andamento informando motivo.',
                    ],
                    'servicos.pdf' => [
                        'label' => 'Visualizar / Imprimir Laudo PDF',
                        'hint' => 'Permite abrir e imprimir o relatório técnico A4 dos serviços.',
                    ],
                    'servicos.atuar_tecnico' => [
                        'label' => 'Atuar como Técnico em Campo (Faixa de Horas)',
                        'hint' => 'Habilita a seleção de Faixa de Horas no cadastro do usuário e permite designá-lo como técnico nos agendamentos (ideal para Técnico ou Supervisor que também executa serviços).',
                    ],
                ],
            ],
            'veiculos' => [
                'titulo' => 'Veículos e Dossiê',
                'icone' => 'fa-car',
                'descricao' => 'Cadastro da frota, agendamentos no veículo e histórico de atendimentos.',
                'permissoes' => [
                    'veiculos.ver' => [
                        'label' => 'Visualizar Veículos e Histórico',
                        'hint' => 'Permite consultar a listagem de veículos e abrir o dossiê completo.',
                    ],
                    'veiculos.criar' => [
                        'label' => 'Cadastrar Novo Veículo e Agendamento',
                        'hint' => 'Permite cadastrar veículos e criar o agendamento inicial.',
                    ],
                    'veiculos.editar' => [
                        'label' => 'Editar Veículo e Reagendar',
                        'hint' => 'Permite alterar dados cadastrais do veículo e reagendar o atendimento.',
                    ],
                    'veiculos.status' => [
                        'label' => 'Ativar / Desativar Veículos',
                        'hint' => 'Permite desativar ou reativar veículos no catálogo.',
                    ],
                    'veiculos.novo_servico' => [
                        'label' => 'Abrir Novo Serviço / Refazer',
                        'hint' => 'Permite registrar novos atendimentos ou retrabalhos em veículos com histórico.',
                    ],
                ],
            ],
            'itens' => [
                'titulo' => 'Itens de Serviço',
                'icone' => 'fa-tools',
                'descricao' => 'Catálogo de tipos de reparo e classificações de vidros.',
                'permissoes' => [
                    'itens.ver' => [
                        'label' => 'Visualizar Itens de Serviço',
                        'hint' => 'Permite consultar o catálogo de vidros e reparos.',
                    ],
                    'itens.criar' => [
                        'label' => 'Cadastrar Novo Item',
                        'hint' => 'Permite incluir novos itens no catálogo de serviço.',
                    ],
                    'itens.editar' => [
                        'label' => 'Editar Itens de Serviço',
                        'hint' => 'Permite alterar os itens cadastrados.',
                    ],
                    'itens.status' => [
                        'label' => 'Ativar / Desativar Itens',
                        'hint' => 'Permite inativar ou reativar itens do catálogo.',
                    ],
                ],
            ],
            'faixas' => [
                'titulo' => 'Faixas de Horas e Turnos',
                'icone' => 'fa-clock',
                'descricao' => 'Escalas por dia da semana, horários de serviço, hora extra e intervalos.',
                'permissoes' => [
                    'faixas.ver' => [
                        'label' => 'Visualizar Faixas de Horas',
                        'hint' => 'Permite consultar turnos e horários configurados.',
                    ],
                    'faixas.criar' => [
                        'label' => 'Cadastrar Nova Faixa de Horas',
                        'hint' => 'Permite criar novos turnos e escalas de horário.',
                    ],
                    'faixas.editar' => [
                        'label' => 'Editar Faixas de Horas',
                        'hint' => 'Permite alterar dias da semana, intervalos e horas extras.',
                    ],
                    'faixas.status' => [
                        'label' => 'Ativar / Desativar Faixas de Horas',
                        'hint' => 'Permite desativar ou reativar faixas cadastradas.',
                    ],
                ],
            ],
            'usuarios' => [
                'titulo' => 'Gestão de Usuários',
                'icone' => 'fa-users',
                'descricao' => 'Administração de contas de colaboradores e atribuição de perfis.',
                'permissoes' => [
                    'usuarios.ver' => [
                        'label' => 'Visualizar Usuários',
                        'hint' => 'Permite consultar a listagem de usuários da unidade.',
                    ],
                    'usuarios.criar' => [
                        'label' => 'Cadastrar Novos Usuários',
                        'hint' => 'Permite criar novos logins e vincular perfis de acesso.',
                    ],
                    'usuarios.editar' => [
                        'label' => 'Editar Usuários',
                        'hint' => 'Permite alterar dados, senha, perfil e faixa de horas de usuários.',
                    ],
                    'usuarios.status' => [
                        'label' => 'Ativar / Desativar Usuários',
                        'hint' => 'Permite bloquear ou reativar o acesso de colaboradores.',
                    ],
                    'usuarios.gerenciar_admin' => [
                        'label' => 'Gerenciar Perfis Administrativos',
                        'hint' => 'Permite visualizar, criar e editar usuários com perfil Administrador ou com gestão de perfis.',
                    ],
                ],
            ],
            'perfis' => [
                'titulo' => 'Perfis de Acesso (RBAC)',
                'icone' => 'fa-user-shield',
                'descricao' => 'Criação, clonagem e personalização granular de permissões por perfil.',
                'permissoes' => [
                    'perfis.gerenciar' => [
                        'label' => 'Gerenciar Perfis de Acesso e Permissões',
                        'hint' => 'Permite criar, clonar, editar e personalizar as permissões de todos os perfis do sistema.',
                    ],
                ],
            ],
            'empresa' => [
                'titulo' => 'Configurações da Empresa',
                'icone' => 'fa-building',
                'descricao' => 'Personalização da marca (white-label), logotipo, endereço, CNPJ, redes sociais e tela de login.',
                'permissoes' => [
                    'empresa.gerenciar' => [
                        'label' => 'Gerenciar Dados e Identidade da Empresa',
                        'hint' => 'Permite configurar nome, logo PNG, endereço/Google Maps, CNPJ, redes sociais e imagens de fundo da tela de login.',
                    ],
                ],
            ],
        ];
    }

    public static function getAllPermissionKeys(): array {
        $keys = [];
        foreach (self::getCatalogoPermissoes() as $mod) {
            foreach (array_keys($mod['permissoes']) as $permKey) {
                $keys[] = $permKey;
            }
        }
        return $keys;
    }

    public static function sanitizePermissoes(array $raw): array {
        $validKeys = array_flip(self::getAllPermissionKeys());
        $clean = [];
        foreach ($raw as $p) {
            $p = trim((string)$p);
            if ($p !== '' && isset($validKeys[$p])) {
                $clean[$p] = $p;
            }
        }
        return array_values($clean);
    }

    public static function all(): array {
        $db = self::getDb();
        $perfis = $db->query("
            SELECT p.*,
                   (SELECT COUNT(*) FROM usuarios u WHERE u.perfil_id = p.id) as total_usuarios,
                   (SELECT COUNT(*) FROM usuarios u WHERE u.perfil_id = p.id AND u.ativo = 1) as total_usuarios_ativos
            FROM perfis_acesso p
            ORDER BY p.is_admin_master DESC, p.is_sistema DESC, p.nome ASC
        ")->fetchAll();

        foreach ($perfis as &$p) {
            $p['permissoes'] = self::getPermissoesByPerfilId((int)$p['id']);
            $p['total_permissoes'] = count($p['permissoes']);
            $p['is_tecnico'] = in_array('servicos.atuar_tecnico', $p['permissoes'], true);
            $p['is_admin_profile'] = self::isAdminProfile($p);
        }
        unset($p);

        return $perfis;
    }

    public static function allActive(bool $includeAdminProfiles = true): array {
        $db = self::getDb();
        $perfis = $db->query("
            SELECT * FROM perfis_acesso
            WHERE ativo = 1
            ORDER BY is_admin_master DESC, is_sistema DESC, nome ASC
        ")->fetchAll();

        $resultado = [];
        foreach ($perfis as $p) {
            $p['permissoes'] = self::getPermissoesByPerfilId((int)$p['id']);
            $p['is_tecnico'] = in_array('servicos.atuar_tecnico', $p['permissoes'], true);
            $p['is_admin_profile'] = self::isAdminProfile($p);

            if (!$includeAdminProfiles && $p['is_admin_profile']) {
                continue;
            }
            $resultado[] = $p;
        }
        return $resultado;
    }

    public static function findById(int $id): ?array {
        $db = self::getDb();
        $stmt = $db->prepare("SELECT * FROM perfis_acesso WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $p = $stmt->fetch();
        if (!$p) {
            return null;
        }
        $p['permissoes'] = self::getPermissoesByPerfilId((int)$p['id']);
        $p['is_tecnico'] = in_array('servicos.atuar_tecnico', $p['permissoes'], true);
        $p['is_admin_profile'] = self::isAdminProfile($p);
        return $p;
    }

    public static function findByName(string $nome): ?array {
        $db = self::getDb();
        $stmt = $db->prepare("SELECT * FROM perfis_acesso WHERE nome = :nome LIMIT 1");
        $stmt->execute([':nome' => $nome]);
        $p = $stmt->fetch();
        if (!$p) {
            return null;
        }
        $p['permissoes'] = self::getPermissoesByPerfilId((int)$p['id']);
        $p['is_tecnico'] = in_array('servicos.atuar_tecnico', $p['permissoes'], true);
        $p['is_admin_profile'] = self::isAdminProfile($p);
        return $p;
    }

    public static function getPermissoesByPerfilId(int $perfilId): array {
        $db = self::getDb();
        $stmt = $db->prepare("SELECT permissao FROM perfil_permissoes WHERE perfil_id = :id ORDER BY permissao ASC");
        $stmt->execute([':id' => $perfilId]);
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    public static function isAdminProfile(array $perfil): bool {
        if (!empty($perfil['is_admin_master'])) {
            return true;
        }
        $perms = $perfil['permissoes'] ?? [];
        return in_array('perfis.gerenciar', $perms, true) || in_array('usuarios.gerenciar_admin', $perms, true);
    }

    public static function create(string $nome, ?string $descricao, array $permissoes): int {
        $db = self::getDb();
        $cleanPerms = self::sanitizePermissoes($permissoes);

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                INSERT INTO perfis_acesso (nome, descricao, is_sistema, is_admin_master, ativo)
                VALUES (:nome, :descricao, 0, 0, 1)
            ");
            $stmt->execute([
                ':nome' => trim($nome),
                ':descricao' => $descricao ?: null,
            ]);
            $perfilId = (int)$db->lastInsertId();

            $stmtPerm = $db->prepare("INSERT IGNORE INTO perfil_permissoes (perfil_id, permissao) VALUES (:pid, :perm)");
            foreach ($cleanPerms as $perm) {
                $stmtPerm->execute([':pid' => $perfilId, ':perm' => $perm]);
            }

            $db->commit();
            return $perfilId;
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function update(int $id, string $nome, ?string $descricao, int $ativo, array $permissoes): bool {
        $db = self::getDb();
        $atual = self::findById($id);
        if (!$atual) {
            return false;
        }

        $cleanPerms = self::sanitizePermissoes($permissoes);

        // Protege o Administrador master contra bloqueio acidental
        if (!empty($atual['is_admin_master'])) {
            $ativo = 1;
            $corePerms = array_values(array_filter(
                self::getAllPermissionKeys(),
                fn($k) => $k !== 'servicos.atuar_tecnico'
            ));
            $cleanPerms = array_values(array_unique(array_merge($corePerms, $cleanPerms)));
        }

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                UPDATE perfis_acesso
                SET nome = :nome, descricao = :descricao, ativo = :ativo
                WHERE id = :id
            ");
            $stmt->execute([
                ':nome' => trim($nome),
                ':descricao' => $descricao ?: null,
                ':ativo' => $ativo,
                ':id' => $id,
            ]);

            // Mantém usuarios.perfil_acesso sincronizado com o nome do perfil
            $stmtSyncUsers = $db->prepare("UPDATE usuarios SET perfil_acesso = :nome WHERE perfil_id = :id");
            $stmtSyncUsers->execute([':nome' => trim($nome), ':id' => $id]);

            $stmtDel = $db->prepare("DELETE FROM perfil_permissoes WHERE perfil_id = :id");
            $stmtDel->execute([':id' => $id]);

            $stmtPerm = $db->prepare("INSERT IGNORE INTO perfil_permissoes (perfil_id, permissao) VALUES (:pid, :perm)");
            foreach ($cleanPerms as $perm) {
                $stmtPerm->execute([':pid' => $id, ':perm' => $perm]);
            }

            $db->commit();
            return true;
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function deactivate(int $id): bool {
        $atual = self::findById($id);
        if (!$atual || !empty($atual['is_admin_master'])) {
            return false;
        }
        $db = self::getDb();
        $stmt = $db->prepare("UPDATE perfis_acesso SET ativo = 0 WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public static function activate(int $id): bool {
        $db = self::getDb();
        $stmt = $db->prepare("UPDATE perfis_acesso SET ativo = 1 WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Carrega e sincroniza na sessão o perfil e todas as permissões do usuário.
     * Retorna false se o perfil vinculado estiver inativo ou inexistente.
     */
    public static function loadSessionPermissions(array $user): bool {
        $perfil = null;
        if (!empty($user['perfil_id'])) {
            $perfil = self::findById((int)$user['perfil_id']);
        }
        if (!$perfil && !empty($user['perfil_acesso'])) {
            $perfil = self::findByName($user['perfil_acesso']);
        }

        if (!$perfil || (int)$perfil['ativo'] !== 1) {
            return false;
        }

        $_SESSION['user_perfil_id'] = (int)$perfil['id'];
        $_SESSION['user_profile'] = $perfil['nome'];
        $_SESSION['user_is_admin_master'] = !empty($perfil['is_admin_master']);
        $_SESSION['user_permissions'] = $perfil['permissoes'];
        return true;
    }

    /**
     * Verifica se o usuário logado possui determinada permissão.
     */
    public static function can(string $permission): bool {
        $perms = $_SESSION['user_permissions'] ?? [];
        if ($permission === 'servicos.atuar_tecnico') {
            return in_array($permission, $perms, true);
        }
        if (!empty($_SESSION['user_is_admin_master'])) {
            return true;
        }
        return in_array($permission, $perms, true);
    }

    /**
     * Verifica se o usuário logado possui ao menos uma das permissões informadas.
     */
    public static function canAny(array $permissions): bool {
        foreach ($permissions as $perm) {
            if (self::can($perm)) {
                return true;
            }
        }
        return false;
    }
}
