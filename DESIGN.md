# DESIGN.md — Diretrizes Visuais e Responsividade do KLOP

> **Referência oficial aprovada:** [`dashboard.html`](dashboard.html) (revisado e aprovado em desktop e mobile — Dezembro/2026).
> Todas as próximas páginas do KLOP **devem** reutilizar exatamente os padrões técnicos e visuais descritos nas seções 6 a 12.

## 1. Princípio de Design do MVP
O design do **KLOP** prioriza **simplicidade, leitura instantânea e operação com uma mão no celular** (pensado para o balcão da loja e o dia a dia corrido do varejo). Como a identidade visual final será refinada em uma etapa posterior, o MVP adota uma estética **limpa, neutra e funcional**, onde as únicas cores fortes têm papel informativo (Semáforo de Estoque).

---

## 2. Paleta de Cores Funcional (Semântica)

| Uso | Cor | Hex | Papel na Interface |
| :--- | :--- | :--- | :--- |
| **Fundo da Página** | Azul Gelo | `#E9F1FA` | Reduz cansaço visual e destaca os cards brancos. |
| **Superfície / Sidebar / Cards** | Branco Puro | `#FFFFFF` | Sidebar, barras de navegação, cards, formulários e rankings. |
| **Cor Primária (marca)** | Azul KLOP | `#00ABE4` | Logo `KLOP`, botões principais, anel de foco, indicador do item ativo. |
| **Primária — hover** | Azul KLOP escuro | `#0098CC` | Estado `hover` do botão primário. |
| **Primária — fundo suave** | Azul Claro | `#E0F4FC` | Fundo do item de menu ativo e marcadores de ranking. |
| **Texto Principal** | Grafite Escuro | `#0F172A` | Títulos, nomes de produtos, números e texto sobre o botão primário. |
| **Texto de Menu (inativo)** | Ardósia | `#334155` (sidebar) / `#475569` (bottom nav) | Links de navegação não ativos. |
| **Texto Secundário** | Cinza Médio | `#64748B` | Subtítulos, categorias, rótulos de apoio, unidades e datas. |
| **Bordas / Divisores** | Cinza Claro | `slate-200` (`#E2E8F0`) | Bordas de cards, sidebar, barras e divisores de listas. |
| **Semáforo: Crítico (0)** | Vermelho | `#DC2626` (fundo `#FEE2E2`, texto `#B91C1C`) | Produto zerado e mensagens de erro. |
| **Semáforo: Atenção (1–5)** | Âmbar | `#D97706` (fundo `#FEF3C7`, texto `#92400E`) | Estoque baixo para reposição. |
| **Semáforo: Normal (>5)** | Verde | `#16A34A` (fundo `#DCFCE7`, texto `#166534`) | Estoque saudável e mensagens de sucesso. |

> [!IMPORTANT]
> **Regras de contraste (WCAG AA):**
> - O texto sobre o botão primário `#00ABE4` é **sempre `#0F172A`** (contraste 6,7:1). **Nunca** use texto branco sobre `#00ABE4` (2,6:1 — reprovado).
> - Nos badges do Semáforo, a cor oficial (`#DC2626`, `#D97706`, `#16A34A`) é usada no **ícone e na borda lateral**; o **texto** usa o tom escuro da mesma família (`#B91C1C`, `#92400E`, `#166534`).
> - As cores semânticas são **exclusivas** do Semáforo de Estoque e de mensagens de erro/sucesso.

---

## 3. Tipografia e Hierarquia
* **Fonte:** `Inter` (Google Fonts), com fallback `ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif`.
* **Títulos de Tela:** `24px`, negrito.
* **Nomes de Produtos:** `16px`, seminegrito.
* **Quantidade em Estoque:** `18px` a `20px`, negrito, com alinhamento tabular (números alinhados verticalmente).
* **Textos de apoio / Categorias:** `13px` a `14px`, regular.

> Os tokens Tailwind exatos de cada nível estão na **Seção 11**.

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

### Faixa Intermediária (Tablet — 768px a 1023px)
* Usa o **mesmo layout do celular** (barra superior + Bottom Navigation). A troca para Sidebar acontece **somente** no breakpoint `lg` (`≥ 1024px`).
* Grades internas podem abrir colunas a partir de `sm` (`≥ 640px`) e `md` (`≥ 768px`), como os cards do semáforo (`sm:grid-cols-3`).

