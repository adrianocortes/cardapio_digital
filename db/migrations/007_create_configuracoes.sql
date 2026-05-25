-- Migration 007: Tabela de configurações da instância
-- PRD-009 — PIX na Tela de Sucesso
-- Data: 2026-05-22

CREATE TABLE IF NOT EXISTS `configuracoes` (
  `chave` VARCHAR(100) NOT NULL,
  `valor` TEXT        NOT NULL,
  PRIMARY KEY (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chave PIX vazia por padrão — admin preenche pelo painel
INSERT IGNORE INTO `configuracoes` (`chave`, `valor`) VALUES ('pix_chave', '');
