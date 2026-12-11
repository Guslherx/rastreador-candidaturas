-- =========================================================
-- Rastreador de Candidaturas: estrutura do banco de dados
-- Rodar:  mysql -u root < database/schema.sql
-- =========================================================

CREATE DATABASE IF NOT EXISTS rastreador_candidaturas
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE rastreador_candidaturas;

-- Quem usa o sistema. A senha NUNCA é guardada: só o hash (password_hash).
CREATE TABLE IF NOT EXISTS usuarios (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL,
    senha_hash  VARCHAR(255) NOT NULL,
    criado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_usuarios_email (email)
) ENGINE=InnoDB;

-- Cada candidatura pertence a UM usuário (chave estrangeira).
-- Se o usuário for apagado, as candidaturas dele vão junto (ON DELETE CASCADE).
CREATE TABLE IF NOT EXISTS candidaturas (
    id                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    usuario_id        INT UNSIGNED  NOT NULL,
    empresa           VARCHAR(150)  NOT NULL,
    vaga              VARCHAR(150)  NOT NULL,
    link              VARCHAR(500)  NULL,
    status            VARCHAR(20)   NOT NULL DEFAULT 'enviada',
    data_candidatura  DATE          NOT NULL,
    bolsa             DECIMAL(10,2) NULL,
    observacoes       TEXT          NULL,
    criado_em         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_candidaturas_usuario_status (usuario_id, status),
    CONSTRAINT fk_candidaturas_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Histórico de mudanças de status: "Enviada → Entrevista em 10/12".
CREATE TABLE IF NOT EXISTS historico_status (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    candidatura_id   INT UNSIGNED NOT NULL,
    status_anterior  VARCHAR(20)  NULL,
    status_novo      VARCHAR(20)  NOT NULL,
    alterado_em      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_historico_candidatura (candidatura_id),
    CONSTRAINT fk_historico_candidatura
        FOREIGN KEY (candidatura_id) REFERENCES candidaturas (id) ON DELETE CASCADE
) ENGINE=InnoDB;
