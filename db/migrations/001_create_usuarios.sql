-- Migration 001: Criação da tabela de usuários
-- Sprint 1 — Autenticação e Gestão de Usuários
-- Data: 2026-05-17

CREATE TABLE IF NOT EXISTS `usuarios` (
  `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `nome`          VARCHAR(100)    NOT NULL,
  `usuario`       VARCHAR(50)     NOT NULL,
  `senha_hash`    VARCHAR(255)    NOT NULL,
  `perfil`        ENUM('administrador','atendente') NOT NULL,
  `status`        ENUM('ativo','inativo')           NOT NULL DEFAULT 'ativo',
  `criado_em`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuario` (`usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
