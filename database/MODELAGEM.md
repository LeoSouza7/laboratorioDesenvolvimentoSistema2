# Modelagem de Dados — Sistema KLOP (`controle`)

Documento oficial de modelagem do banco de dados **`controle`** (MySQL 8+ / MariaDB 10.4+, engine `InnoDB`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`).

---

## 1. Resumo do Modelo Conceitual Aprovado

### 1.1 Entidades Conceituais
1. **LOJA (`stores`):** unidade comercial que isola todos os cadastros e movimentações do sistema.
2. **USUÁRIO (`users`):** pessoa vinculada a uma única loja com perfil hierárquico (`Proprietário`, `Gerente` ou `Atendente`).
3. **CATEGORIA (`categories`):** classificação dos produtos dentro de uma loja.
4. **PRODUTO (`products`):** item de estoque pertencente a uma loja e classificado em uma categoria, com saldo atual nunca negativo (`>= 0`). O *Status do Semáforo* (`Zerado`, `Baixo`, `Normal`) é atributo derivado do saldo.
5. **MOVIMENTAÇÃO DE ESTOQUE (`stock_movements`):** registro histórico de cada entrada (`in`) ou saída (`out`) realizada no balcão, usado para auditoria operacional, ação de *Desfazer* e apuração dos rankings mensais.

### 1.2 Relacionamentos e Cardinalidades `(mín, máx)`

| Relacionamento | Leitura `A → B` | Leitura `B → A` | Regra de Negócio Associada |
| :--- | :--- | :--- | :--- |
| **LOJA ↔ USUÁRIO** | `1` Loja possui `(1, N)` Usuários | `1` Usuário pertence a `(1, 1)` Loja | E-mail único no sistema; 1 `owner` por loja no MVP. |
| **LOJA ↔ CATEGORIA** | `1` Loja organiza `(0, N)` Categorias | `1` Categoria pertence a `(1, 1)` Loja | Nome da categoria é único dentro da mesma loja. |
| **LOJA ↔ PRODUTO** | `1` Loja mantém `(0, N)` Produtos | `1` Produto pertence a `(1, 1)` Loja | Nome do produto é único dentro da mesma loja. |
| **CATEGORIA ↔ PRODUTO** | `1` Categoria classifica `(0, N)` Produtos | `1` Produto pertence a `(1, 1)` Categoria | Categoria com produtos vinculados não pode ser excluída. |
| **PRODUTO ↔ MOVIMENTAÇÃO** | `1` Produto sofre `(0, N)` Movimentações | `1` Movimentação refere-se a `(1, 1)` Produto | Saldo inicial não gera movimentação; cliques `+`/`-` geram. |
| **USUÁRIO ↔ MOVIMENTAÇÃO** | `1` Usuário registra `(0, N)` Movimentações | `1` Movimentação tem `(0, 1)` Usuário | Se o membro for removido, a movimentação é mantida sem autor (`NULL`). |
| **LOJA ↔ MOVIMENTAÇÃO** | `1` Loja concentra `(0, N)` Movimentações | `1` Movimentação ocorre em `(1, 1)` Loja | Isolamento multi-loja direto nas apurações mensais do Dashboard. |

```mermaid
erDiagram
    STORES ||--|{ USERS : "possui (1,N)"
    STORES ||--o{ CATEGORIES : "organiza (0,N)"
    STORES ||--o{ PRODUCTS : "mantem (0,N)"
    STORES ||--o{ STOCK_MOVEMENTS : "concentra (0,N)"
    CATEGORIES ||--o{ PRODUCTS : "classifica (0,N)"
    PRODUCTS ||--o{ STOCK_MOVEMENTS : "sofre (0,N)"
    USERS |o--o{ STOCK_MOVEMENTS : "registra (0,N)"

    STORES {
        int_unsigned id PK
        varchar name
        timestamp created_at
    }
    USERS {
        int_unsigned id PK
        int_unsigned store_id FK
        varchar name
        varchar email UK
        varchar password_hash
        enum role
        timestamp created_at
    }
    CATEGORIES {
        int_unsigned id PK
        int_unsigned store_id FK
        varchar name
        timestamp created_at
    }
    PRODUCTS {
        int_unsigned id PK
        int_unsigned store_id FK
        int_unsigned category_id FK
        varchar name
        int_unsigned quantity
        timestamp created_at
        timestamp updated_at
    }
    STOCK_MOVEMENTS {
        bigint_unsigned id PK
        int_unsigned store_id FK
        int_unsigned product_id FK
        int_unsigned user_id FK "NULLable"
        enum type
        int_unsigned quantity
        timestamp created_at
    }
```

---

## 2. Modelo Lógico Relacional

> **Padrões globais do esquema:**
> - **Banco:** `controle`
> - **Engine:** `InnoDB` (suporte a transações ACID, bloqueio por linha `FOR UPDATE` e chaves estrangeiras)
> - **Charset / Collation:** `utf8mb4` / `utf8mb4_unicode_ci` (comparações *case-insensitive* para impedir duplicidades como `"Bebidas"` vs. `"bebidas"` ou `"Arroz"` vs. `"arroz"`)

---

### 2.1 Tabela `stores`
Armazena cada comércio cadastrado no sistema.

| Coluna | Tipo MySQL | Nulo? | Padrão (`DEFAULT`) | Chave / Restrição | Finalidade |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | **`PK`** | Identificador único da loja. |
| `name` | `VARCHAR(120)` | `NOT NULL` | — | — | Nome comercial exibido no cabeçalho/menu. |
| `created_at` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | — | Data/hora de criação da loja. |

- **Chave Primária (`PK`):** `PRIMARY KEY (id)`
- **Chaves Estrangeiras (`FK`):** nenhuma (entidade raiz).
- **Índices / `UNIQUE`:** apenas o índice clusterizado da `PK`.

---

### 2.2 Tabela `users`
Armazena os usuários autenticáveis e seu nível de acesso dentro de uma única loja (`1:N`).

| Coluna | Tipo MySQL | Nulo? | Padrão (`DEFAULT`) | Chave / Restrição | Finalidade |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | **`PK`** | Identificador único do usuário. |
| `store_id` | `INT UNSIGNED` | `NOT NULL` | — | **`FK`** → `stores(id)` | Loja à qual o usuário pertence exclusivamente. |
| `name` | `VARCHAR(100)` | `NOT NULL` | — | — | Nome exibido na navegação e na lista da equipe. |
| `email` | `VARCHAR(190)` | `NOT NULL` | — | **`UNIQUE`** (`uq_users_email`) | Credencial única de login em todo o sistema. |
| `password_hash` | `VARCHAR(255)` | `NOT NULL` | — | — | Hash seguro gerado por `password_hash(..., PASSWORD_DEFAULT)`. |
| `role` | `ENUM('owner', 'manager', 'attendant')` | `NOT NULL` | `'attendant'` | — | Perfil de permissão do usuário na loja. |
| `created_at` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | — | Data/hora de cadastro do membro. |

- **Chave Primária (`PK`):** `PRIMARY KEY (id)`
- **Chaves Estrangeiras (`FK`):**
  - `fk_users_store`: `FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE ON UPDATE CASCADE` — se uma loja inteira for removida em manutenção administrativa, seus usuários são removidos junto.
- **Unicidade e Índices:**
  - `UNIQUE KEY uq_users_email (email)` — `VARCHAR(190)` garante índice `utf8mb4` enxuto e busca instantânea no login (`WHERE email = :email`).
  - `KEY idx_users_store_role (store_id, role)` — acelera a listagem da equipe por loja e perfil em `settings.php`.

---

### 2.3 Tabela `categories`
Armazena as categorias de produtos isoladas por loja.

| Coluna | Tipo MySQL | Nulo? | Padrão (`DEFAULT`) | Chave / Restrição | Finalidade |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | **`PK`** | Identificador único da categoria. |
| `store_id` | `INT UNSIGNED` | `NOT NULL` | — | **`FK`** → `stores(id)` | Loja proprietária da categoria. |
| `name` | `VARCHAR(80)` | `NOT NULL` | — | **`UNIQUE`** composto com `store_id` | Nome da categoria (ex.: `Mercearia`, `Bebidas`). |
| `created_at` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | — | Data/hora de criação. |

- **Chave Primária (`PK`):** `PRIMARY KEY (id)`
- **Chaves Estrangeiras (`FK`):**
  - `fk_categories_store`: `FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE ON UPDATE CASCADE`.
- **Unicidade e Índices:**
  - `UNIQUE KEY uq_categories_store_name (store_id, name)` — impede duas categorias com o mesmo nome na **mesma loja**, permite nomes iguais em **lojas diferentes** e já indexa a listagem ordenada por nome (`WHERE store_id = :store_id ORDER BY name`).

---

### 2.4 Tabela `products`
Armazena o catálogo de produtos da loja e o saldo atual em estoque.

| Coluna | Tipo MySQL | Nulo? | Padrão (`DEFAULT`) | Chave / Restrição | Finalidade |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | **`PK`** | Identificador único do produto. |
| `store_id` | `INT UNSIGNED` | `NOT NULL` | — | **`FK`** → `stores(id)` | Loja proprietária do produto. |
| `category_id` | `INT UNSIGNED` | `NOT NULL` | — | **`FK`** → `categories(id)` | Categoria obrigatória do produto. |
| `name` | `VARCHAR(150)` | `NOT NULL` | — | **`UNIQUE`** composto com `store_id` | Nome comercial (ex.: `Arroz Tipo 1 — 5kg`). |
| `quantity` | `INT UNSIGNED` | `NOT NULL` | `0` | **`CHECK (quantity >= 0)`** | Saldo atual em estoque (nunca negativo). |
| `created_at` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | — | Data/hora de cadastro. |
| `updated_at` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` (`ON UPDATE CURRENT_TIMESTAMP`) | — | Data/hora da última alteração de cadastro ou saldo. |

- **Chave Primária (`PK`):** `PRIMARY KEY (id)`
- **Chaves Estrangeiras (`FK`):**
  - `fk_products_store`: `FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE ON UPDATE CASCADE`.
  - `fk_products_category`: `FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE` — **bloqueia no próprio SGBD** qualquer tentativa de excluir uma categoria que possua ao menos 1 produto vinculado.
- **Restrições de Domínio, Unicidade e Índices:**
  - `CONSTRAINT chk_products_quantity CHECK (quantity >= 0)` + tipo `INT UNSIGNED` — dupla proteção contra estoque negativo.
  - `UNIQUE KEY uq_products_store_name (store_id, name)` — impede produtos duplicados na mesma loja e indexa a listagem alfabética da loja.
  - `KEY idx_products_store_quantity (store_id, quantity)` — otimiza a contagem e filtragem das 3 faixas do Semáforo (`0`, `1..5`, `> 5`) e o filtro `WHERE store_id = :store_id AND quantity > 0` do **Top 5 Parados**.
  - `KEY idx_products_category (category_id)` — acelera a verificação de `ON DELETE RESTRICT` e a contagem de produtos por categoria (`GROUP BY category_id`) na tela de Gestão da Loja.

---

### 2.5 Tabela `stock_movements`
Armazena o histórico de entradas (`in`) e saídas (`out`) de balcão.

| Coluna | Tipo MySQL | Nulo? | Padrão (`DEFAULT`) | Chave / Restrição | Finalidade |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | **`PK`** | Identificador único (usado também para o *Desfazer* imediato). |
| `store_id` | `INT UNSIGNED` | `NOT NULL` | — | **`FK`** → `stores(id)` | Loja onde ocorreu a movimentação. |
| `product_id` | `INT UNSIGNED` | `NOT NULL` | — | **`FK`** → `products(id)` | Produto cujo estoque foi alterado. |
| `user_id` | `INT UNSIGNED` | **`NULL`** | `NULL` | **`FK`** → `users(id)` | Autor do clique; fica `NULL` se o usuário for removido depois. |
| `type` | `ENUM('in', 'out')` | `NOT NULL` | — | — | Direção da movimentação (`in` = entrada `+`, `out` = saída `-`). |
| `quantity` | `INT UNSIGNED` | `NOT NULL` | `1` | **`CHECK (quantity >= 1)`** | Quantidade movimentada (`1` no balcão; preparado para lotes futuros). |
| `created_at` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | — | Momento exato da operação (base do recorte mensal). |

- **Chave Primária (`PK`):** `PRIMARY KEY (id)` (`BIGINT UNSIGNED` evita esgotamento em operação intensa de balcão).
- **Chaves Estrangeiras (`FK`):**
  - `fk_movements_store`: `FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE ON UPDATE CASCADE`.
  - `fk_movements_product`: `FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE` *(no MVP produtos não são excluídos; o `CASCADE` mantém consistência caso uma loja inteira seja removida)*.
  - `fk_movements_user`: `FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE` — **preserva todo o histórico de movimentações e rankings** quando o Proprietário remove um Gerente ou Atendente da equipe.
- **Restrições de Domínio e Índices para o Dashboard:**
  - `CONSTRAINT chk_movements_quantity CHECK (quantity >= 1)` — impede registros inválidos com quantidade zero.
  - `KEY idx_movements_ranking (store_id, type, created_at, product_id, quantity)` — *covering index* projetado para o **Top 5 Mais Vendidos**: filtra `store_id`, `type = 'out'` e `created_at >= início_do_mês`, agrupando `product_id` e somando `quantity` diretamente pelo índice.
  - `KEY idx_movements_product_type_date (product_id, type, created_at, quantity)` — *covering index* projetado para o `LEFT JOIN` do **Top 5 Parados** (a partir dos produtos com `quantity > 0`) e para consultas de histórico por produto.
  - `KEY idx_movements_user (user_id)` — exigido para performance do `ON DELETE SET NULL` ao remover um membro da equipe.

---

## 3. Como Cada Regra de Negócio é Garantida (Banco vs. Aplicação PHP)

| Regra de Negócio | Garantida no Banco (MySQL) | Garantida na Aplicação (PHP + PDO) |
| :--- | :--- | :--- |
| **Isolamento por loja (`store_id`)** | `store_id NOT NULL` + `FK` em todas as tabelas dependentes e índices compostos iniciados por `store_id`. | Toda query `SELECT`/`INSERT`/`UPDATE`/`DELETE` usa exclusivamente o `$_SESSION['store_id']` (nunca aceita `store_id` vindo do cliente) e valida que a `category_id` ou `product_id` pertence à mesma loja. |
| **E-mail único e relação `1:N` Usuário ↔ Loja** | `store_id NOT NULL` em `users` + `UNIQUE KEY uq_users_email (email)`. | Validação prévia com mensagem amigável em PT-BR + captura de erro `SQLSTATE 23000` em condições de corrida. |
| **1 único `owner` por loja no MVP** | `ENUM('owner', 'manager', 'attendant')` restringe perfis válidos. *(MySQL/MariaDB não possui índice único parcial `WHERE role = 'owner'`.)* | `seed.php` cria o `owner`; `settings.php` exige perfil `owner` na sessão, só aceita cadastrar `manager`/`attendant` e bloqueia exclusão de qualquer `owner` ou de si mesmo. |
| **Unicidade de categoria por loja** | `UNIQUE KEY uq_categories_store_name (store_id, name)` (*case-insensitive* via `utf8mb4_unicode_ci`). | Normalização de espaços (`trim` + colapso de espaços internos) antes de gravar e mensagem amigável em caso de duplicidade. |
| **Bloqueio de exclusão de categoria com produtos** | `fk_products_category` com **`ON DELETE RESTRICT`** impede a exclusão física mesmo em requisições concorrentes. | Consulta prévia da contagem de produtos vinculados para desabilitar o botão na UI e exibir feedback claro caso tente excluir. |
| **Unicidade de produto por loja** | `UNIQUE KEY uq_products_store_name (store_id, name)`. | Normalização do nome e validação prévia / tratamento de `SQLSTATE 23000` orientando a ajustar o saldo na lista de estoque. |
| **Saldo inicial sem movimentação de balcão** | `products.quantity DEFAULT 0` independente de `stock_movements`. | O cadastro em `product-new.php` executa apenas `INSERT INTO products` com a quantidade inicial, sem inserir linha em `stock_movements`. |
| **Estoque nunca negativo (`>= 0`)** | `products.quantity INT UNSIGNED NOT NULL` + `CHECK (quantity >= 0)` (qualquer `UPDATE` que resultasse em `< 0` falha no SGBD). | **Transação atômica (`beginTransaction`)** na saída: atualiza com `UPDATE products SET quantity = quantity - :qty WHERE id = :id AND store_id = :store_id AND quantity >= :qty` (ou `SELECT ... FOR UPDATE`), só inserindo em `stock_movements` se `rowCount() === 1`. |
| **Desfazer última movimentação (*Undo*) sem poluir ranking** | `PK` `stock_movements.id` identifica univocamente o clique recém-gravado; `INT UNSIGNED` impede saldo negativo ao estornar uma entrada. | **Transação atômica:** bloqueia e lê a movimentação (`WHERE id = :id AND store_id = :store_id FOR UPDATE`), reverte o saldo em `products` (`+qty` se era `out`, `-qty` com `quantity >= qty` se era `in`), executa **`DELETE FROM stock_movements WHERE id = :id`** e confirma (`commit`). |
| **Preservar histórico ao remover usuário da equipe** | `stock_movements.user_id NULL` + `fk_movements_user` com **`ON DELETE SET NULL`** desvincula o autor automaticamente sem apagar as movimentações. | `settings.php` executa `DELETE FROM users` apenas para `manager`/`attendant` da própria loja; os rankings mensais continuam intactos. |
| **Semáforo de Estoque (`0` / `1..5` / `> 5`)** | Índice `idx_products_store_quantity (store_id, quantity)` acelera contagens e filtros por faixa. | Regra derivada calculada na query/camada PHP (`0` = Zerado, `1..5` = Estoque Baixo, `> 5` = Estoque Normal), evitando redundância ou dessincronização de coluna de status. |
| **Rankings do mês calendário atual** | Índices `idx_movements_ranking` e `idx_movements_product_type_date` cobrem o filtro mensal por `type = 'out'`. | PHP calcula o início do mês calendário atual (`date('Y-m-01 00:00:00')`): **Top 5 Mais Vendidos** soma `out` do mês (`ORDER BY outputs DESC`); **Top 5 Parados** filtra **`products.quantity > 0`** com `LEFT JOIN` nas saídas do mês (`ORDER BY outputs ASC`). |
