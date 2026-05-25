-- Migration 006: Adiciona status 'pago' e 'cancelado' à tabela pedidos
-- Sprint 4 — Painel de Atendimento
-- Data: 2026-05-17

ALTER TABLE `pedidos`
  MODIFY COLUMN `status`
    ENUM('aberto','pago','em_preparo','pronto','entregue','cancelado')
    NOT NULL DEFAULT 'aberto';
