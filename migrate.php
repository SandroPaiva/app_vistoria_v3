<?php
/**
 * Script de migração de banco de dados (uso exclusivo via CLI).
 * Execute: php migrate.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Acesso negado. Este script deve ser executado apenas via linha de comando (CLI).');
}

define('BASE_PATH', __DIR__);

require_once BASE_PATH . '/app/Core/Env.php';
require_once BASE_PATH . '/app/Core/Database.php';

\app\Core\Env::load(BASE_PATH . '/.env');
date_default_timezone_set(getenv('APP_TIMEZONE') ?: ($_ENV['APP_TIMEZONE'] ?? 'America/Sao_Paulo'));

$pdo = \app\Core\Database::getInstance()->getConnection();

function tableExists(PDO $pdo, string $table): bool {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tbl
    ");
    $stmt->execute([':tbl' => $table]);
    return (int)$stmt->fetchColumn() > 0;
}

function columnExists(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tbl AND COLUMN_NAME = :col
    ");
    $stmt->execute([':tbl' => $table, ':col' => $column]);
    return (int)$stmt->fetchColumn() > 0;
}

function indexExists(PDO $pdo, string $table, string $indexName): bool {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tbl AND INDEX_NAME = :idx
    ");
    $stmt->execute([':tbl' => $table, ':idx' => $indexName]);
    return (int)$stmt->fetchColumn() > 0;
}

$applied = 0;

if (!tableExists($pdo, 'perfis_acesso')) {
    $pdo->exec("
        CREATE TABLE perfis_acesso (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(100) NOT NULL,
            descricao VARCHAR(255) NULL,
            is_sistema TINYINT(1) NOT NULL DEFAULT 0,
            is_admin_master TINYINT(1) NOT NULL DEFAULT 0,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            data_alteracao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_perfis_acesso_nome (nome),
            INDEX idx_perfis_acesso_ativo (ativo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "[OK] Tabela perfis_acesso criada.\n";
    $applied++;
}

if (!tableExists($pdo, 'perfil_permissoes')) {
    $pdo->exec("
        CREATE TABLE perfil_permissoes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            perfil_id INT NOT NULL,
            permissao VARCHAR(80) NOT NULL,
            UNIQUE KEY uk_perfil_permissao (perfil_id, permissao),
            INDEX idx_perfil_permissoes_perm (permissao),
            CONSTRAINT fk_perfil_permissoes_perfil
                FOREIGN KEY (perfil_id) REFERENCES perfis_acesso(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "[OK] Tabela perfil_permissoes criada.\n";
    $applied++;
}

// Seed idempotente dos 4 perfis padrão e suas permissões iniciais
$defaultProfiles = [
    [
        'nome' => 'Administrador',
        'descricao' => 'Acesso total ao sistema, gestão de usuários e personalização de perfis de acesso.',
        'is_sistema' => 1,
        'is_admin_master' => 1,
        'permissoes' => [
            'dashboard.ver', 'dashboard.visao_geral',
            'servicos.ver_proprios', 'servicos.ver_todos', 'servicos.criar', 'servicos.executar', 'servicos.cancelar', 'servicos.pdf',
            'veiculos.ver', 'veiculos.criar', 'veiculos.editar', 'veiculos.status', 'veiculos.novo_servico',
            'itens.ver', 'itens.criar', 'itens.editar', 'itens.status',
            'faixas.ver', 'faixas.criar', 'faixas.editar', 'faixas.status',
            'usuarios.ver', 'usuarios.criar', 'usuarios.editar', 'usuarios.status', 'usuarios.gerenciar_admin',
            'perfis.gerenciar',
            'empresa.gerenciar',
        ],
    ],
    [
        'nome' => 'Gerente',
        'descricao' => 'Gestão operacional completa e administração de supervisores e técnicos.',
        'is_sistema' => 1,
        'is_admin_master' => 0,
        'permissoes' => [
            'dashboard.ver', 'dashboard.visao_geral',
            'servicos.ver_proprios', 'servicos.ver_todos', 'servicos.criar', 'servicos.executar', 'servicos.cancelar', 'servicos.pdf',
            'veiculos.ver', 'veiculos.criar', 'veiculos.editar', 'veiculos.status', 'veiculos.novo_servico',
            'itens.ver', 'itens.criar', 'itens.editar', 'itens.status',
            'faixas.ver', 'faixas.criar', 'faixas.editar', 'faixas.status',
            'usuarios.ver', 'usuarios.criar', 'usuarios.editar', 'usuarios.status',
        ],
    ],
    [
        'nome' => 'Supervisor',
        'descricao' => 'Gestão de veículos, agendamentos, serviços, itens de serviço e faixas de horas.',
        'is_sistema' => 1,
        'is_admin_master' => 0,
        'permissoes' => [
            'dashboard.ver', 'dashboard.visao_geral',
            'servicos.ver_proprios', 'servicos.ver_todos', 'servicos.criar', 'servicos.executar', 'servicos.cancelar', 'servicos.pdf',
            'veiculos.ver', 'veiculos.criar', 'veiculos.editar', 'veiculos.status', 'veiculos.novo_servico',
            'itens.ver', 'itens.criar', 'itens.editar', 'itens.status',
            'faixas.ver', 'faixas.criar', 'faixas.editar', 'faixas.status',
        ],
    ],
    [
        'nome' => 'Técnico',
        'descricao' => 'Execução de serviços em campo vinculados à sua escala e faixa de horas.',
        'is_sistema' => 1,
        'is_admin_master' => 0,
        'permissoes' => [
            'dashboard.ver',
            'servicos.ver_proprios', 'servicos.executar', 'servicos.cancelar', 'servicos.pdf', 'servicos.atuar_tecnico',
        ],
    ],
];

$stmtFindPerfil = $pdo->prepare("SELECT id FROM perfis_acesso WHERE nome = :nome LIMIT 1");
$stmtInsPerfil = $pdo->prepare("INSERT INTO perfis_acesso (nome, descricao, is_sistema, is_admin_master, ativo) VALUES (:nome, :desc, :sis, :master, 1)");
$stmtInsPerm = $pdo->prepare("INSERT IGNORE INTO perfil_permissoes (perfil_id, permissao) VALUES (:pid, :perm)");

foreach ($defaultProfiles as $dp) {
    $stmtFindPerfil->execute([':nome' => $dp['nome']]);
    $existingId = $stmtFindPerfil->fetchColumn();
    if (!$existingId) {
        $stmtInsPerfil->execute([
            ':nome' => $dp['nome'],
            ':desc' => $dp['descricao'],
            ':sis' => $dp['is_sistema'],
            ':master' => $dp['is_admin_master'],
        ]);
        $pid = (int)$pdo->lastInsertId();
        foreach ($dp['permissoes'] as $perm) {
            $stmtInsPerm->execute([':pid' => $pid, ':perm' => $perm]);
        }
        echo "[OK] Perfil padrão '{$dp['nome']}' criado com " . count($dp['permissoes']) . " permissões.\n";
        $applied++;
    }
}

// Garante permissão empresa.gerenciar no perfil Administrador master existente
$adminMasterId = $pdo->query("SELECT id FROM perfis_acesso WHERE is_admin_master = 1 LIMIT 1")->fetchColumn();
if ($adminMasterId) {
    $stmtCheckEmpPerm = $pdo->prepare("SELECT COUNT(*) FROM perfil_permissoes WHERE perfil_id = :pid AND permissao = 'empresa.gerenciar'");
    $stmtCheckEmpPerm->execute([':pid' => (int)$adminMasterId]);
    if ((int)$stmtCheckEmpPerm->fetchColumn() === 0) {
        $stmtInsPerm->execute([':pid' => (int)$adminMasterId, ':perm' => 'empresa.gerenciar']);
        echo "[OK] Permissão 'empresa.gerenciar' concedida ao Administrador.\n";
        $applied++;
    }
}

if (!tableExists($pdo, 'empresa_config')) {
    $pdo->exec("
        CREATE TABLE empresa_config (
            id INT PRIMARY KEY DEFAULT 1,
            nome_empresa VARCHAR(150) NULL,
            ignorar_nome TINYINT(1) NOT NULL DEFAULT 0,
            logo_path VARCHAR(255) NULL,
            ignorar_logo TINYINT(1) NOT NULL DEFAULT 0,
            cnpj VARCHAR(30) NULL,
            ignorar_cnpj TINYINT(1) NOT NULL DEFAULT 0,
            endereco VARCHAR(255) NULL,
            google_maps_url VARCHAR(500) NULL,
            ignorar_endereco TINYINT(1) NOT NULL DEFAULT 0,
            instagram_url VARCHAR(255) NULL,
            ignorar_instagram TINYINT(1) NOT NULL DEFAULT 0,
            facebook_url VARCHAR(255) NULL,
            ignorar_facebook TINYINT(1) NOT NULL DEFAULT 0,
            whatsapp_url VARCHAR(255) NULL,
            ignorar_whatsapp TINYINT(1) NOT NULL DEFAULT 0,
            linkedin_url VARCHAR(255) NULL,
            ignorar_linkedin TINYINT(1) NOT NULL DEFAULT 0,
            youtube_url VARCHAR(255) NULL,
            ignorar_youtube TINYINT(1) NOT NULL DEFAULT 0,
            site_url VARCHAR(255) NULL,
            ignorar_site TINYINT(1) NOT NULL DEFAULT 0,
            login_bg_intervalo INT NOT NULL DEFAULT 10,
            ignorar_bg_login TINYINT(1) NOT NULL DEFAULT 0,
            data_alteracao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $pdo->exec("INSERT IGNORE INTO empresa_config (id, login_bg_intervalo) VALUES (1, 10)");
    echo "[OK] Tabela empresa_config criada.\n";
    $applied++;
}

if (!tableExists($pdo, 'empresa_login_imagens')) {
    $pdo->exec("
        CREATE TABLE empresa_login_imagens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            caminho_arquivo VARCHAR(255) NOT NULL,
            ordem INT NOT NULL DEFAULT 0,
            data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_empresa_login_imagens_ordem (ordem, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "[OK] Tabela empresa_login_imagens criada.\n";
    $applied++;
}

if (!tableExists($pdo, 'faixas_horas')) {
    $pdo->exec("
        CREATE TABLE faixas_horas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(120) NOT NULL,
            descricao VARCHAR(255) NULL,
            dias_semana VARCHAR(30) NOT NULL COMMENT 'CSV de dias 0=Dom..6=Sab, ex: 1,2,3,4,5',
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            data_alteracao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_faixas_horas_ativo (ativo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "[OK] Tabela faixas_horas criada.\n";
    $applied++;
}

if (!tableExists($pdo, 'faixas_horas_blocos')) {
    $pdo->exec("
        CREATE TABLE faixas_horas_blocos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            faixa_horas_id INT NOT NULL,
            dia_semana TINYINT NOT NULL COMMENT '0=Dom, 1=Seg, 2=Ter, 3=Qua, 4=Qui, 5=Sex, 6=Sab',
            hora_inicio TIME NOT NULL,
            hora_fim TIME NOT NULL,
            tipo ENUM('Servico', 'Hora Extra', 'Intervalo') NOT NULL,
            ordem INT NOT NULL DEFAULT 0,
            INDEX idx_blocos_faixa_dia (faixa_horas_id, dia_semana, ordem),
            CONSTRAINT fk_blocos_faixa_horas
                FOREIGN KEY (faixa_horas_id) REFERENCES faixas_horas(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "[OK] Tabela faixas_horas_blocos criada.\n";
    $applied++;
} else {
    // Migração incremental: adiciona dia_semana replicando blocos antigos para cada dia da faixa
    if (!columnExists($pdo, 'faixas_horas_blocos', 'dia_semana')) {
        $pdo->exec("ALTER TABLE faixas_horas_blocos ADD COLUMN dia_semana TINYINT NULL COMMENT '0=Dom..6=Sab' AFTER faixa_horas_id");

        $faixasExistentes = $pdo->query("SELECT id, dias_semana FROM faixas_horas")->fetchAll();
        $stmtGetBlocos = $pdo->prepare("SELECT id, hora_inicio, hora_fim, tipo, ordem FROM faixas_horas_blocos WHERE faixa_horas_id = :fid AND dia_semana IS NULL ORDER BY ordem ASC, hora_inicio ASC");
        $stmtInsertBloco = $pdo->prepare("INSERT INTO faixas_horas_blocos (faixa_horas_id, dia_semana, hora_inicio, hora_fim, tipo, ordem) VALUES (:fid, :dia, :ini, :fim, :tipo, :ordem)");
        $stmtDeleteOld = $pdo->prepare("DELETE FROM faixas_horas_blocos WHERE faixa_horas_id = :fid AND dia_semana IS NULL");

        foreach ($faixasExistentes as $fx) {
            $fid = (int)$fx['id'];
            $dias = array_filter(array_map('trim', explode(',', (string)$fx['dias_semana'])), fn($d) => $d !== '' && ctype_digit($d));
            $stmtGetBlocos->execute([':fid' => $fid]);
            $oldBlocos = $stmtGetBlocos->fetchAll();

            if (!empty($oldBlocos) && !empty($dias)) {
                foreach ($dias as $d) {
                    foreach ($oldBlocos as $ob) {
                        $stmtInsertBloco->execute([
                            ':fid' => $fid,
                            ':dia' => (int)$d,
                            ':ini' => $ob['hora_inicio'],
                            ':fim' => $ob['hora_fim'],
                            ':tipo' => $ob['tipo'],
                            ':ordem' => (int)$ob['ordem'],
                        ]);
                    }
                }
                $stmtDeleteOld->execute([':fid' => $fid]);
            }
        }

        $pdo->exec("UPDATE faixas_horas_blocos SET dia_semana = 1 WHERE dia_semana IS NULL");
        $pdo->exec("ALTER TABLE faixas_horas_blocos MODIFY COLUMN dia_semana TINYINT NOT NULL COMMENT '0=Dom, 1=Seg, 2=Ter, 3=Qua, 4=Qui, 5=Sex, 6=Sab'");
        echo "[OK] Coluna faixas_horas_blocos.dia_semana adicionada e blocos existentes migrados por dia.\n";
        $applied++;
    }

    // Garante que o ENUM de tipo em faixas_horas_blocos contenha 'Hora Extra'
    $tipoCol = $pdo->query("SHOW COLUMNS FROM faixas_horas_blocos LIKE 'tipo'")->fetch();
    if ($tipoCol && strpos($tipoCol['Type'], "'Hora Extra'") === false) {
        $pdo->exec("ALTER TABLE faixas_horas_blocos MODIFY COLUMN tipo ENUM('Servico', 'Hora Extra', 'Intervalo') NOT NULL");
        echo "[OK] ENUM faixas_horas_blocos.tipo atualizado com 'Hora Extra'.\n";
        $applied++;
    }
}

$columnMigrations = [
    ['usuarios', 'perfil_id', "ALTER TABLE usuarios ADD COLUMN perfil_id INT NULL AFTER perfil_acesso"],
    ['usuarios', 'faixa_horas_id', "ALTER TABLE usuarios ADD COLUMN faixa_horas_id INT NULL AFTER perfil_id"],
    ['vistorias', 'motivo_cancelamento', "ALTER TABLE vistorias ADD COLUMN motivo_cancelamento TEXT NULL AFTER assinatura_digital"],
    ['vistorias', 'data_agendamento', "ALTER TABLE vistorias ADD COLUMN data_agendamento DATETIME NULL AFTER tecnico_id"],
    ['vistorias', 'motivo_servico', "ALTER TABLE vistorias ADD COLUMN motivo_servico VARCHAR(50) NOT NULL DEFAULT 'Primeiro Serviço' AFTER status"],
    ['vistorias', 'observacao_motivo', "ALTER TABLE vistorias ADD COLUMN observacao_motivo TEXT NULL AFTER motivo_servico"],
    ['vistorias', 'item_reparo_id', "ALTER TABLE vistorias ADD COLUMN item_reparo_id INT NULL AFTER tecnico_id"],
    ['vistorias', 'duracao_minutos', "ALTER TABLE vistorias ADD COLUMN duracao_minutos INT NOT NULL DEFAULT 60 AFTER data_agendamento"],
    ['vistorias', 'local_servico', "ALTER TABLE vistorias ADD COLUMN local_servico ENUM('Interno', 'Externo') NOT NULL DEFAULT 'Interno' AFTER duracao_minutos"],
    ['veiculos', 'data_agendamento', "ALTER TABLE veiculos ADD COLUMN data_agendamento DATETIME NULL AFTER item_reparo_id"],
    ['veiculos', 'duracao_minutos', "ALTER TABLE veiculos ADD COLUMN duracao_minutos INT NOT NULL DEFAULT 60 AFTER data_agendamento"],
    ['veiculos', 'local_servico', "ALTER TABLE veiculos ADD COLUMN local_servico ENUM('Interno', 'Externo') NOT NULL DEFAULT 'Interno' AFTER duracao_minutos"],
    ['veiculos', 'tecnico_agendado_id', "ALTER TABLE veiculos ADD COLUMN tecnico_agendado_id INT NULL AFTER local_servico"],
];

foreach ($columnMigrations as [$table, $column, $sql]) {
    if (!columnExists($pdo, $table, $column)) {
        $pdo->exec($sql);
        echo "[OK] Coluna {$table}.{$column} adicionada.\n";
        $applied++;
    }
}

// Garante que o ENUM de status em vistorias contenha 'Agendado'
$statusCol = $pdo->query("SHOW COLUMNS FROM vistorias LIKE 'status'")->fetch();
if ($statusCol && strpos($statusCol['Type'], "'Agendado'") === false) {
    $pdo->exec("ALTER TABLE vistorias MODIFY COLUMN status ENUM('Agendado', 'Em Andamento', 'Concluído', 'Cancelado') NOT NULL DEFAULT 'Em Andamento'");
    echo "[OK] ENUM vistorias.status atualizado com 'Agendado'.\n";
    $applied++;
}

// Garante FK de vistorias.item_reparo_id caso ainda não exista
$fkCheck = $pdo->prepare("
    SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'vistorias'
      AND COLUMN_NAME = 'item_reparo_id'
      AND REFERENCED_TABLE_NAME = 'itens_reparo'
");
$fkCheck->execute();
if ((int)$fkCheck->fetchColumn() === 0) {
    $pdo->exec("ALTER TABLE vistorias ADD CONSTRAINT fk_vistorias_item_reparo FOREIGN KEY (item_reparo_id) REFERENCES itens_reparo(id) ON DELETE SET NULL");
    echo "[OK] Foreign key fk_vistorias_item_reparo criada.\n";
    $applied++;
}

// Backfill de item_reparo_id em vistorias antigas que estejam NULL
$backfilled = $pdo->exec("
    UPDATE vistorias vis
    JOIN veiculos ve ON vis.veiculo_id = ve.id
    SET vis.item_reparo_id = ve.item_reparo_id
    WHERE vis.item_reparo_id IS NULL AND ve.item_reparo_id IS NOT NULL
");
if ($backfilled > 0) {
    echo "[OK] {$backfilled} vistoria(s) antiga(s) atualizada(s) com item_reparo_id.\n";
    $applied++;
}

// Converte usuarios.perfil_acesso de ENUM para VARCHAR(100) para suportar perfis personalizados
$perfilCol = $pdo->query("SHOW COLUMNS FROM usuarios LIKE 'perfil_acesso'")->fetch();
if ($perfilCol && stripos($perfilCol['Type'], 'enum') !== false) {
    $pdo->exec("ALTER TABLE usuarios MODIFY COLUMN perfil_acesso VARCHAR(100) NOT NULL");
    echo "[OK] Coluna usuarios.perfil_acesso convertida para VARCHAR(100).\n";
    $applied++;
}

// Backfill de usuarios.perfil_id baseado no nome do perfil_acesso
$backfilledUsers = $pdo->exec("
    UPDATE usuarios u
    JOIN perfis_acesso p ON p.nome = u.perfil_acesso
    SET u.perfil_id = p.id
    WHERE u.perfil_id IS NULL
");
if ($backfilledUsers > 0) {
    echo "[OK] {$backfilledUsers} usuário(s) vinculado(s) à tabela perfis_acesso.\n";
    $applied++;
}

// Garante FK de usuarios.perfil_id
$fkUserPerfilCheck = $pdo->prepare("
    SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'usuarios'
      AND COLUMN_NAME = 'perfil_id'
      AND REFERENCED_TABLE_NAME = 'perfis_acesso'
");
$fkUserPerfilCheck->execute();
if ((int)$fkUserPerfilCheck->fetchColumn() === 0) {
    $pdo->exec("ALTER TABLE usuarios ADD CONSTRAINT fk_usuarios_perfil FOREIGN KEY (perfil_id) REFERENCES perfis_acesso(id) ON DELETE SET NULL");
    echo "[OK] Foreign key fk_usuarios_perfil criada.\n";
    $applied++;
}

// Garante FK de usuarios.faixa_horas_id caso ainda não exista
$fkUserFaixaCheck = $pdo->prepare("
    SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'usuarios'
      AND COLUMN_NAME = 'faixa_horas_id'
      AND REFERENCED_TABLE_NAME = 'faixas_horas'
");
$fkUserFaixaCheck->execute();
if ((int)$fkUserFaixaCheck->fetchColumn() === 0) {
    $pdo->exec("ALTER TABLE usuarios ADD CONSTRAINT fk_usuarios_faixa_horas FOREIGN KEY (faixa_horas_id) REFERENCES faixas_horas(id) ON DELETE SET NULL");
    echo "[OK] Foreign key fk_usuarios_faixa_horas criada.\n";
    $applied++;
}

$indexMigrations = [
    ['usuarios', 'idx_usuarios_perfil_id', "ALTER TABLE usuarios ADD INDEX idx_usuarios_perfil_id (perfil_id)"],
    ['usuarios', 'idx_usuarios_faixa_horas', "ALTER TABLE usuarios ADD INDEX idx_usuarios_faixa_horas (faixa_horas_id)"],
    ['faixas_horas_blocos', 'idx_blocos_faixa_dia', "ALTER TABLE faixas_horas_blocos ADD INDEX idx_blocos_faixa_dia (faixa_horas_id, dia_semana, ordem)"],
    ['veiculos', 'idx_veiculos_placa', "ALTER TABLE veiculos ADD INDEX idx_veiculos_placa (placa)"],
    ['veiculos', 'idx_veiculos_ativo', "ALTER TABLE veiculos ADD INDEX idx_veiculos_ativo (ativo)"],
    ['vistorias', 'idx_vistorias_status', "ALTER TABLE vistorias ADD INDEX idx_vistorias_status (status)"],
    ['vistorias', 'idx_vistorias_agendamento', "ALTER TABLE vistorias ADD INDEX idx_vistorias_agendamento (data_agendamento)"],
    ['vistorias', 'idx_vistorias_tecnico_status', "ALTER TABLE vistorias ADD INDEX idx_vistorias_tecnico_status (tecnico_id, status)"],
    ['vistorias', 'idx_vistorias_veiculo', "ALTER TABLE vistorias ADD INDEX idx_vistorias_veiculo (veiculo_id)"],
    ['fotos_vistoria', 'idx_fotos_vistoria_tipo', "ALTER TABLE fotos_vistoria ADD INDEX idx_fotos_vistoria_tipo (vistoria_id, tipo_foto)"],
];

foreach ($indexMigrations as [$table, $indexName, $sql]) {
    if (!indexExists($pdo, $table, $indexName)) {
        $pdo->exec($sql);
        echo "[OK] Índice {$table}.{$indexName} criado.\n";
        $applied++;
    }
}

if ($applied === 0) {
    echo "Banco de dados já está atualizado. Nenhuma migração pendente.\n";
} else {
    echo "Migração concluída ({$applied} alteração(ões) aplicada(s)).\n";
}
