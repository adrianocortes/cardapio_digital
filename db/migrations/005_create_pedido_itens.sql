-- Migration 005: Itens dos pedidos (snapshot no momento da compra)
-- Sprint 3 — Fazer Pedido
-- Data: 2026-05-17

CREATE TABLE IF NOT EXISTS `pedido_itens` (
  `id`             INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `pedido_id`      INT UNSIGNED     NOT NULL,
  `produto_id`     INT UNSIGNED     NULL,
  `nome_produto`   VARCHAR(100)     NOT NULL,
  `preco_unitario` DECIMAL(8,2)     NOT NULL,
  `quantidade`     TINYINT UNSIGNED NOT NULL,
  `subtotal`       DECIMAL(8,2)     NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pedido_id` (`pedido_id`),
  CONSTRAINT `fk_pedido_itens_pedido`
    FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pedido_itens_produto`
    FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
