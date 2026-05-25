-- Migration 002: Usuário administrador padrão (seed inicial)
-- Senha padrão: admin123  (trocar imediatamente após o primeiro acesso)
-- Hash gerado com: password_hash('admin123', PASSWORD_BCRYPT)

INSERT INTO `usuarios` (`nome`, `usuario`, `senha_hash`, `perfil`, `status`)
VALUES (
  'Administrador',
  'admin',
  '$2y$10$MflJE1vpsi7MvotUmxU1kOo3ock4cWyr7QUafEvMKL//2tzQt6ag.',
  'administrador',
  'ativo'
);
