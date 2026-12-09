<?php

namespace app\Models;

use app\Core\Model;

class Usuario extends Model {
    public static function findByLogin(string $login): ?array {
        $db = self::getDb();
        $stmt = $db->prepare("SELECT * FROM usuarios WHERE login = :login LIMIT 1");
        $stmt->bindValue(':login', $login);
        $stmt->execute();
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function findById(int $id, bool $onlyActive = false): ?array {
        $db = self::getDb();
        $sql = "SELECT * FROM usuarios WHERE id = :id";
        if ($onlyActive) {
            $sql .= " AND ativo = 1";
        }
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function all(bool $includeAdminProfiles = true): array {
        $db = self::getDb();
        $sql = "
            SELECT u.*,
                   fh.nome as faixa_horas_nome,
                   fh.ativo as faixa_horas_ativo,
                   COALESCE(pa.nome, u.perfil_acesso) as perfil_nome_atual,
                   COALESCE(pa.ativo, 1) as perfil_ativo,
                   EXISTS (
                       SELECT 1 FROM perfil_permissoes pp
                       WHERE pp.perfil_id = u.perfil_id AND pp.permissao = 'servicos.atuar_tecnico'
                   ) as atua_como_tecnico
            FROM usuarios u
            LEFT JOIN faixas_horas fh ON u.faixa_horas_id = fh.id
            LEFT JOIN perfis_acesso pa ON u.perfil_id = pa.id
        ";

        if (!$includeAdminProfiles) {
            $sql .= "
                WHERE COALESCE(pa.is_admin_master, 0) = 0
                  AND NOT EXISTS (
                      SELECT 1 FROM perfil_permissoes pp2
                      WHERE pp2.perfil_id = u.perfil_id
                        AND pp2.permissao IN ('perfis.gerenciar', 'usuarios.gerenciar_admin')
                  )
            ";
        }

        $sql .= " ORDER BY u.nome_completo";
        return $db->query($sql)->fetchAll();
    }

    public static function getActiveTecnicos(?int $specificId = null): array {
        $db = self::getDb();
        if ($specificId !== null) {
            $stmt = $db->prepare("
                SELECT u.id, u.nome_completo, u.faixa_horas_id, fh.nome as faixa_horas_nome
                FROM usuarios u
                LEFT JOIN faixas_horas fh ON u.faixa_horas_id = fh.id
                WHERE u.id = :id AND u.ativo = 1
            ");
            $stmt->execute([':id' => $specificId]);
            return $stmt->fetchAll();
        }

        // Qualquer usuário ativo cujo perfil ativo possua a permissão 'servicos.atuar_tecnico'
        return $db->query("
            SELECT u.id, u.nome_completo, u.faixa_horas_id, fh.nome as faixa_horas_nome
            FROM usuarios u
            JOIN perfis_acesso pa ON u.perfil_id = pa.id AND pa.ativo = 1
            JOIN perfil_permissoes pp ON pp.perfil_id = pa.id AND pp.permissao = 'servicos.atuar_tecnico'
            LEFT JOIN faixas_horas fh ON u.faixa_horas_id = fh.id
            WHERE u.ativo = 1
            ORDER BY u.nome_completo
        ")->fetchAll();
    }

    public static function create(array $data): bool {
        $db = self::getDb();
        $perfilId = !empty($data['perfil_id']) ? (int)$data['perfil_id'] : null;
        $perfilNome = $data['perfil_acesso'] ?? '';

        if ($perfilId === null && $perfilNome !== '') {
            $p = PerfilAcesso::findByName($perfilNome);
            if ($p) {
                $perfilId = (int)$p['id'];
            }
        }

        $stmt = $db->prepare("
            INSERT INTO usuarios (nome_completo, email, login, senha_hash, perfil_acesso, perfil_id, faixa_horas_id, ativo)
            VALUES (:nome, :email, :login, :senha, :perfil, :perfil_id, :faixa_horas_id, :ativo)
        ");
        return $stmt->execute([
            ':nome' => $data['nome_completo'],
            ':email' => $data['email'],
            ':login' => $data['login'],
            ':senha' => $data['senha_hash'],
            ':perfil' => $perfilNome,
            ':perfil_id' => $perfilId,
            ':faixa_horas_id' => !empty($data['faixa_horas_id']) ? (int)$data['faixa_horas_id'] : null,
            ':ativo' => isset($data['ativo']) ? (int)$data['ativo'] : 1
        ]);
    }

    public static function update(int $id, array $data): bool {
        $db = self::getDb();
        $hasPassword = !empty($data['senha_hash']);
        $hasAtivo = isset($data['ativo']);
        $hasFaixa = array_key_exists('faixa_horas_id', $data);
        $hasPerfilId = array_key_exists('perfil_id', $data);

        $fields = [
            'nome_completo = :nome',
            'email = :email',
            'login = :login',
            'perfil_acesso = :perfil'
        ];
        $params = [
            ':nome' => $data['nome_completo'],
            ':email' => $data['email'],
            ':login' => $data['login'],
            ':perfil' => $data['perfil_acesso'],
            ':id' => $id
        ];

        if ($hasPerfilId) {
            $fields[] = 'perfil_id = :perfil_id';
            $params[':perfil_id'] = !empty($data['perfil_id']) ? (int)$data['perfil_id'] : null;
        }

        if ($hasFaixa) {
            $fields[] = 'faixa_horas_id = :faixa_horas_id';
            $params[':faixa_horas_id'] = !empty($data['faixa_horas_id']) ? (int)$data['faixa_horas_id'] : null;
        }

        if ($hasPassword) {
            $fields[] = 'senha_hash = :senha';
            $params[':senha'] = $data['senha_hash'];
        }

        if ($hasAtivo) {
            $fields[] = 'ativo = :ativo';
            $params[':ativo'] = (int)$data['ativo'];
        }

        $sql = "UPDATE usuarios SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }

    public static function deactivate(int $id): bool {
        $db = self::getDb();
        $stmt = $db->prepare("UPDATE usuarios SET ativo = 0 WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public static function activate(int $id): bool {
        $db = self::getDb();
        $stmt = $db->prepare("UPDATE usuarios SET ativo = 1 WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public static function updateName(int $id, string $newName): bool {
        $db = self::getDb();
        $stmt = $db->prepare("UPDATE usuarios SET nome_completo = :nome, data_alteracao = NOW() WHERE id = :id");
        return $stmt->execute([':nome' => $newName, ':id' => $id]);
    }

    public static function updatePassword(int $id, string $newPasswordHash): bool {
        $db = self::getDb();
        $stmt = $db->prepare("UPDATE usuarios SET senha_hash = :senha, data_alteracao = NOW() WHERE id = :id");
        return $stmt->execute([':senha' => $newPasswordHash, ':id' => $id]);
    }
}
