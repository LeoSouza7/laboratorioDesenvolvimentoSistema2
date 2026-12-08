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
```

---

## 3. Detalhamento de Cada Tela

### Tela 1: Login (`/login`)
* **Acesso:** Público (usuários já autenticados são redirecionados automaticamente para a tela inicial do seu perfil).
* **Campos:**
  * `E-mail` (obrigatório, formato e-mail).
  * `Senha` (obrigatório, campo mascarado com opção de exibir/ocultar).
* **Botões:**
  * `Entrar` (ação primária).
* **Mensagens:**
  * Orientação inicial: *"Acesse o painel da sua loja para controlar o estoque."*
* **Estados da Tela:**
  * **Carregamento:** Botão `Entrar` fica desabilitado exibindo spinner e texto *"Entrando..."*.
  * **Lista vazia:** Não aplicável.
  * **Sucesso:** Mensagem breve *"Login realizado! Redirecionando..."* e entrada imediata no sistema.
  * **Erro:** Alerta vermelho acima do formulário: *"E-mail ou senha incorretos. Verifique seus dados e tente novamente."* ou *"Preencha todos os campos obrigatórios."*

---

### Tela 2: Dashboard — Visão Geral (`/dashboard`)
* **Acesso:** `owner` e `manager`.
* **Campos:** Nenhum campo de digitação (tela de visualização rápida).
* **Componentes e Botões:**
  * 3 Cards do **Semáforo de Estoque** (clicáveis para ir ao Estoque):
    * **Vermelho (Zerados):** quantidade de produtos com estoque = `0`.
    * **Amarelo (Estoque Baixo):** quantidade de produtos com estoque entre `1` e `5`.
    * **Verde (Estoque Normal):** quantidade de produtos com estoque `> 5`.
  * Bloco **Top 5 Mais Vendidos (Mês Atual):** lista com nome do produto e total de saídas no mês.
  * Bloco **Top 5 Parados (Mês Atual):** lista com nome do produto e total de saídas (zero ou menor volume) no mês.
  * Botão de atalho: `Ver Estoque Completo` (leva para `/products`).
  * Botão de atalho: `+ Novo Produto` (leva para `/products/new`).
* **Mensagens:**
  * Subtítulo com referência do período: *"Resumo do estoque e movimentações de [Mês/Ano atual]"*.
* **Estados da Tela:**
  * **Carregamento:** Cards e listas exibem esqueletos animados (*skeleton loading*) enquanto os indicadores são calculados.
  * **Lista vazia:**
    * Sem produtos cadastrados: *"Sua loja ainda não tem produtos cadastrados. Cadastre o primeiro item para ativar o painel."* + botão `+ Novo Produto`.
    * Sem movimentações no mês: *"Nenhuma saída registrada neste mês ainda."* nos blocos de ranking.
  * **Sucesso:** Cards do semáforo e rankings renderizados com os números atualizados da loja.
  * **Erro:** Banner de aviso *"Não foi possível carregar os dados do painel agora."* + botão `Tentar novamente`.

---

### Tela 3: Estoque e Movimentação Rápida (`/products`)
* **Acesso:** `owner`, `manager` e `attendant`.
* **Campos:** Nenhum campo de filtro avançado no MVP (listagem direta e limpa).
* **Botões:**
  * `+ Novo Produto` (no topo da tela — visível apenas para `owner` e `manager`).
  * Em cada linha/card de produto:
    * Botão **`-`** (registra saída de 1 unidade). Fica desabilitado visualmente quando a quantidade é `0`.
    * Botão **`+`** (registra entrada de 1 unidade).
* **Informações exibidas por item:**
  * Indicador visual do **Semáforo** (bolinha/tag Vermelha `= 0`, Amarela `1–5`, Verde `> 5`).
  * Nome do produto e nome da categoria.
  * Quantidade atual em destaque.
* **Mensagens:**
  * Aviso ao tentar diminuir estoque zerado: *"O estoque não pode ficar negativo."*
* **Estados da Tela:**
  * **Carregamento:**
    * Carregamento inicial da lista: linhas/cards em *skeleton loading*.
    * Durante clique no `+` ou `-`: botões do item específico ficam brevemente bloqueados com indicador sutil para evitar clique duplo acidental.
  * **Lista vazia:** Ilustração simples + texto *"Nenhum produto cadastrado no estoque."* (com botão `+ Novo Produto` se for `owner`/`manager`, ou *"Peça ao gerente ou proprietário para cadastrar os produtos."* se for `attendant`).
  * **Sucesso:** Número da quantidade e cor do semáforo atualizam na hora + notificação discreta (*toast*): *"Entrada registrada (+1)"* ou *"Saída registrada (-1)"*.
  * **Erro:** Notificação vermelha (*toast*): *"Erro ao atualizar o estoque. Verifique sua conexão e tente novamente."* (a quantidade volta ao valor anterior).

---

### Tela 4: Cadastro de Produto (`/products/new`)
* **Acesso:** `owner` e `manager`.
* **Campos (máximo de 3 campos obrigatórios, conforme MVP):**
  * `Nome do Produto` (texto, obrigatório, único dentro da loja).
  * `Quantidade Inicial` (número inteiro >= 0, obrigatório).
  * `Categoria` (lista suspensa / *select* puxada da tabela `categories`, obrigatório).
* **Botões:**
  * `Salvar Produto` (ação primária).
  * `Cancelar` / `Voltar` (retorna para `/products`).
* **Mensagens:**
  * Ajuda abaixo do campo nome: *"Não é permitido cadastrar dois produtos com o mesmo nome na loja."*
* **Estados da Tela:**
  * **Carregamento:** Botão `Salvar Produto` desabilitado com texto *"Salvando..."*.
  * **Lista vazia (sem categorias):** Caso a loja ainda não tenha nenhuma categoria cadastrada, o campo `Categoria` exibe aviso *"Cadastre ao menos uma categoria antes de criar um produto."* + link direto para **Gestão da Loja (`/settings`)**.
  * **Sucesso:** Redireciona para `/products` exibindo o novo produto imediatamente na lista + *toast* verde: *"Produto cadastrado com sucesso!"*.
  * **Erro:** Mensagem destacada junto ao campo ou no topo do formulário:
    * Nome repetido: *"Já existe um produto com este nome na sua loja. Atualize a quantidade dele na lista de estoque."*
    * Quantidade inválida: *"A quantidade inicial deve ser igual ou maior que zero."*
    * Falha de servidor: *"Não foi possível salvar o produto. Tente novamente."*

---

### Tela 5: Gestão da Loja — Categorias e Equipe (`/settings`)
* **Acesso:** `owner` (vê seções **Categorias** e **Equipe**) e `manager` (vê apenas **Categorias**).
* **Campos — Seção Categorias:**
  * `Nome da Categoria` (texto, obrigatório).
* **Campos — Seção Equipe (somente `owner`):**
  * `Nome do Usuário` (texto, obrigatório).
  * `E-mail` (e-mail, obrigatório, único).
  * `Senha Provisória` (senha, obrigatório).
  * `Nível de Acesso` (*select*: `Gerente` ou `Atendente`, obrigatório).
* **Botões:**
  * `Adicionar Categoria` e `Excluir` (ao lado de cada categoria sem produtos vinculados).
  * `Adicionar Membro` e `Remover` (ao lado de gerentes/atendentes; o `owner` não pode excluir a si mesmo).
* **Mensagens:**
  * Regra de exclusão: *"Categorias com produtos vinculados não podem ser excluídas."*
* **Estados da Tela:**
  * **Carregamento:** Botões de envio exibem *"Salvando..."* e listas exibem *skeleton loading*.
  * **Lista vazia:**
    * Categorias: *"Nenhuma categoria cadastrada. Crie a primeira acima (ex.: Bebidas, Mercearia)."*
    * Equipe: *"Apenas você está cadastrado nesta loja. Adicione atendentes ou gerentes acima."*
  * **Sucesso:** *Toast* verde *"Categoria adicionada com sucesso!"* ou *"Usuário cadastrado com sucesso!"* e atualização imediata da lista.
  * **Erro:** *Toast* ou alerta vermelho (*"Este e-mail já está em uso."*, *"Não é possível excluir uma categoria que possui produtos."* ou *"Erro ao processar solicitação."*).
