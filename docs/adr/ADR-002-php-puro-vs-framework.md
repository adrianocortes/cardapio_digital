# ADR-002 — PHP Puro vs Framework

- **Status:** Aceito
- **Data:** 2026-05-16
- **Autor:** Equipe Ponto Árabe

---

## Contexto

Com a stack definida como PHP + MySQL (ADR-001), a próxima decisão foi avaliar se o backend seria desenvolvido em **PHP puro** (sem framework) ou com o auxílio de algum framework PHP.

O projeto tem escopo reduzido: aproximadamente 5 a 8 telas/endpoints (cardápio, carrinho, confirmação de pedido, painel de atendimento). A hospedagem é cPanel com acesso SSH disponível.

---

## Decisão

Usar **PHP puro**, sem framework, com organização manual de pastas dentro de `src/`.

---

## Razões

### A favor do PHP puro

- **Deploy trivial**: basta fazer upload dos arquivos via FTP ou File Manager do cPanel. Não há etapa de instalação de dependências nem execução de comandos no servidor.
- **Escopo pequeno**: o número de telas e endpoints não justifica a abstração de um framework.
- **Sem Composer obrigatório**: embora o cPanel tenha SSH e Composer seja viável, eliminar essa dependência reduz fricção no deploy e na manutenção.
- **Curva zero**: qualquer colaborador que conheça PHP básico consegue ler e editar o código sem precisar aprender as convenções de um framework.
- **Proximidade com o cPanel**: o código que roda localmente no Docker é idêntico ao que será publicado na hospedagem — sem camada adicional de abstração.

### Alternativas consideradas e descartadas

| Framework      | Motivo de descarte                                                              |
|----------------|---------------------------------------------------------------------------------|
| Laravel        | Pesado, exige apontar DocumentRoot para `/public`, Composer obrigatório, overkill para o escopo |
| CodeIgniter 4  | Mais leve e fácil no cPanel, mas ainda adiciona overhead desnecessário para o tamanho do projeto |
| Slim Framework | Micro-framework viável, mas Composer obrigatório e a simplicidade do PHP puro é suficiente |

---

## Consequências

- O `src/` terá uma organização de pastas definida manualmente pelo time.
- Roteamento será feito via arquivos PHP separados por responsabilidade (ex: `cardapio.php`, `pedido.php`, `painel.php`) ou via `index.php` com parâmetro `?pagina=`.
- Queries SQL serão escritas diretamente com PDO (sem ORM).
- A segurança (SQL injection, XSS) será responsabilidade do código, usando `prepared statements` e `htmlspecialchars()`.
- Comunicação entre frontend e backend via formulários HTML e/ou `fetch` para endpoints PHP que retornam JSON.
- Atualizações em tempo real no painel de atendimento via **polling** (requisição periódica com `setInterval` + `fetch`) — sem necessidade de WebSocket.

---

## Referências

- ADR-001 — Escolha da Stack Tecnológica
- [PHP: PDO — Manual](https://www.php.net/manual/pt_BR/book.pdo.php)