---

## 5. Padrão de Componentes e Feedback
* **Botões `+` e `-`:** Formato quadrado arredondado, borda visível, alto contraste e área mínima de toque de `44x44px`. Quando a quantidade for `0`, o botão `-` fica opaco (`opacity: 0.4`) e inativo.
* **Semáforo:** Sempre combinar **cor + texto/ícone** (ex.: tag vermelha escrita `Zerado`, amarela `Baixo`, verde `Normal`) para garantir acessibilidade inclusive a usuários daltônicos.
* **Notificações (*Toasts*):** Pequenos avisos flutuantes no canto superior direito (desktop) ou acima da barra inferior (celular), desaparecendo automaticamente após 3 segundos.
* **Estados de Carregamento:** Uso de *skeletons* cinza claro nas listas e texto de status dentro dos botões (`Salvando...`, `Entrando...`).

---

## 6. Convenções de Código
* **Código-fonte em inglês:** nomes de arquivos (`dashboard.html`, `products.html`, `product-new.html`, `settings.html`, `login.html`), IDs (`app-sidebar`, `mobile-topbar`, `main-content`, `bottom-nav`), atributos `data-*` e comentários.
* **Interface em Português do Brasil:** todos os textos visíveis, `aria-label`, `title` e textos `sr-only`.
* **HTML5 semântico obrigatório:** `<aside>` (sidebar), `<nav>` (menus), `<header>` (topo mobile e cabeçalho da página), `<main>` (conteúdo), `<section>` com `aria-labelledby` apontando para o `<h2>` correspondente.
* **Sem build:** tudo via CDN, funcionando direto no navegador/XAMPP.
* **Ícones:** SVG inline no estilo **Tabler Icons** (`viewBox="0 0 24 24"`, `stroke-width="2"`, `stroke-linecap="round"`, `stroke-linejoin="round"`), sempre com `aria-hidden="true" focusable="false"`. Não usar classes `icon-[tabler--*]` do FlyonUI (exigem build).

---

## 7. Boilerplate Obrigatório (CDN, Fontes e Tema)

### 7.1 `<html>` e `<head>`

```html
<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <title>[Nome da Tela] | KLOP</title>
  <meta name="description" content="[Descrição da tela em pt-BR]" />

  <!-- Font: Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />

  <!-- FlyonUI (precompiled component CSS via CDN) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flyonui@2/flyonui.min.css" />

  <!-- Tailwind CSS v4 (browser build, no compilation step required) -->
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

  <style type="text/tailwindcss">
    @theme {
      --font-sans: "Inter", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    }
  </style>

  <style>
    /* Map FlyonUI theme tokens to the KLOP official palette */
    html[data-theme="light"] {
      --color-primary: #00ABE4;
      /* Dark text on the primary color keeps WCAG AA contrast (6.7:1) */
      --color-primary-content: #0F172A;
      --color-base-100: #FFFFFF;
      --color-base-200: #E9F1FA;
      --color-base-content: #0F172A;
    }

    body {
      font-family: "Inter", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    }

    /* Respect users who prefer reduced motion */
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after {
        transition-duration: 0.01ms !important;
        animation-duration: 0.01ms !important;
      }
    }
  </style>
</head>
```

> [!NOTE]
> A ordem importa: **FlyonUI CSS antes do script do Tailwind**, para que as classes utilitárias (ex.: `bg-[#00ABE4]`) prevaleçam sobre os estilos de componente do FlyonUI.

### 7.2 Abertura do `<body>` e Skip Link (primeiro item do `Tab`)

```html
<body class="min-h-screen bg-[#E9F1FA] text-[#0F172A] antialiased">

  <!-- Skip link: first Tab stop for keyboard users -->
  <a href="#main-content"
     class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:font-semibold focus:text-[#0F172A] focus:shadow-lg outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">
    Pular para o conteúdo principal
  </a>
```

### 7.3 Final do `<body>`

