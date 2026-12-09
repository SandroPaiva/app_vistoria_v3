-- ============================================================================
-- Sistema de Vistoria Veicular V3 (White-Label)
-- Script de recriação completa do banco de dados (MySQL 8 / MariaDB)
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS sistema_vistoria
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE sistema_vistoria;

CREATE TABLE IF NOT EXISTS empresa_config (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS empresa_login_imagens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    caminho_arquivo VARCHAR(255) NOT NULL,
    ordem INT NOT NULL DEFAULT 0,
    data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_empresa_login_imagens_ordem (ordem, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS perfis_acesso (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS perfil_permissoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    perfil_id INT NOT NULL,
    permissao VARCHAR(80) NOT NULL,
    UNIQUE KEY uk_perfil_permissao (perfil_id, permissao),
    INDEX idx_perfil_permissoes_perm (permissao),
    CONSTRAINT fk_perfil_permissoes_perfil
        FOREIGN KEY (perfil_id) REFERENCES perfis_acesso(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
    perfil_acesso VARCHAR(100) NOT NULL,
    perfil_id INT NULL,
    faixa_horas_id INT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    data_alteracao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_usuarios_email (email),
    UNIQUE KEY uk_usuarios_login (login),
    INDEX idx_usuarios_perfil_ativo (perfil_acesso, ativo),
    INDEX idx_usuarios_perfil_id (perfil_id),
    INDEX idx_usuarios_faixa_horas (faixa_horas_id),
    CONSTRAINT fk_usuarios_perfil
        FOREIGN KEY (perfil_id) REFERENCES perfis_acesso(id) ON DELETE SET NULL,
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

-- Perfis de acesso padrão
INSERT IGNORE INTO perfis_acesso (nome, descricao, is_sistema, is_admin_master, ativo) VALUES
('Administrador', 'Acesso total ao sistema, gestão de usuários e personalização de perfis de acesso.', 1, 1, 1),
('Gerente', 'Gestão operacional completa e administração de supervisores e técnicos.', 1, 0, 1),
('Supervisor', 'Gestão de veículos, agendamentos, serviços, itens de serviço e faixas de horas.', 1, 0, 1),
('Técnico', 'Execução de serviços em campo vinculados à sua escala e faixa de horas.', 1, 0, 1);

-- Configuração inicial da empresa (registro único id=1)
INSERT IGNORE INTO empresa_config (id, login_bg_intervalo) VALUES (1, 10);

-- Administrador padrão | Login: admin | Senha: admin123
INSERT IGNORE INTO usuarios (nome_completo, email, login, senha_hash, perfil_acesso, perfil_id, ativo)
VALUES (
    'Administrador do Sistema',
    'admin@sistema.local',
    'admin',
    '$2y$12$MqAgQtgUTWDpEMLyx2XC.uTV9oEFyD64K.ZMgkm.j4vknDEW9ENXC',
    'Administrador',
    (SELECT id FROM perfis_acesso WHERE nome = 'Administrador' LIMIT 1),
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
