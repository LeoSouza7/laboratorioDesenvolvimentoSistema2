# NAVEGACAO.md — Fluxo e Telas do Sistema KLOP

## 1. Visão Geral da Navegação
O **KLOP** é um painel web responsivo (celular e computador) para gestão rápida de estoque em pequenos varejos, com isolamento por loja (`store_id`) e controle de acesso por hierarquia (`owner`, `manager` e `attendant`).

### Lista de Telas do MVP
1. **Tela de Login (`/login`)** — Autenticação de acesso por e-mail e senha.
2. **Dashboard — Visão Geral (`/dashboard`)** — Semáforo resumido e rankings do mês ("Top 5 Mais Vendidos" e "Top 5 Parados").
3. **Estoque e Movimentação Rápida (`/products`)** — Lista geral de produtos com semáforo por cor e botões diretos de `+` e `-`.
4. **Cadastro de Produto (`/products/new`)** — Formulário enxuto de 3 campos obrigatórios (pode abrir como página dedicada ou modal sobre o Estoque).
5. **Gestão da Loja — Categorias e Equipe (`/settings`)** — Cadastro de categorias de produtos (`owner` e `manager`) e gerenciamento de usuários da loja (`owner`).

---

## 2. Fluxo Principal de Navegação do Usuário

### Fluxo A — Proprietário (`owner`) e Gerente (`manager`)
1. Acessa o sistema e cai na **Tela de Login (`/login`)**.
2. Insere e-mail e senha válidos → é redirecionado para o **Dashboard (`/dashboard`)**.
3. No **Dashboard**, visualiza o resumo do Semáforo de Estoque (quantos itens estão zerados, baixos ou normais) e os rankings **Top 5 Mais Vendidos** e **Top 5 Parados** do mês atual.
4. Pelo menu de navegação (ou clicando em um card do semáforo), acessa **Estoque (`/products`)**.
5. Na tela de **Estoque**, pode:
   - Ajustar quantidades em 1 clique usando **`+`** (entrada) e **`-`** (saída).
   - Clicar em **`+ Novo Produto`** → abre **Cadastro de Produto (`/products/new`)** → preenche os 3 campos obrigatórios → salva e retorna para a lista atualizada.
6. Pelo menu, acessa **Gestão da Loja (`/settings`)** para cadastrar novas categorias (e, no caso do `owner`, cadastrar ou remover atendentes/gerentes).
7. Ao clicar em **Sair**, a sessão é encerrada e o usuário retorna ao **Login (`/login`)**.

### Fluxo B — Atendente (`attendant`)
1. Acessa a **Tela de Login (`/login`)** com seu e-mail e senha.
2. Após autenticar, é redirecionado diretamente para **Estoque (`/products`)** (foco na operação rápida do dia a dia).
3. Visualiza a lista de produtos com as cores do semáforo e utiliza apenas os botões **`+`** e **`-`** para registrar entradas e saídas.
4. Não visualiza o botão `+ Novo Produto`, nem as opções de exclusão ou a tela de **Gestão da Loja (`/settings`)**.
5. Ao finalizar o turno, clica em **Sair** e volta ao **Login (`/login`)**.

```text
[Login]
   ├── (owner / manager) ──► [Dashboard] ◄──► [Estoque (+ / -)] ──► [Cadastro de Produto]
   │                              │                   │
   │                              └──────► [Gestão da Loja (Categorias / Equipe)]
   │
   └── (attendant) ──────────────────────► [Estoque (+ / -)]