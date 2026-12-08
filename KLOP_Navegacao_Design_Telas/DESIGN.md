# DESIGN.md — Diretrizes Visuais e Responsividade do KLOP

## 1. Princípio de Design do MVP
O design do **KLOP** prioriza **simplicidade, leitura instantânea e operação com uma mão no celular** (pensado para o balcão da loja e o dia a dia corrido do varejo). A interface adota uma estética limpa e moderna em **tons de azul e branco**, reservando cores semânticas fortes exclusivamente para o **Semáforo de Estoque** e feedbacks de status.

---

## 2. Paleta de Cores Oficial

### Cores Principais (Identidade Visual — Tons de Azul e Branco)

| Uso | Cor | Hex | Papel na Interface |
| :--- | :--- | :--- | :--- |
| **Fundo da Página** | Azul Claro | `#E9F1FA` | Fundo geral das telas e destaque suave para itens ativos do menu lateral. |
| **Ação Primária / Marca** | Azul Brilhante | `#00ABE4` | Logotipo **KLOP**, botões principais (`Entrar`, `Salvar Produto`, `+ Novo Produto`, `+`) e elementos de foco. |
| **Superfície / Cards** | Branco Puro | `#FFFFFF` | Menu lateral (sidebar), cartões de métricas, formulários e tabela de produtos. |
| **Texto Principal** | Grafite Escuro | `#0F172A` | Máximo contraste para títulos, nomes de produtos e quantidades. |
| **Texto Secundário** | Cinza Médio | `#64748B` | Subtítulos, rótulos de apoio, categorias e placeholders. |

### Cores Semânticas (Semáforo de Estoque e Alertas)

| Uso | Cor | Hex | Papel na Interface |
| :--- | :--- | :--- | :--- |
| **Semáforo: Crítico (0)** | Vermelho | `#DC2626` (fundo `#FEE2E2`) | Alerta imediato de produto zerado, ações destrutivas (`Excluir`/`Remover`) e mensagens de erro. |
| **Semáforo: Atenção (1–5)** | Amarelo / Âmbar | `#D97706` (fundo `#FEF3C7`) | Alerta de estoque baixo para reposição. |
| **Semáforo: Normal (>5)** | Verde | `#16A34A` (fundo `#DCFCE7`) | Estoque saudável e notificações de sucesso. |

---

## 3. Tipografia e Hierarquia
* **Fonte:** Sans-serif limpa e legível (`Inter`, `Roboto` ou fonte padrão do sistema).
* **Títulos de Tela:** `20px` a `24px`, negrito.
* **Nomes de Produtos:** `16px`, seminegrito.
* **Quantidade em Estoque:** `18px` a `20px`, negrito, com alinhamento tabular (números alinhados verticalmente).
* **Textos de apoio / Categorias:** `13px` a `14px`, regular.

---

## 4. Adaptação Responsiva (Computador vs. Celular)

### Layout no Computador (Desktop — >= 1024px)
* **Navegação:** Menu lateral fixo à esquerda (`Sidebar`, largura `240px`, fundo `#FFFFFF`) contendo logo **KLOP** em `#00ABE4`, links (`Dashboard`, `Estoque`, `Gestão da Loja` conforme permissão, com item ativo destacado em `#E9F1FA`) e botão `Sair` no rodapé.
* **Dashboard:** 3 cards do semáforo lado a lado na parte superior; abaixo, 2 colunas lado a lado para **Top 5 Mais Vendidos** e **Top 5 Parados**.
* **Estoque (`/products`):** Tabela limpa e espaçada dentro de um card branco com colunas: `Status` | `Produto` | `Categoria` | `Quantidade` | `Movimentação (- / +)`.
* **Cadastro de Produto:** Card branco centralizado com os 3 campos obrigatórios e botões `Cancelar` e `+ Salvar Produto`.
* **Gestão da Loja:** Dois cards lado a lado — `Categorias` à esquerda e `Equipe da Loja` à direita.

### Layout no Celular (Mobile — < 768px)
* **Navegação:** Barra superior compacta com o nome **KLOP** e nome da loja + **barra de navegação fixa no rodapé** (*Bottom Navigation Bar*) com ícones grandes (`Dashboard`, `Estoque`, `Loja`, `Sair`) — fácil de alcançar com o polegar.
* **Dashboard:** Os 3 cards do semáforo ficam empilhados (ou em grade compacta) no topo; abaixo, as listas de **Top 5 Mais Vendidos** e **Top 5 Parados** aparecem uma abaixo da outra.
* **Estoque (`/products`):** A tabela vira uma **lista de cards empilhados**. Cada card mostra no topo o selo colorido do semáforo, nome do produto e categoria; na parte inferior, exibe em destaque a quantidade no centro ladeada por **botões grandes `-` e `+` (mínimo `44x44px`)** para evitar erros de toque no balcão.
* **Cadastro de Produto:** Campos ocupando `100%` da largura da tela, com teclado numérico acionado automaticamente no campo `Quantidade Inicial` (`inputmode="numeric"`).

---

## 5. Padrão de Componentes e Feedback
* **Botões `+` e `-`:** Formato quadrado arredondado, alto contraste (botão `+` em `#00ABE4` com ícone branco e botão `-` em `#E9F1FA`) e área mínima de toque de `44x44px`. Quando a quantidade for `0`, o botão `-` fica opaco (`opacity: 0.4`) e inativo.
* **Semáforo:** Sempre combinar **cor + ícone + texto** (`Zerado`, `Baixo`, `Normal`) para garantir acessibilidade inclusive a usuários daltônicos.
* **Notificações (*Toasts*):** Pequenos avisos flutuantes no canto superior direito (desktop) ou acima da barra inferior (celular), desaparecendo automaticamente após 3 segundos.
* **Estados de Carregamento:** Uso de *skeletons* cinza/azul claro nas listas e texto de status dentro dos botões (`Salvando...`, `Entrando...`).

---

## 6. Telas Visuais Incluídas no Pacote
* `telas/01_login.png` — Tela de Login (`/login`)
* `telas/02_dashboard.png` — Dashboard — Visão Geral (`/dashboard`)
* `telas/03_estoque_movimentacao.png` — Estoque e Movimentação Rápida (`/products`)
* `telas/04_cadastro_produto.png` — Cadastro de Produto (`/products/new`)
* `telas/05_gestao_loja.png` — Gestão da Loja (`/settings`)