```html
  <!-- FlyonUI interactive components (loaded for future use; no build step) -->
  <script src="https://cdn.jsdelivr.net/npm/flyonui@2/dist/index.js" defer></script>

  <script>
    // Logout: no back-end yet, so simply return to the login screen
    document.querySelectorAll('[data-logout]').forEach(function (button) {
      button.addEventListener('click', function () {
        window.location.href = 'login.html';
      });
    });
  </script>
</body>
</html>
```

### 7.4 Ordem estrutural do DOM (garante ordem lógica de `Tab`)

```text
<body>
 ├── Skip link  (#main-content)
 ├── <aside id="app-sidebar">     → visível apenas ≥ 1024px  (hidden lg:flex)
 ├── <header id="mobile-topbar">  → visível apenas < 1024px  (lg:hidden)
 ├── <main id="main-content">     → conteúdo da página
 ├── <nav id="bottom-nav">        → visível apenas < 1024px  (lg:hidden) — SEMPRE depois do <main>
 └── scripts
```

> Elementos ocultos com `hidden` / `lg:hidden` (`display: none`) saem automaticamente da ordem de `Tab`, evitando foco duplicado entre Sidebar e Bottom Navigation.

---

## 8. Sidebar (Desktop — ≥ 1024px)

### 8.1 Estrutura completa

```html
<aside id="app-sidebar"
       class="hidden lg:flex fixed inset-y-0 left-0 z-40 w-[240px] flex-col border-r border-slate-200 bg-white"
       aria-label="Menu lateral">
  <div class="px-6 pt-8 pb-6">
    <a href="dashboard.html"
       class="inline-block rounded-md outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2"
       aria-label="KLOP — ir para o Dashboard">
      <span class="block text-4xl font-extrabold tracking-tight text-[#00ABE4]" aria-hidden="true">KLOP</span>
    </a>
    <p class="mt-1 text-sm text-[#64748B]">Mercearia São José</p>
  </div>

  <nav class="flex-1 px-4" aria-label="Navegação principal">
    <ul class="flex flex-col gap-1">
      <li><!-- ACTIVE item (see 8.2) --></li>
      <li><!-- INACTIVE item (see 8.3) --></li>
    </ul>
  </nav>

  <div class="border-t border-slate-200 p-4">
    <button type="button" data-logout
            class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 py-2.5 font-medium text-[#334155] transition-colors hover:bg-slate-100 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">
      <svg class="size-5 shrink-0" aria-hidden="true" focusable="false" ...>...</svg>
      Sair
    </button>
  </div>
</aside>
```

### 8.2 Item ativo (Sidebar)
Destaque = **fundo `#E0F4FC`** + **texto `#0F172A` seminegrito** + **barra vertical `#00ABE4` de 4px** colada à borda esquerda (pseudo-elemento `before:`) + **`aria-current="page"`**.

```html
<a href="dashboard.html" aria-current="page"
   class="relative flex min-h-11 items-center gap-3 rounded-lg bg-[#E0F4FC] px-3 py-2.5 font-semibold text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] before:absolute before:-left-4 before:top-1 before:bottom-1 before:w-1 before:rounded-r before:bg-[#00ABE4]">
  <svg class="size-5 shrink-0 text-[#0F172A]" aria-hidden="true" focusable="false" ...>...</svg>
  Dashboard
</a>
```

### 8.3 Item inativo (Sidebar)

```html
<a href="products.html"
   class="flex min-h-11 items-center gap-3 rounded-lg px-3 py-2.5 font-medium text-[#334155] transition-colors hover:bg-slate-100 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">
  <svg class="size-5 shrink-0" aria-hidden="true" focusable="false" ...>...</svg>
  Estoque
</a>
```

### 8.4 Itens e destinos do menu

| Rótulo (Sidebar) | Rótulo (Bottom Nav) | Arquivo | Ícone Tabler | Permissão |
| :--- | :--- | :--- | :--- | :--- |
| Dashboard | Dashboard | `dashboard.php` | `layout-dashboard` | `owner`, `manager` |
| Estoque | Estoque | `products.php` | `package` | todos |
| Gestão da Loja | Loja | `settings.php` | `building-store` | `owner`, `manager` |
| Sair (formulário `POST`) | Sair | `POST logout.php` (com CSRF) | `logout` | todos |

