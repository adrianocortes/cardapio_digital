<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$pageTitle = isset($pageTitle) ? $pageTitle . ' — ' . APP_NAME : APP_NAME;
$usuario   = usuario_logado();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= s($pageTitle) ?></title>
  <link rel="stylesheet" href="/theme/theme.css">
  <link rel="stylesheet" href="/assets/css/app.css">
  <meta name="csrf-token" content="<?= s(csrf_token()) ?>">
  <script src="/assets/js/app.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3/dist/cdn.min.js"></script>
</head>
<body class="<?= isset($body_class) ? s($body_class) : '' ?>">

<header
  class="site-header"
  x-data="{ menuAberto: false }"
  @click.outside="menuAberto = false"
  @scroll.window="menuAberto = false"
>
  <a href="/" class="site-header__brand">
    <img src="/theme/logo.png" alt="<?= s(APP_NAME) ?>" class="site-header__logo">
    <span class="site-header__name"><?= s(APP_NAME) ?></span>
  </a>

  <?php if ($usuario): ?>

  <a href="/painel" class="site-header__painel-mobile">Painel</a>

  <button
    class="site-header__hamburger"
    @click="menuAberto = !menuAberto"
    :aria-expanded="menuAberto.toString()"
    aria-label="Abrir menu de navegação"
  >
    <span x-text="menuAberto ? '✕' : '☰'"></span>
  </button>

  <nav
    class="site-header__nav"
    :class="{ 'site-header__nav--aberto': menuAberto }"
  >
    <?php if ($usuario['perfil'] === 'administrador'): ?>
      <a href="/admin/usuarios"      @click="menuAberto = false">Usuários</a>
      <a href="/admin/produtos"      @click="menuAberto = false">Produtos</a>
      <a href="/admin/relatorios"    @click="menuAberto = false">Relatórios</a>
      <a href="/admin/configuracoes" @click="menuAberto = false">Configurações</a>
    <?php endif; ?>
    <a href="/painel" class="site-header__painel-desktop" @click="menuAberto = false">Painel</a>
    <a href="/logout" class="btn-logout"                  @click="menuAberto = false">Sair</a>
  </nav>

  <?php endif; ?>
</header>

<main class="container">
