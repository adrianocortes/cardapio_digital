-- Migration 004: Tabela de pedidos
-- Sprint 3 — Fazer Pedido
-- Data: 2026-05-17

CREATE TABLE IF NOT EXISTS `pedidos` (
  `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `nome_cliente`  VARCHAR(100)    NOT NULL,
  `total`         DECIMAL(8,2)    NOT NULL,
  `status`        ENUM('aberto','em_preparo','pronto','entregue') NOT NULL DEFAULT 'aberto',
  `criado_em`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_criado_em` (`criado_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
