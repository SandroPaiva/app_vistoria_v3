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
    ['usuarios', 'faixa_horas_id', "ALTER TABLE usuarios ADD COLUMN faixa_horas_id INT NULL AFTER perfil_acesso"],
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
