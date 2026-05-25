# ADR-003 — Estratégia de Migração de Banco de Dados

- **Status:** Aceito (atualizado)
- **Data:** 2026-05-17
- **Autor:** Equipe Ponto Árabe
- **Depende de:** ADR-001 (stack), ADR-002 (PHP puro)

---

## Contexto

Com a decisão de usar PHP puro sem framework (ADR-002), não há um sistema de migrations automático como os que existem em Laravel ou CodeIgniter. Precisamos definir como:

1. O schema do banco é criado na primeira vez (local e produção).
2. Alterações incrementais no banco são aplicadas ao longo do desenvolvimento.
3. O ambiente Docker local e o cPanel de produção seguem o mesmo processo.

O projeto tem escopo pequeno (~4 tabelas no total da v1) e é operado por um time reduzido — a solução deve ser simples, sem dependências externas e compatível com phpMyAdmin.

---

## Decisão

Adotar **arquivos SQL versionados numericamente** em uma pasta `db/` na raiz do projeto, sem runner automático.

### Estrutura

```
db/
├── migrations/
│   ├── 001_create_usuarios.sql
│   ├── 002_create_produtos.sql
│   └── 003_create_pedidos.sql
└── seed/
    └── 001_admin_user.sql
```

### Convenção de nomes

- Prefixo numérico de 3 dígitos garante ordem de execução: `001_`, `002_`, etc.
- Nome descreve a operação: `create_`, `alter_`, `drop_`.
- Cada arquivo é idempotente sempre que possível: usar `CREATE TABLE IF NOT EXISTS`, `ALTER TABLE ... ADD COLUMN IF NOT EXISTS`, etc.

---

## Como Aplicar — Docker (desenvolvimento local)

O MariaDB executa automaticamente todos os arquivos `.sql` e `.sh` encontrados em `/docker-entrypoint-initdb.d/` na **primeira inicialização** do container (quando o volume de dados está vazio).

O `docker-compose.yml` monta as pastas `migrations/` e `seed/` nesse diretório:

```yaml
db:
  volumes:
    - mysql_data:/var/lib/mysql
    - ../db/migrations:/docker-entrypoint-initdb.d
    - ../db/seed:/docker-entrypoint-initdb.d
```

**Fluxo para o DEV:**

```bash
# Primeira vez ou ao resetar o banco:
cd infra
docker compose down -v        # remove o volume de dados
docker compose up --build     # sobe tudo; migrations e seed rodam automaticamente

# Verificar se as tabelas foram criadas:
docker exec -it pontoarabe-db mariadb -u pontoarabe -ppontoarabe pontoarabe -e "SHOW TABLES;"
```

> **Atenção:** o init do MariaDB só roda quando o volume está **vazio**. Se o container já estava rodando com dados, `docker compose down -v` apaga tudo e `up` recria do zero.

---

## Como Aplicar — cPanel (produção)

### Opção A — phpMyAdmin (recomendada para iniciantes)

1. Acessar o phpMyAdmin no cPanel.
2. Selecionar o banco de dados da aplicação.
3. Aba **Importar** → selecionar o arquivo `db/migrations/001_create_usuarios.sql`.
4. Repetir para cada arquivo de migration em ordem numérica.
5. Repetir para os arquivos de `db/seed/`.

### Opção B — SSH

```bash
# Conectar via SSH no cPanel e executar:
mysql -u USUARIO_DB -p NOME_DB < db/migrations/001_create_usuarios.sql
mysql -u USUARIO_DB -p NOME_DB < db/migrations/002_create_produtos.sql
mysql -u USUARIO_DB -p NOME_DB < db/seed/001_admin_user.sql
```

---

## Adicionando Novas Migrations

Quando uma nova tabela ou alteração for necessária:

1. Criar um novo arquivo com o próximo número: `db/migrations/004_nova_tabela.sql`.
2. Documentar o propósito no cabeçalho do arquivo (comentário SQL).
3. Aplicar localmente via `docker compose down -v && docker compose up`.
4. Em produção: importar apenas o arquivo novo via phpMyAdmin ou SSH.

**Não modificar** migrations já aplicadas — sempre criar um arquivo novo para alterações.

---

## Atualização — Runner PHP criado

Durante a implementação da Sprint 1, verificou-se que o init automático do MariaDB só executa quando o volume Docker está vazio. Para aplicar migrations em volumes já existentes (localmente) sem apagar dados, criou-se o script `db/migrate.php`.

O runner:
- Cria a tabela `_migrations` no banco para rastrear o que já foi aplicado.
- Executa apenas arquivos `.sql` ainda não registrados, em ordem numérica.
- É idempotente — pode ser rodado múltiplas vezes sem efeito duplicado.
- Funciona tanto dentro do container Docker quanto via SSH no cPanel.

**Uso:**
```bash
# Dentro do container (local):
php /var/www/pontoarabe/db/migrate.php

# cPanel via SSH (na raiz do projeto):
php db/migrate.php
```

Esta decisão complementa — não substitui — a estratégia de arquivos SQL versionados. O init Docker automático continua funcionando para ambientes novos; o runner cobre atualizações em ambientes existentes.

---

## Alternativas Consideradas e Descartadas

| Alternativa | Motivo de descarte |
|---|---|
| Flyway / Liquibase | Exige Java instalado no servidor; fora do contexto cPanel |
| Schema único (um `schema.sql`) | Não versionado — impossível saber o que já foi aplicado em produção |
| Laravel Migrations | Exige framework, descartado na ADR-002 |

---

## Consequências

- DEV deve manter os arquivos SQL numerados e em ordem.
- Ao fazer `docker compose down -v`, todos os dados locais são apagados — comportamento esperado e documentado.
- Em produção, o time responsável pelo deploy executa os arquivos novos manualmente via phpMyAdmin, em ordem numérica.
- Não há rastreamento automático de quais migrations já foram aplicadas — o time controla isso pela numeração e pelo histórico do repositório.

---

## Referências

- ADR-001 — Escolha da Stack Tecnológica
- ADR-002 — PHP Puro vs Framework
- [MariaDB Docker — Initializing the database](https://mariadb.com/kb/en/mariadb-docker-environment-variables/)
- PRD-002 — Sprint 1 (schema da tabela `usuarios`)
