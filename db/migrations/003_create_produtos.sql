-- Migration 003: Criação da tabela de produtos
-- Sprint 2 — Cadastro de Produtos
-- Data: 2026-05-17

CREATE TABLE IF NOT EXISTS `produtos` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome`           VARCHAR(100) NOT NULL,
  `descricao`      VARCHAR(300) NULL,
  `categoria`      ENUM('comidas','bebidas') NOT NULL,
  `preco`          DECIMAL(8,2) NOT NULL,
  `imagem_arquivo` VARCHAR(255) NULL,
  `status`         ENUM('ativo','inativo') NOT NULL DEFAULT 'ativo',
  `criado_em`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
