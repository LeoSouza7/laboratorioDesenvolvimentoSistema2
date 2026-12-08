---

## Parte 1 — `DESIGN.md`

```markdown
# DESIGN.md — Diretrizes Visuais e Responsividade do KLOP

## 1. Princípio de Design do MVP
O design do **KLOP** prioriza **simplicidade, leitura instantânea e operação com uma mão no celular** (pensado para o balcão da loja e o dia a dia corrido do varejo). Como a identidade visual final será refinada em uma etapa posterior, o MVP adota uma estética **limpa, neutra e funcional**, onde as únicas cores fortes têm papel informativo (Semáforo de Estoque).

---

## 2. Paleta de Cores Funcional (Semântica)

| Uso | Cor Sugerida | Hex | Papel na Interface |
| :--- | :--- | :--- | :--- |
| **Fundo da Página** | Cinza Muito Claro | `#F8FAFC` | Reduz cansaço visual e destaca os cards brancos. |
| **Superfície / Cards** | Branco Puro | `#FFFFFF` | Contêineres de produtos, formulários e rankings. |
| **Texto Principal** | Grafite Escuro | `#0F172A` | Máximo contraste para nomes de produtos e números. |
| **Texto Secundário** | Cinza Médio | `#64748B` | Categorias, rótulos de apoio e datas. |
| **Ação Primária** | Azul Petróleo / Índigo | `#2563EB` | Botões principais (`Entrar`, `Salvar`, `+ Novo Produto`). |
| **Semáforo: Crítico (0)** | Vermelho | `#DC2626` (fundo `#FEE2E2`) | Alerta imediato de produto zerado e mensagens de erro. |
| **Semáforo: Atenção (1–5)** | Amarelo / Âmbar | `#D97706` (fundo `#FEF3C7`) | Alerta de estoque baixo para reposição. |
| **Semáforo: Normal (>5)** | Verde | `#16A34A` (fundo `#DCFCE7`) | Estoque saudável e mensagens de sucesso. |

---

## 3. Tipografia e Hierarquia
* **Fonte:** Sans-serif limpa e legível (`Inter`, `Roboto` ou fonte padrão do sistema).
* **Títulos de Tela:** `20px` a `24px`, negrito.
* **Nomes de Produtos:** `16px`, seminegrito.
* **Quantidade em Estoque:** `18px` a `20px`, negrito, com alinhamento tabular (números alinhados verticalmente).
* **Textos de apoio / Categorias:** `13px` a `14px`, regular.

---

## 4. Adaptação Responsiva (Computador vs. Celular)

### Layout no Computador (Desktop — ≥ 1024px)
* **Navegação:** Menu lateral fixo à esquerda (`Sidebar`, largura `240px`) contendo logo **KLOP**, nome da loja, links (`Dashboard`, `Estoque`, `Gestão da Loja` conforme permissão) e botão `Sair` no rodapé.
* **Dashboard:** 3 cards do semáforo lado a lado na parte superior; abaixo, 2 colunas lado a lado para **Top 5 Mais Vendidos** e **Top 5 Parados**.
* **Estoque (`/products`):** Tabela limpa e espaçada com colunas: `Status (Semáforo)` | `Produto` | `Categoria` | `Quantidade` | `Movimentação (- / +)`.
* **Cadastro de Produto:** Card centralizado (largura máxima `480px`) ou modal centralizado.

### Layout no Celular (Mobile — < 768px)
* **Navegação:** Barra superior compacta com o nome **KLOP** e nome da loja + **barra de navegação fixa no rodapé** (*Bottom Navigation Bar*) com ícones grandes (`Dashboard`, `Estoque`, `Loja`, `Sair`) — fácil de alcançar com o polegar.
* **Dashboard:** Os 3 cards do semáforo ficam empilhados (ou em grade compacta) no topo; abaixo, as listas de **Top 5 Mais Vendidos** e **Top 5 Parados** aparecem uma abaixo da outra.
* **Estoque (`/products`):** A tabela vira uma **lista de cards empilhados**. Cada card mostra no topo o ponto colorido do semáforo, nome do produto e categoria; na parte inferior, exibe em destaque a quantidade no centro ladeada por **botões grandes `-` e `+` (mínimo `44x44px`)** para evitar erros de toque no balcão.
* **Cadastro de Produto:** Campos ocupando `100%` da largura da tela, com teclado numérico acionado automaticamente no campo `Quantidade Inicial` (`inputmode="numeric"`).

---

## 5. Padrão de Componentes e Feedback
* **Botões `+` e `-`:** Formato quadrado arredondado, borda visível, alto contraste e área mínima de toque de `44x44px`. Quando a quantidade for `0`, o botão `-` fica opaco (`opacity: 0.4`) e inativo.
* **Semáforo:** Sempre combinar **cor + texto/ícone** (ex.: tag vermelha escrita `Zerado`, amarela `Baixo`, verde `Normal`) para garantir acessibilidade inclusive a usuários daltônicos.
* **Notificações (*Toasts*):** Pequenos avisos flutuantes no canto superior direito (desktop) ou acima da barra inferior (celular), desaparecendo automaticamente após 3 segundos.
* **Estados de Carregamento:** Uso de *skeletons* cinza claro nas listas e texto de status dentro dos botões (`Salvando...`, `Entrando...`).