> Para mover o destaque em outras páginas, aplique as classes do **8.2** e `aria-current="page"` no link da página atual e as classes do **8.3** em todos os demais. Todas as telas protegidas reutilizam [`includes/partials/app-nav.php`](includes/partials/app-nav.php) e [`includes/partials/bottom-nav.php`](includes/partials/bottom-nav.php).

### 8.5 Bloco do usuário logado e botão Sair via `POST` (Sidebar — Desktop)
Fica no rodapé da Sidebar (`border-t border-slate-200 p-4`), exibindo avatar circular com iniciais (`bg-[#E0F4FC] text-[#0F172A]`), nome completo (com `truncate` e `title`) e perfil (`Proprietário`, `Gerente` ou `Atendente`), seguido do formulário `POST` para `logout.php` com token CSRF:

```html
<div class="border-t border-slate-200 p-4">
  <div id="sidebar-user" class="mb-2 flex items-center gap-3 px-3 py-2">
    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#E0F4FC] text-sm font-bold text-[#0F172A]" aria-hidden="true">AD</span>
    <div class="min-w-0">
      <p class="truncate text-sm font-semibold text-[#0F172A]" title="Administrador">
        <span class="sr-only">Usuário conectado: </span>Administrador
      </p>
      <p class="truncate text-xs text-[#64748B]">
        <span class="sr-only">Perfil: </span>Proprietário
      </p>
    </div>
  </div>

  <form method="post" action="logout.php">
    <input type="hidden" name="_csrf_token" value="..." />
    <button type="submit" data-logout
            class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 py-2.5 font-medium text-[#334155] transition-colors hover:bg-slate-100 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">
      <svg class="size-5 shrink-0" aria-hidden="true" focusable="false" ...>...</svg>
      Sair
    </button>
  </form>
</div>
```

---

## 9. Navegação Mobile/Tablet (< 1024px)

### 9.1 Barra superior compacta

```html
<header id="mobile-topbar"
        class="lg:hidden sticky top-0 z-30 flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3">
  <a href="dashboard.php"
     class="flex min-h-11 min-w-0 items-center gap-2 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2"
     aria-label="KLOP, Mercearia São José — ir para o Dashboard">
    <span class="text-2xl font-extrabold tracking-tight text-[#00ABE4]" aria-hidden="true">KLOP</span>
    <span class="h-5 w-px shrink-0 bg-slate-300" aria-hidden="true"></span>
    <span class="truncate text-sm font-medium text-[#64748B]" aria-hidden="true">Mercearia São José</span>
  </a>

  <!-- Chip do usuário logado (ver 9.6) -->
</header>
```

### 9.2 Bottom Navigation Bar (estrutura)

```html
<nav id="bottom-nav"
     class="lg:hidden fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)] shadow-[0_-2px_8px_rgba(15,23,42,0.06)]"
     aria-label="Navegação principal">
  <!-- grid-cols-4 para owner/manager (Dashboard, Estoque, Loja, Sair) | grid-cols-2 para attendant (Estoque, Sair) -->
  <ul class="mx-auto grid max-w-lg grid-cols-4">
    <li><!-- ACTIVE item (9.3) --></li>
    <li><!-- INACTIVE item (9.4) --></li>
    <li><!-- INACTIVE item (9.4) --></li>
    <li><!-- Logout form/button (9.5) --></li>
  </ul>
</nav>
```

### 9.3 Item ativo (Bottom Nav)
Destaque = **"pílula" `#E0F4FC`** (`h-8 w-14 rounded-full`) atrás do ícone + **rótulo `#0F172A` seminegrito** + **`aria-current="page"`**.

```html
<a href="dashboard.php" aria-current="page"
   class="flex min-h-16 flex-col items-center justify-center gap-1 px-1 py-2 text-xs font-semibold text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#00ABE4]">
  <span class="flex h-8 w-14 items-center justify-center rounded-full bg-[#E0F4FC]">
    <svg class="size-6" aria-hidden="true" focusable="false" ...>...</svg>
  </span>
  Dashboard
</a>
```

### 9.4 Item inativo (Bottom Nav)

```html
<a href="products.php"
   class="flex min-h-16 flex-col items-center justify-center gap-1 px-1 py-2 text-xs font-medium text-[#475569] hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#00ABE4]">
  <span class="flex h-8 w-14 items-center justify-center rounded-full">
    <svg class="size-6" aria-hidden="true" focusable="false" ...>...</svg>
  </span>
  Estoque
</a>
```

