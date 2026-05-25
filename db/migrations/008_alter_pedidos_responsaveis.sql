-- Migration 008: Adiciona colunas de responsável por ação na tabela pedidos
-- PRD-010 — Controle de Ações no Painel
-- Data: 2026-05-22

ALTER TABLE `pedidos`
  ADD COLUMN `pago_por`      VARCHAR(100) NULL DEFAULT NULL AFTER `status`,
  ADD COLUMN `pago_em`       DATETIME     NULL DEFAULT NULL AFTER `pago_por`,
  ADD COLUMN `preparado_por` VARCHAR(100) NULL DEFAULT NULL AFTER `pago_em`,
  ADD COLUMN `preparado_em`  DATETIME     NULL DEFAULT NULL AFTER `preparado_por`,
  ADD COLUMN `cancelado_por` VARCHAR(100) NULL DEFAULT NULL AFTER `preparado_em`,
  ADD COLUMN `cancelado_em`  DATETIME     NULL DEFAULT NULL AFTER `cancelado_por`;
