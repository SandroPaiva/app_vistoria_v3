-- ============================================================================
-- Pilkington - Sistema de Vistoria Veicular V3
-- Script de recriação completa do banco de dados (MySQL 8 / MariaDB)
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS pilkington_vistoria
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE pilkington_vistoria;

CREATE TABLE IF NOT EXISTS faixas_horas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    descricao VARCHAR(255) NULL,
    dias_semana VARCHAR(30) NOT NULL COMMENT 'CSV de dias 0=Dom..6=Sab, ex: 1,2,3,4,5',
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    data_alteracao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_faixas_horas_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS faixas_horas_blocos (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome_completo VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    login VARCHAR(100) NOT NULL,
    senha_hash VARCHAR(255) NOT NULL,
    perfil_acesso ENUM('Administrador', 'Gerente', 'Supervisor', 'Técnico') NOT NULL,
    faixa_horas_id INT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    data_alteracao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_usuarios_email (email),
    UNIQUE KEY uk_usuarios_login (login),
    INDEX idx_usuarios_perfil_ativo (perfil_acesso, ativo),
    INDEX idx_usuarios_faixa_horas (faixa_horas_id),
    CONSTRAINT fk_usuarios_faixa_horas
        FOREIGN KEY (faixa_horas_id) REFERENCES faixas_horas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS itens_reparo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo_reparo ENUM('Reparo de rachaduras', 'Troca completa') NOT NULL,
    classificacao_vidro ENUM(
        'Para-brisa',
        'Porta Dianteira Esquerda',
        'Porta Dianteira Direita',
        'Porta Traseira Esquerda',
        'Porta Traseira Direita',
        'Vigia',
        'Lanternas',
        'Faróis',
        'Espelhos',
        'Outros'
    ) NOT NULL,
    especificacao_outros VARCHAR(255) NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    data_alteracao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_itens_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS veiculos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    placa VARCHAR(20) NOT NULL,
    chassi VARCHAR(50) NULL,
    fabricante VARCHAR(100) NULL,
    modelo VARCHAR(100) NULL,
    ano_fabricacao INT NULL,
    tipo_veiculo ENUM('Carro', 'Caminhão', 'Mini Van', 'Micro-ônibus', 'Outros') NOT NULL DEFAULT 'Carro',
    nome_proprietario VARCHAR(255) NULL,
    telefone_proprietario VARCHAR(50) NULL,
    item_reparo_id INT NULL,
    data_agendamento DATETIME NULL,
    duracao_minutos INT NOT NULL DEFAULT 60,
    local_servico ENUM('Interno', 'Externo') NOT NULL DEFAULT 'Interno',
    tecnico_agendado_id INT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    data_alteracao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_veiculos_placa (placa),
    INDEX idx_veiculos_ativo (ativo),
    CONSTRAINT fk_veiculos_item_reparo
        FOREIGN KEY (item_reparo_id) REFERENCES itens_reparo(id) ON DELETE SET NULL,
    CONSTRAINT fk_veiculos_tecnico_agendado
        FOREIGN KEY (tecnico_agendado_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vistorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    veiculo_id INT NOT NULL,
    tecnico_id INT NOT NULL,
    item_reparo_id INT NULL,
    data_agendamento DATETIME NULL,
    duracao_minutos INT NOT NULL DEFAULT 60,
    local_servico ENUM('Interno', 'Externo') NOT NULL DEFAULT 'Interno',
    data_inicio DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    data_fim DATETIME NULL,
    status ENUM('Agendado', 'Em Andamento', 'Concluído', 'Cancelado') NOT NULL DEFAULT 'Em Andamento',
    motivo_servico VARCHAR(50) NOT NULL DEFAULT 'Primeiro Serviço',
    observacao_motivo TEXT NULL,
    dados_reparo TEXT NULL,
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    assinatura_digital LONGTEXT NULL,
    motivo_cancelamento TEXT NULL,
    data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    data_alteracao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_vistorias_status (status),
    INDEX idx_vistorias_agendamento (data_agendamento),
    INDEX idx_vistorias_tecnico_status (tecnico_id, status),
    INDEX idx_vistorias_veiculo (veiculo_id),
    CONSTRAINT fk_vistorias_veiculo
        FOREIGN KEY (veiculo_id) REFERENCES veiculos(id),
    CONSTRAINT fk_vistorias_tecnico
        FOREIGN KEY (tecnico_id) REFERENCES usuarios(id),
    CONSTRAINT fk_vistorias_item_reparo
        FOREIGN KEY (item_reparo_id) REFERENCES itens_reparo(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fotos_vistoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vistoria_id INT NOT NULL,
    tipo_foto ENUM('Pre-Reparo', 'Pos-Reparo', 'Item-Antes', 'Item-Depois') NOT NULL,
    caminho_arquivo VARCHAR(255) NOT NULL,
    data_upload DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_fotos_vistoria_tipo (vistoria_id, tipo_foto),
    CONSTRAINT fk_fotos_vistoria
        FOREIGN KEY (vistoria_id) REFERENCES vistorias(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Administrador padrão | Login: admin | Senha: admin123
INSERT IGNORE INTO usuarios (nome_completo, email, login, senha_hash, perfil_acesso, ativo)
VALUES (
    'Administrador Pilkington',
    'admin@pilkington.com',
    'admin',
    '$2y$12$MqAgQtgUTWDpEMLyx2XC.uTV9oEFyD64K.ZMgkm.j4vknDEW9ENXC',
    'Administrador',
    1
);

-- Catálogo inicial de itens de serviço
INSERT INTO itens_reparo (tipo_reparo, classificacao_vidro, especificacao_outros, ativo) VALUES
('Reparo de rachaduras', 'Para-brisa', NULL, 1),
('Troca completa', 'Para-brisa', NULL, 1),
('Troca completa', 'Porta Dianteira Esquerda', NULL, 1),
('Troca completa', 'Porta Dianteira Direita', NULL, 1),
('Troca completa', 'Porta Traseira Esquerda', NULL, 1),
('Troca completa', 'Porta Traseira Direita', NULL, 1),
('Troca completa', 'Vigia', NULL, 1),
('Troca completa', 'Faróis', NULL, 1),
('Troca completa', 'Lanternas', NULL, 1),
('Troca completa', 'Espelhos', NULL, 1);