> O item `Loja` recebe `aria-label="Loja — Gestão da Loja"` (o rótulo acessível **começa** com o texto visível, conforme WCAG 2.5.3).

### 9.5 Botão Sair via `POST` (Bottom Nav)

```html
<form method="post" action="logout.php" class="h-full">
  <input type="hidden" name="_csrf_token" value="..." />
  <button type="submit" data-logout
          class="flex min-h-16 w-full flex-col items-center justify-center gap-1 px-1 py-2 text-xs font-medium text-[#475569] hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#00ABE4] cursor-pointer">
    <span class="flex h-8 w-14 items-center justify-center rounded-full">
      <svg class="size-6" aria-hidden="true" focusable="false" ...>...</svg>
    </span>
    Sair
  </button>
</form>
```

### 9.6 Chip do usuário logado (Topo Mobile/Tablet)
Exibido à direita na `#mobile-topbar`. Em telas muito estreitas (`< 400px`), mostra apenas o avatar circular com iniciais (mantendo o nome e perfil acessíveis via `sr-only` e `title`); a partir de `400px` (`min-[400px]:block`), exibe também nome e perfil alinhados à direita:

```html
<div id="mobile-user" class="flex shrink-0 items-center gap-2">
  <p class="sr-only">Usuário conectado: Administrador, perfil Proprietário</p>
  <div class="hidden text-right min-[400px]:block" aria-hidden="true">
    <p class="max-w-[8rem] truncate text-sm font-semibold leading-tight text-[#0F172A]">Administrador</p>
    <p class="text-xs leading-tight text-[#64748B]">Proprietário</p>
  </div>
  <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#E0F4FC] text-sm font-bold text-[#0F172A]"
        title="Administrador — Proprietário" aria-hidden="true">AD</span>
</div>
```

> [!NOTE]
> Na Bottom Nav o anel de foco é **`ring-inset`**, pois os itens encostam nas bordas da tela e um anel externo seria cortado.

---

## 10. Padrões de Componentes (Classes Exatas)

### 10.1 Contêiner principal

```html
<main id="main-content" tabindex="-1"
      class="outline-none lg:ml-[240px] px-4 pt-6 pb-28 sm:px-6 lg:px-10 lg:pt-10 lg:pb-10">
  <div class="mx-auto max-w-6xl">
    <!-- page content -->
  </div>
</main>
```

* `lg:ml-[240px]` compensa a Sidebar fixa.
* `pb-28` (112px) no mobile evita que a Bottom Navigation cubra o conteúdo; volta para `lg:pb-10` no desktop.
* `tabindex="-1"` permite que o Skip Link mova o foco para o conteúdo.

### 10.2 Cabeçalho da página (título + subtítulo + ações)

```html
<header class="mb-6 flex flex-col gap-4 md:flex-row md:items-start md:justify-between lg:mb-8">
  <div>
    <h1 class="text-2xl font-bold leading-tight tracking-tight text-[#0F172A]">[Título da Tela]</h1>
    <p class="mt-1 text-sm text-[#64748B]">[Subtítulo]</p>
  </div>
  <div class="flex flex-col gap-3 sm:flex-row">
    <!-- secondary button first, primary button last -->
  </div>
</header>
```

* Um único `<h1>` por página. Seções usam `<h2>` (visível ou `sr-only`).
* No mobile os botões ficam empilhados e com largura total (`flex-col`); lado a lado a partir de `sm`.

### 10.3 Botão primário (`#00ABE4`)

```html
<a href="product-new.html"
   class="btn btn-primary min-h-11 h-auto rounded-lg border-[#00ABE4] bg-[#00ABE4] px-5 text-base font-semibold text-[#0F172A] shadow-sm hover:border-[#0098CC] hover:bg-[#0098CC] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
  <span aria-hidden="true" class="text-lg leading-none">+</span>
  Novo Produto
</a>
```

* Use `<a>` para navegação e `<button type="button|submit">` para ações — **mesmas classes**.
* Símbolos decorativos (`+`) ficam em `<span aria-hidden="true">`.
* Texto **sempre** `#0F172A` (ver regra de contraste na Seção 2).

