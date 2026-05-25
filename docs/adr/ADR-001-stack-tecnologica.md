# ADR-001 — Escolha da Stack Tecnológica

- **Status:** Aceito
- **Data:** 2026-05-16
- **Autor:** Equipe Ponto Árabe

---

## Contexto

O projeto Ponto Árabe precisa de uma stack que permita:

- Desenvolvimento rápido por um time iniciante (contexto escolar).
- Deploy simples em um ambiente de hospedagem compartilhada.
- Custo zero ou mínimo de infraestrutura.

A escola / responsáveis pelo projeto já dispõem (ou têm acesso fácil) a um plano de hospedagem com **cPanel**, que é o painel de controle mais comum em hostings compartilhadas no Brasil.

---

## Decisão

Adotar a seguinte stack:

| Camada    | Tecnologia          |
|-----------|---------------------|
| Backend   | PHP (versão 8.x)    |
| Banco     | MySQL               |
| Frontend  | HTML, CSS e JS puro |
| Servidor  | Apache (via cPanel) |
| Deploy    | cPanel File Manager / FTP |

---

## Razões

### A favor do PHP + MySQL

- **Suporte nativo no cPanel**: qualquer plano de hospedagem compartilhada já inclui PHP e MySQL sem configuração adicional.
- **Zero custo de infraestrutura**: não é necessário servidor VPS, container ou serviço em nuvem pago.
- **Deploy simples**: basta fazer upload dos arquivos via File Manager ou FTP e criar o banco pelo phpMyAdmin.
- **Curva de aprendizado razoável**: PHP é uma das primeiras linguagens ensinadas em cursos básicos de web; existe vasto material em português.
- **Maturidade**: PHP é amplamente usado e tem documentação oficial em PT-BR.

### Contra / Alternativas consideradas e descartadas

| Alternativa         | Motivo de descarte                                                   |
|---------------------|----------------------------------------------------------------------|
| Node.js + MongoDB   | Exige servidor VPS ou serviço em nuvem; não roda nativamente em cPanel básico |
| Python (Django/Flask) | Configuração em cPanel é possível mas trabalhosa; suporte inconsistente |
| Laravel (PHP)       | Framework robusto, mas com overhead de configuração desnecessário para o escopo |

---

## Consequências

- O código será em PHP sem framework pesado (possível uso de micro-organização em arquivos).
- O banco de dados será gerenciado via **phpMyAdmin** (já incluso no cPanel).
- O frontend será HTML/CSS/JS sem bundler (sem Node, sem Webpack, sem build step).
- A comunicação entre frontend e backend será feita via requisições HTTP simples (formulários ou `fetch` para endpoints PHP).
- Atualizações de pedidos em tempo real poderão usar **polling** (requisições periódicas do navegador), evitando a necessidade de WebSocket.

---

## Referências

- [PHP Manual (pt_BR)](https://www.php.net/manual/pt_BR/)
- [MySQL Docs](https://dev.mysql.com/doc/)
- [cPanel Docs](https://docs.cpanel.net/)