### 10.4 Botão secundário (contorno)

```html
<a href="products.html"
   class="btn btn-outline min-h-11 h-auto rounded-lg border-slate-300 bg-white px-5 text-base font-medium text-[#0F172A] hover:border-slate-400 hover:bg-slate-50 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
  Ver Estoque Completo
</a>
```

### 10.5 Card de conteúdo (estático)

```html
<section aria-labelledby="[section-id]-title" class="card rounded-xl border border-slate-200 bg-white shadow-sm">
  <div class="card-body p-5 sm:p-6">
    <div class="mb-2 flex items-center justify-between gap-2">
      <h2 id="[section-id]-title" class="card-title text-lg font-bold text-[#0F172A]">[Título do Card]</h2>
      <span class="text-xs font-medium text-[#64748B]">[Rótulo de apoio]</span>
    </div>
    <!-- card content -->
  </div>
</section>
```

### 10.6 Card clicável (link inteiro)

```html
<a href="[destino]"
   class="card group h-full rounded-xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
  <div class="card-body p-4 sm:p-5">
    <!-- content -->
    <span class="sr-only">— [descrição da ação em pt-BR]</span>
  </div>
</a>
```

* O card inteiro é **um único link** (uma parada de `Tab`).
* Complementar o contexto com `<span class="sr-only">` em vez de `aria-label` (mantém o texto visível como parte do nome acessível).

### 10.7 Card do Semáforo de Estoque
Card clicável (10.6) + **borda lateral esquerda de 4px na cor oficial** + badge + número grande. Agrupar os 3 cards em lista:

```html
<section aria-labelledby="stock-status-title" class="mb-6 lg:mb-8">
  <h2 id="stock-status-title" class="sr-only">Semáforo de Estoque</h2>
  <ul class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:gap-4 lg:gap-5">
    <li>
      <a href="products.html?status=out"
         class="card group h-full rounded-xl border border-slate-200 border-l-4 border-l-[#DC2626] bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
        <div class="card-body flex-row items-center justify-between gap-4 p-4 sm:flex-col sm:items-start sm:p-5">
          <!-- badge (10.8) -->
          <span class="flex items-baseline gap-1.5">
            <span class="text-4xl font-bold tabular-nums text-[#0F172A]">3</span>
            <span class="text-sm text-[#64748B]">produtos</span>
          </span>
          <span class="sr-only">— ver produtos zerados no estoque</span>
        </div>
      </a>
    </li>
    <!-- low: border-l-[#D97706], ?status=low | normal: border-l-[#16A34A], ?status=normal -->
  </ul>
</section>
```

* Mobile (< 640px): card em **linha** (badge à esquerda, número à direita) — `flex-row items-center justify-between`.
* ≥ 640px: card em **coluna** — `sm:flex-col sm:items-start`.
* Filtros de destino: `products.html?status=out` | `?status=low` | `?status=normal`.

### 10.8 Badges do Semáforo (cor + ícone + texto)

**Classe base:** `badge h-auto gap-1.5 rounded-md border-0 px-2.5 py-1 text-sm font-semibold`

| Estado | Fundo | Texto | Ícone (cor) | Ícone Tabler (filled) | Borda do card | Rótulo |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| Zerado (0) | `bg-[#FEE2E2]` | `text-[#B91C1C]` | `text-[#DC2626]` | `alert-circle-filled` | `border-l-[#DC2626]` | `Zerados` / `Zerado` |
| Baixo (1–5) | `bg-[#FEF3C7]` | `text-[#92400E]` | `text-[#D97706]` | `alert-triangle-filled` | `border-l-[#D97706]` | `Estoque Baixo` / `Baixo` |
| Normal (>5) | `bg-[#DCFCE7]` | `text-[#166534]` | `text-[#16A34A]` | `circle-check-filled` | `border-l-[#16A34A]` | `Estoque Normal` / `Normal` |

```html
<span class="badge h-auto gap-1.5 rounded-md border-0 bg-[#FEE2E2] px-2.5 py-1 text-sm font-semibold text-[#B91C1C]">
  <svg class="size-4 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">...</svg>
  Zerados
</span>
```

> Ícones do semáforo usam a variante **preenchida** (`fill="currentColor"`); ícones de navegação usam a variante **contorno** (`fill="none" stroke="currentColor"`).

### 10.9 Lista ranqueada (rankings / listas de produtos)

```html
<ol class="divide-y divide-slate-200">
  <li class="flex items-center justify-between gap-4 py-3">
    <span class="flex items-center gap-3">
      <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-[#E0F4FC] text-xs font-bold text-[#0F172A]" aria-hidden="true">1</span>
      <span class="text-base font-semibold">Arroz Tipo 1 — 5kg</span>
    </span>
    <span class="text-lg font-bold tabular-nums text-[#0F172A]">148 <span class="text-sm font-normal text-[#64748B]">un</span></span>
  </li>
</ol>
```

* Ranking "positivo" (mais vendidos): marcador `bg-[#E0F4FC] text-[#0F172A]`.
* Ranking "neutro" (parados): marcador `bg-slate-100 text-[#334155]`.
* Usar `<ol>` (a ordem já é anunciada pelo leitor de tela; o número visual é `aria-hidden`).
* Padrão de nome de produto: `Nome — Tamanho/Peso` com travessão (`—`).

### 10.10 Anéis de foco (`focus-visible`) — obrigatório em TODO elemento interativo

| Contexto | Classes |
| :--- | :--- |
| **Padrão** (links de menu, itens da sidebar, botão Sair desktop) | `outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]` |
| **Com afastamento** (botões, cards clicáveis, logo) | `outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2` |
| **Interno** (itens da Bottom Nav, elementos colados à borda da tela) | `outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#00ABE4]` |
| **Skip Link** | `sr-only focus:not-sr-only ... focus-visible:ring-2 focus-visible:ring-[#00ABE4]` |

* Usar `focus-visible:` (não `focus:`) para que o anel apareça na navegação por teclado e não no clique do mouse.
* **Nunca** remover o foco (`outline-none`) sem adicionar o anel `focus-visible:ring-*` correspondente.

---

## 11. Tipografia — Tokens Tailwind

| Elemento | Classes |
| :--- | :--- |
| Logo KLOP (sidebar) | `text-4xl font-extrabold tracking-tight text-[#00ABE4]` |
| Logo KLOP (topo mobile) | `text-2xl font-extrabold tracking-tight text-[#00ABE4]` |
| Nome da loja | `text-sm text-[#64748B]` (topo mobile: `text-sm font-medium text-[#64748B]`) |
| Título da tela (`h1`) | `text-2xl font-bold leading-tight tracking-tight text-[#0F172A]` (24px) |
| Subtítulo da tela | `mt-1 text-sm text-[#64748B]` (14px) |
| Título de card (`h2`) | `card-title text-lg font-bold text-[#0F172A]` (18px) |
| Rótulo de apoio do card | `text-xs font-medium text-[#64748B]` (12px) |
| Nome de produto | `text-base font-semibold` (16px) |
| Quantidade em lista | `text-lg font-bold tabular-nums text-[#0F172A]` (18px) |
| Unidade (`un`, `produtos`) | `text-sm font-normal text-[#64748B]` (14px) |
| Número de destaque (semáforo) | `text-4xl font-bold tabular-nums text-[#0F172A]` (36px) |
| Badge do semáforo | `text-sm font-semibold` (14px) |
| Link de menu (sidebar) | `font-medium` (inativo) / `font-semibold` (ativo) — 16px |
| Rótulo da Bottom Nav | `text-xs font-medium` (inativo) / `text-xs font-semibold` (ativo) — 12px |
| Texto de botão | `text-base font-semibold` (primário) / `text-base font-medium` (secundário) |

* Todo número de estoque/quantidade usa **`tabular-nums`**.
* Corpo da página: `antialiased`, cor base `text-[#0F172A]`.

---

## 12. Espaçamento, Grid e Área de Toque

### 12.1 Espaçamento

| Contexto | Mobile | `sm` (≥ 640px) | `lg` (≥ 1024px) |
| :--- | :--- | :--- | :--- |
| Padding horizontal do `<main>` | `px-4` (16px) | `sm:px-6` (24px) | `lg:px-10` (40px) |
| Padding superior do `<main>` | `pt-6` (24px) | — | `lg:pt-10` (40px) |
| Padding inferior do `<main>` | `pb-28` (112px, livra a Bottom Nav) | — | `lg:pb-10` (40px) |
| Largura máxima do conteúdo | `max-w-6xl mx-auto` (1152px) | — | — |
| Espaço após cabeçalho / entre blocos | `mb-6` (24px) | — | `lg:mb-8` (32px) |
| Gap da grade do semáforo | `gap-3` (12px) | `sm:gap-4` (16px) | `lg:gap-5` (20px) |
| Gap da grade de cards de conteúdo | `gap-4` (16px) | — | `lg:gap-5` (20px) |
| Padding interno — card de conteúdo | `p-5` (20px) | `sm:p-6` (24px) | — |
| Padding interno — card do semáforo | `p-4` (16px) | `sm:p-5` (20px) | — |
| Itens de lista | `py-3` + `divide-y divide-slate-200` | — | — |
| Sidebar — cabeçalho / menu / rodapé | `px-6 pt-8 pb-6` / `px-4` + `gap-1` / `p-4` | — | — |
| Topo mobile | `px-4 py-3` | — | — |

### 12.2 Grid responsivo

| Bloco | Classes |
| :--- | :--- |
| Cards do semáforo | `grid grid-cols-1 sm:grid-cols-3` |
| Cards de conteúdo lado a lado | `grid grid-cols-1 lg:grid-cols-2` |
| Ações do cabeçalho | `flex flex-col sm:flex-row` |
| Bottom Nav | `grid grid-cols-4 max-w-lg mx-auto` |

### 12.3 Raios, bordas e sombras

| Elemento | Classes |
| :--- | :--- |
| Cards | `rounded-xl border border-slate-200 shadow-sm` (hover em clicáveis: `hover:-translate-y-0.5 hover:shadow-md`) |
| Botões e itens de menu | `rounded-lg` |
| Badges | `rounded-md` |
| Marcadores de ranking / pílula da Bottom Nav | `rounded-full` |
| Bottom Nav | `border-t border-slate-200 shadow-[0_-2px_8px_rgba(15,23,42,0.06)]` |

### 12.4 Área de toque mínima (obrigatório)

| Elemento | Classe | Altura mínima |
| :--- | :--- | :--- |
| Botões primário/secundário | `min-h-11 h-auto` | **44px** |
| Itens da Sidebar e botão Sair | `min-h-11` | **44px** |
| Link do logo no topo mobile | `min-h-11` | **44px** |
| Itens da Bottom Nav | `min-h-16` + largura de 1/4 da tela | **64px** |
| Botões `+` / `-` do Estoque (próximas telas) | `min-h-11 min-w-11` (ou `size-11`+) | **44x44px** |

* No mobile, botões de ação do cabeçalho ocupam a **largura total** (`flex-col`).
* A Bottom Nav respeita a área segura de aparelhos com notch: `pb-[env(safe-area-inset-bottom)]` (exige `viewport-fit=cover` na meta viewport).

---

## 13. Checklist de Acessibilidade (toda nova página)
- [ ] `<html lang="pt-BR" data-theme="light">` e `<title>[Tela] | KLOP</title>`.
- [ ] Skip Link "Pular para o conteúdo principal" como primeiro elemento do `<body>`.
- [ ] `<main id="main-content" tabindex="-1">` e Bottom Nav **depois** do `<main>` no DOM.
- [ ] Um único `<h1>`; cada `<section>` com `aria-labelledby` para seu `<h2>`.
- [ ] `aria-current="page"` no link ativo da Sidebar **e** da Bottom Nav.
- [ ] Todos os `<nav>` com `aria-label`; `<aside>` com `aria-label="Menu lateral"`.
- [ ] Todo SVG com `aria-hidden="true" focusable="false"`.
- [ ] Todo elemento interativo com anel `focus-visible:ring-2 focus-visible:ring-[#00ABE4]` (Seção 10.10).
- [ ] Semáforo sempre com **cor + ícone + texto**.
- [ ] Área de toque ≥ 44x44px no mobile (Seção 12.4).
- [ ] Navegação completa por `Tab`, `Shift+Tab` e `Enter`, em ordem lógica.
- [ ] Texto sobre `#00ABE4` sempre `#0F172A`.