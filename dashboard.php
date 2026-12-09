<?php
/**
 * KLOP — Dashboard: Visão Geral (owner / manager).
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_role(['owner', 'manager']);
$activePage = 'dashboard';
$pageTitle = 'Dashboard — Visão Geral';
$pageDescription = 'KLOP — Resumo do estoque e rankings do mês da ' . $user['store_name'] . '.';
$flashMessages = get_flash_messages();

require __DIR__ . '/includes/partials/head.php';
require __DIR__ . '/includes/partials/app-nav.php';
?>
  <!-- ===================================================== -->
  <!-- MAIN CONTENT                                          -->
  <!-- ===================================================== -->
  <main id="main-content" tabindex="-1"
        class="outline-none lg:ml-[240px] px-4 pt-6 pb-28 sm:px-6 lg:px-10 lg:pt-10 lg:pb-10">
    <div class="mx-auto max-w-6xl">

      <!-- Page header -->
      <header class="mb-6 flex flex-col gap-4 md:flex-row md:items-start md:justify-between lg:mb-8">
        <div>
          <h1 class="text-2xl font-bold leading-tight tracking-tight text-[#0F172A]">Dashboard — Visão Geral</h1>
          <p class="mt-1 text-sm text-[#64748B]">Resumo do estoque e movimentações de Dezembro/2026</p>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row">
          <a href="products.php"
             class="btn btn-outline min-h-11 h-auto rounded-lg border-slate-300 bg-white px-5 text-base font-medium text-[#0F172A] hover:border-slate-400 hover:bg-slate-50 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
            Ver Estoque Completo
          </a>
          <a href="product-new.php"
             class="btn btn-primary min-h-11 h-auto rounded-lg border-[#00ABE4] bg-[#00ABE4] px-5 text-base font-semibold text-[#0F172A] shadow-sm hover:border-[#0098CC] hover:bg-[#0098CC] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
            <span aria-hidden="true" class="text-lg leading-none">+</span>
            Novo Produto
          </a>
        </div>
      </header>

      <!-- Stock traffic light -->
      <section aria-labelledby="stock-status-title" class="mb-6 lg:mb-8">
        <h2 id="stock-status-title" class="sr-only">Semáforo de Estoque</h2>

        <ul id="traffic-light-list" class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:gap-4 lg:gap-5">
          <!-- Out of stock -->
          <li>
            <button type="button" data-status-card="out" aria-expanded="false" aria-controls="stock-preview-panel"
                    class="card group h-full w-full cursor-pointer rounded-xl border border-slate-200 border-l-4 border-l-[#DC2626] bg-white text-left shadow-sm transition hover:-translate-y-0.5 hover:shadow-md outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
              <div class="card-body flex-row items-center justify-between gap-4 p-4 sm:flex-col sm:items-start sm:p-5">
                <span class="badge h-auto gap-1.5 rounded-md border-0 bg-[#FEE2E2] px-2.5 py-1 text-sm font-semibold text-[#B91C1C]">
                  <svg class="size-4 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>
                  Zerados
                </span>
                <span class="flex items-baseline gap-1.5">
                  <span class="text-4xl font-bold tabular-nums text-[#0F172A]">3</span>
                  <span class="text-sm text-[#64748B]">produtos</span>
                </span>
                <span class="sr-only">— abrir pré-visualização de produtos zerados</span>
              </div>
            </button>
          </li>

          <!-- Low stock -->
          <li>
            <button type="button" data-status-card="low" aria-expanded="false" aria-controls="stock-preview-panel"
                    class="card group h-full w-full cursor-pointer rounded-xl border border-slate-200 border-l-4 border-l-[#D97706] bg-white text-left shadow-sm transition hover:-translate-y-0.5 hover:shadow-md outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
              <div class="card-body flex-row items-center justify-between gap-4 p-4 sm:flex-col sm:items-start sm:p-5">
                <span class="badge h-auto gap-1.5 rounded-md border-0 bg-[#FEF3C7] px-2.5 py-1 text-sm font-semibold text-[#92400E]">
                  <svg class="size-4 shrink-0 text-[#D97706]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1.67c.955 0 1.845.467 2.39 1.247l.105.16 8.114 13.548a2.914 2.914 0 0 1-2.307 4.363l-.195.008H3.882a2.914 2.914 0 0 1-2.582-4.2l.099-.185 8.11-13.538A2.91 2.91 0 0 1 12 1.67M12.01 15l-.127.007a1 1 0 0 0 0 1.986L12 17l.127-.007a1 1 0 0 0 0-1.986zM12 8a1 1 0 0 0-.993.883L11 9v4l.007.117a1 1 0 0 0 1.986 0L13 13V9l-.007-.117A1 1 0 0 0 12 8"/></svg>
                  Estoque Baixo
                </span>
                <span class="flex items-baseline gap-1.5">
                  <span class="text-4xl font-bold tabular-nums text-[#0F172A]">7</span>
                  <span class="text-sm text-[#64748B]">produtos</span>
                </span>
                <span class="sr-only">— entre 1 e 5 unidades, abrir pré-visualização</span>
              </div>
            </button>
          </li>

          <!-- Normal stock -->
          <li>
            <button type="button" data-status-card="normal" aria-expanded="false" aria-controls="stock-preview-panel"
                    class="card group h-full w-full cursor-pointer rounded-xl border border-slate-200 border-l-4 border-l-[#16A34A] bg-white text-left shadow-sm transition hover:-translate-y-0.5 hover:shadow-md outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
              <div class="card-body flex-row items-center justify-between gap-4 p-4 sm:flex-col sm:items-start sm:p-5">
                <span class="badge h-auto gap-1.5 rounded-md border-0 bg-[#DCFCE7] px-2.5 py-1 text-sm font-semibold text-[#166534]">
                  <svg class="size-4 shrink-0 text-[#16A34A]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3.34a10 10 0 1 1-14.995 8.984L2 12l.005-.324A10 10 0 0 1 17 3.34m-1.293 5.953a1 1 0 0 0-1.32-.083l-.094.083L11 12.585l-1.293-1.292-.094-.083a1 1 0 0 0-1.403 1.403l.083.094 2 2 .094.083a1 1 0 0 0 1.226 0l.094-.083 4-4 .083-.094a1 1 0 0 0-.083-1.32"/></svg>
                  Estoque Normal
                </span>
                <span class="flex items-baseline gap-1.5">
                  <span class="text-4xl font-bold tabular-nums text-[#0F172A]">42</span>
                  <span class="text-sm text-[#64748B]">produtos</span>
                </span>
                <span class="sr-only">— mais de 5 unidades, abrir pré-visualização</span>
              </div>
            </button>
          </li>
        </ul>

        <!-- Percentage & criteria hint (updated on mouseenter/focus) -->
        <p id="stock-status-hint" aria-live="polite" class="mt-2.5 min-h-5 text-xs font-medium text-[#64748B]"></p>

        <!-- Quick preview panel (toggled by clicking a traffic light card) -->
        <div id="stock-preview-panel" hidden
             class="mt-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        </div>
      </section>

      <!-- Mobile-only tabs for rankings (< 768px) -->
      <div id="rankings-mobile-tabs" role="tablist" aria-label="Rankings do mês"
           class="mb-4 grid grid-cols-2 gap-1 rounded-xl border border-slate-200 bg-white p-1 shadow-sm md:hidden">
        <button type="button" id="tab-sellers" role="tab" aria-selected="true" aria-controls="panel-sellers"
                data-ranking-tab="sellers"
                class="min-h-11 rounded-lg bg-[#E0F4FC] px-3 py-2 text-sm font-semibold text-[#0F172A] transition-colors outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">
          Mais Vendidos
        </button>
        <button type="button" id="tab-idle" role="tab" aria-selected="false" aria-controls="panel-idle"
                tabindex="-1" data-ranking-tab="idle"
                class="min-h-11 rounded-lg px-3 py-2 text-sm font-medium text-[#475569] transition-colors hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">
          Parados
        </button>
      </div>

      <!-- Monthly rankings -->
      <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 lg:gap-5">

        <!-- Top 5 best sellers -->
        <section id="panel-sellers" aria-labelledby="top-sellers-title"
                 class="card rounded-xl border border-slate-200 bg-white shadow-sm">
          <div class="card-body p-5 sm:p-6">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
              <div>
                <h2 id="top-sellers-title" class="card-title text-lg font-bold text-[#0F172A]">Top 5 Mais Vendidos</h2>
                <span class="text-xs font-medium text-[#64748B]">Saídas no mês</span>
              </div>
              <button type="button" data-copy-ranking="sellers"
                      aria-label="Copiar resumo de Top 5 Mais Vendidos"
                      class="inline-flex min-h-11 items-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-[#334155] transition-colors hover:bg-slate-100 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">
                <!-- Icon: copy -->
                <svg class="size-4 shrink-0" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 7m0 2.667a2.667 2.667 0 0 1 2.667 -2.667h8.666a2.667 2.667 0 0 1 2.667 2.667v8.666a2.667 2.667 0 0 1 -2.667 2.667h-8.666a2.667 2.667 0 0 1 -2.667 -2.667z"/><path d="M4.012 16.737a2.005 2.005 0 0 1 -1.012 -1.737v-10c0 -1.1 .9 -2 2 -2h10c.75 0 1.158 .385 1.5 1"/></svg>
                Copiar resumo
              </button>
            </div>
            <ol id="top-sellers-list" class="divide-y divide-slate-200">
              <!-- Populated by script -->
            </ol>
          </div>
        </section>

        <!-- Top 5 idle products -->
        <section id="panel-idle" aria-labelledby="idle-products-title"
                 class="hidden md:flex card rounded-xl border border-slate-200 bg-white shadow-sm">
          <div class="card-body p-5 sm:p-6">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
              <div>
                <h2 id="idle-products-title" class="card-title text-lg font-bold text-[#0F172A]">Top 5 Parados</h2>
                <span class="text-xs font-medium text-[#64748B]">Saídas no mês</span>
              </div>
              <button type="button" data-copy-ranking="idle"
                      aria-label="Copiar resumo de Top 5 Parados"
                      class="inline-flex min-h-11 items-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-[#334155] transition-colors hover:bg-slate-100 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">
                <!-- Icon: copy -->
                <svg class="size-4 shrink-0" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 7m0 2.667a2.667 2.667 0 0 1 2.667 -2.667h8.666a2.667 2.667 0 0 1 2.667 2.667v8.666a2.667 2.667 0 0 1 -2.667 2.667h-8.666a2.667 2.667 0 0 1 -2.667 -2.667z"/><path d="M4.012 16.737a2.005 2.005 0 0 1 -1.012 -1.737v-10c0 -1.1 .9 -2 2 -2h10c.75 0 1.158 .385 1.5 1"/></svg>
                Copiar resumo
              </button>
            </div>
            <ol id="idle-products-list" class="divide-y divide-slate-200">
              <!-- Populated by script -->
            </ol>
          </div>
        </section>
      </div>
    </div>
  </main>

  <!-- Toast feedback region (top-right on desktop, above bottom bar on mobile) -->
  <div id="toast-region"
       aria-live="polite" aria-atomic="true"
       class="pointer-events-none fixed inset-x-4 bottom-20 z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:items-end lg:top-6 lg:bottom-auto"><?= render_flash_toasts($flashMessages) ?></div>


<?php
require __DIR__ . '/includes/partials/bottom-nav.php';
require __DIR__ . '/includes/partials/footer-scripts.php';
?>

  <script>
    // Dashboard interactive enhancements (no back-end yet)
    (function () {
      var TOTAL_PRODUCTS = 52;

      var BADGE_CONFIG = {
        out: {
          label: 'Zerado',
          badgeClass: 'badge h-auto gap-1.5 rounded-md border-0 bg-[#FEE2E2] px-2.5 py-1 text-xs font-semibold text-[#B91C1C]',
          iconSvg: '<svg class="size-3.5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>'
        },
        low: {
          label: 'Baixo',
          badgeClass: 'badge h-auto gap-1.5 rounded-md border-0 bg-[#FEF3C7] px-2.5 py-1 text-xs font-semibold text-[#92400E]',
          iconSvg: '<svg class="size-3.5 shrink-0 text-[#D97706]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1.67c.955 0 1.845.467 2.39 1.247l.105.16 8.114 13.548a2.914 2.914 0 0 1-2.307 4.363l-.195.008H3.882a2.914 2.914 0 0 1-2.582-4.2l.099-.185 8.11-13.538A2.91 2.91 0 0 1 12 1.67M12.01 15l-.127.007a1 1 0 0 0 0 1.986L12 17l.127-.007a1 1 0 0 0 0-1.986zM12 8a1 1 0 0 0-.993.883L11 9v4l.007.117a1 1 0 0 0 1.986 0L13 13V9l-.007-.117A1 1 0 0 0 12 8"/></svg>'
        },
        normal: {
          label: 'Normal',
          badgeClass: 'badge h-auto gap-1.5 rounded-md border-0 bg-[#DCFCE7] px-2.5 py-1 text-xs font-semibold text-[#166534]',
          iconSvg: '<svg class="size-3.5 shrink-0 text-[#16A34A]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3.34a10 10 0 1 1-14.995 8.984L2 12l.005-.324A10 10 0 0 1 17 3.34m-1.293 5.953a1 1 0 0 0-1.32-.083l-.094.083L11 12.585l-1.293-1.292-.094-.083a1 1 0 0 0-1.403 1.403l.083.094 2 2 .094.083a1 1 0 0 0 1.226 0l.094-.083 4-4 .083-.094a1 1 0 0 0-.083-1.32"/></svg>'
        }
      };

      var STOCK_PREVIEW_DATA = {
        out: {
          title: 'Produtos Zerados',
          count: 3,
          rule: 'itens com 0 unidades',
          ctaLabel: 'Repor no Estoque',
          href: 'products.php?status=out',
          items: [
            { name: 'Azeite de Oliva — 500ml', category: 'Mercearia', quantity: 0 },
            { name: 'Fermento Químico — 100g', category: 'Mercearia', quantity: 0 },
            { name: 'Sabão em Barra Neutro — 5 un', category: 'Limpeza', quantity: 0 }
          ]
        },
        low: {
          title: 'Produtos com Estoque Baixo',
          count: 7,
          rule: 'itens entre 1 e 5 unidades',
          ctaLabel: 'Repor no Estoque',
          href: 'products.php?status=low',
          items: [
            { name: 'Leite Integral — 1L', category: 'Bebidas', quantity: 2 },
            { name: 'Café Moído — 500g', category: 'Mercearia', quantity: 4 },
            { name: 'Detergente Neutro — 500ml', category: 'Limpeza', quantity: 5 },
            { name: 'Papel Higiênico — 4 rolos', category: 'Higiene', quantity: 3 }
          ]
        },
        normal: {
          title: 'Produtos com Estoque Normal',
          count: 42,
          rule: 'itens com mais de 5 unidades',
          ctaLabel: 'Ver no Estoque',
          href: 'products.php?status=normal',
          items: [
            { name: 'Arroz Tipo 1 — 5kg', category: 'Mercearia', quantity: 28 },
            { name: 'Feijão Carioca — 1kg', category: 'Mercearia', quantity: 19 },
            { name: 'Óleo de Soja — 900ml', category: 'Mercearia', quantity: 15 },
            { name: 'Açúcar Refinado — 1kg', category: 'Mercearia', quantity: 6 }
          ]
        }
      };

      var RANKING_DATA = {
        sellers: {
          title: 'Top 5 Mais Vendidos (Dezembro/2026)',
          markerClass: 'bg-[#E0F4FC] text-[#0F172A]',
          items: [
            { name: 'Arroz Tipo 1 — 5kg', outputs: 148, category: 'Mercearia', stock: 28 },
            { name: 'Feijão Carioca — 1kg', outputs: 121, category: 'Mercearia', stock: 19 },
            { name: 'Óleo de Soja — 900ml', outputs: 96, category: 'Mercearia', stock: 15 },
            { name: 'Leite Integral UHT — 1L', outputs: 88, category: 'Bebidas', stock: 2 },
            { name: 'Café Torrado e Moído — 500g', outputs: 74, category: 'Mercearia', stock: 4 }
          ]
        },
        idle: {
          title: 'Top 5 Parados (Dezembro/2026)',
          markerClass: 'bg-slate-100 text-[#334155]',
          items: [
            { name: 'Azeite Extra Virgem — 500ml', outputs: 0, category: 'Mercearia', stock: 0 },
            { name: 'Fermento Químico — 100g', outputs: 0, category: 'Mercearia', stock: 0 },
            { name: 'Palmito em Conserva — 300g', outputs: 1, category: 'Mercearia', stock: 8 },
            { name: 'Milho Verde em Lata — 200g', outputs: 1, category: 'Mercearia', stock: 11 },
            { name: 'Gelatina Sabor Uva — 20g', outputs: 2, category: 'Mercearia', stock: 14 }
          ]
        }
      };

      var ICON_CHEVRON = '<svg data-chevron class="size-4 shrink-0 text-[#64748B] transition-transform duration-200" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6l6-6"/></svg>';
      var ICON_CLOSE = '<svg class="size-4 shrink-0" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6l-12 12"/><path d="M6 6l12 12"/></svg>';
      var ICON_SUCCESS = '<svg class="mt-0.5 size-5 shrink-0 text-[#16A34A]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3.34a10 10 0 1 1-14.995 8.984L2 12l.005-.324A10 10 0 0 1 17 3.34m-1.293 5.953a1 1 0 0 0-1.32-.083l-.094.083L11 12.585l-1.293-1.292-.094-.083a1 1 0 0 0-1.403 1.403l.083.094 2 2 .094.083a1 1 0 0 0 1.226 0l.094-.083 4-4 .083-.094a1 1 0 0 0-.083-1.32"/></svg>';

      var statusCards = Array.prototype.slice.call(document.querySelectorAll('[data-status-card]'));
      var statusHint = document.getElementById('stock-status-hint');
      var previewPanel = document.getElementById('stock-preview-panel');
      var sellersListEl = document.getElementById('top-sellers-list');
      var idleListEl = document.getElementById('idle-products-list');
      var toastRegion = document.getElementById('toast-region');
      var mobileTabs = Array.prototype.slice.call(document.querySelectorAll('[data-ranking-tab]'));
      var panelSellers = document.getElementById('panel-sellers');
      var panelIdle = document.getElementById('panel-idle');

      var activePreviewStatus = null;
      var toastTimer = null;

      function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
      }

      function getStockStatus(quantity) {
        if (quantity <= 0) return 'out';
        if (quantity <= 5) return 'low';
        return 'normal';
      }

      function buildBadgeHtml(statusKey) {
        var cfg = BADGE_CONFIG[statusKey];
        return '<span class="' + cfg.badgeClass + '">' + cfg.iconSvg + escapeHtml(cfg.label) + '</span>';
      }

      function formatPercent(count) {
        return ((count / TOTAL_PRODUCTS) * 100).toFixed(1).replace('.', ',');
      }

      function showToast(message) {
        if (toastTimer) window.clearTimeout(toastTimer);
        toastRegion.innerHTML =
          '<div class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border border-[#16A34A]/30 bg-[#DCFCE7] px-4 py-3 text-[#166534] shadow-lg">' +
            ICON_SUCCESS +
            '<p class="text-sm font-semibold">' + escapeHtml(message) + '</p>' +
          '</div>';
        toastTimer = window.setTimeout(function () {
          toastRegion.innerHTML = '';
        }, 3000);
      }

      // =====================================================
      // 1, 2 & 3. STOCK TRAFFIC LIGHT: PREVIEW, HINT & KEYS
      // =====================================================
      function updateStatusHint(statusKey) {
        if (!statusKey || !STOCK_PREVIEW_DATA[statusKey]) {
          statusHint.textContent = '';
          return;
        }
        var data = STOCK_PREVIEW_DATA[statusKey];
        statusHint.textContent =
          data.count + ' de ' + TOTAL_PRODUCTS + ' produtos (' + formatPercent(data.count) + '%) — ' + data.rule + '.';
      }

      function closePreview(returnFocus) {
        if (!activePreviewStatus) return;
        var triggerCard = statusCards.find(function (card) {
          return card.getAttribute('data-status-card') === activePreviewStatus;
        });

        activePreviewStatus = null;
        previewPanel.hidden = true;
        previewPanel.innerHTML = '';

        statusCards.forEach(function (card) {
          card.setAttribute('aria-expanded', 'false');
          card.classList.remove('ring-2', 'ring-[#00ABE4]');
        });

        if (returnFocus && triggerCard) {
          triggerCard.focus();
        }
      }

      function openPreview(statusKey) {
        var data = STOCK_PREVIEW_DATA[statusKey];
        if (!data) return;

        activePreviewStatus = statusKey;

        statusCards.forEach(function (card) {
          var isSelected = card.getAttribute('data-status-card') === statusKey;
          card.setAttribute('aria-expanded', String(isSelected));
          card.classList.toggle('ring-2', isSelected);
          card.classList.toggle('ring-[#00ABE4]', isSelected);
        });

        var remaining = data.count - data.items.length;
        var itemsHtml = data.items.map(function (item) {
          return (
            '<li class="flex items-center justify-between gap-3 py-2.5">' +
              '<div class="min-w-0">' +
                '<p class="truncate text-sm font-semibold text-[#0F172A]">' + escapeHtml(item.name) + '</p>' +
                '<p class="text-xs text-[#64748B]">' + escapeHtml(item.category) + '</p>' +
              '</div>' +
              '<span class="shrink-0 text-sm font-bold tabular-nums ' + (item.quantity === 0 ? 'text-[#B91C1C]' : 'text-[#0F172A]') + '">' +
                item.quantity + ' <span class="font-normal text-[#64748B]">un</span>' +
              '</span>' +
            '</li>'
          );
        }).join('');

        var moreNote = remaining > 0
          ? '<p class="mt-2 text-xs text-[#64748B]">Mostrando ' + data.items.length + ' de ' + data.count + ' produtos neste status.</p>'
          : '';

        previewPanel.innerHTML =
          '<div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">' +
            '<div class="flex items-center gap-2">' +
              buildBadgeHtml(statusKey) +
              '<h3 class="text-base font-bold text-[#0F172A]">' + escapeHtml(data.title) + ' (' + data.count + ')</h3>' +
            '</div>' +
            '<div class="flex items-center gap-2">' +
              '<a href="' + data.href + '"' +
                ' class="btn btn-primary min-h-11 h-auto rounded-lg border-[#00ABE4] bg-[#00ABE4] px-4 text-sm font-semibold text-[#0F172A] shadow-sm hover:border-[#0098CC] hover:bg-[#0098CC] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">' +
                escapeHtml(data.ctaLabel) +
              '</a>' +
              '<button type="button" data-close-preview aria-label="Fechar pré-visualização"' +
                ' class="inline-flex size-11 min-h-11 min-w-11 items-center justify-center rounded-lg border border-slate-200 text-[#475569] transition-colors hover:bg-slate-100 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">' +
                ICON_CLOSE +
              '</button>' +
            '</div>' +
          '</div>' +
          '<ul class="mt-1 divide-y divide-slate-200">' + itemsHtml + '</ul>' +
          moreNote;

        previewPanel.hidden = false;
      }

      statusCards.forEach(function (card, index) {
        var statusKey = card.getAttribute('data-status-card');

        card.addEventListener('click', function () {
          if (activePreviewStatus === statusKey) {
            closePreview(false);
          } else {
            openPreview(statusKey);
          }
        });

        card.addEventListener('mouseenter', function () {
          updateStatusHint(statusKey);
        });
        card.addEventListener('mouseleave', function () {
          updateStatusHint(activePreviewStatus);
        });
        card.addEventListener('focus', function () {
          updateStatusHint(statusKey);
        });
        card.addEventListener('blur', function () {
          updateStatusHint(activePreviewStatus);
        });

        // Keyboard navigation between the 3 cards (ArrowLeft / ArrowRight)
        card.addEventListener('keydown', function (event) {
          if (event.key === 'ArrowRight') {
            event.preventDefault();
            statusCards[(index + 1) % statusCards.length].focus();
          } else if (event.key === 'ArrowLeft') {
            event.preventDefault();
            statusCards[(index - 1 + statusCards.length) % statusCards.length].focus();
          }
        });
      });

      previewPanel.addEventListener('click', function (event) {
        if (event.target.closest('[data-close-preview]')) {
          closePreview(true);
        }
      });

      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && activePreviewStatus) {
          closePreview(true);
        }
      });

      // =====================================================
      // 4. RANKING ACCORDIONS
      // =====================================================
      function renderRankingList(container, key) {
        var data = RANKING_DATA[key];
        container.innerHTML = data.items.map(function (item, idx) {
          var detailId = 'ranking-detail-' + key + '-' + idx;
          var statusKey = getStockStatus(item.stock);
          return (
            '<li>' +
              '<button type="button" data-ranking-toggle aria-expanded="false" aria-controls="' + detailId + '"' +
                ' class="flex min-h-11 w-full cursor-pointer items-center justify-between gap-3 rounded-lg py-3 text-left transition-colors hover:bg-slate-50 outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">' +
                '<span class="flex min-w-0 items-center gap-3">' +
                  '<span class="flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-bold ' + data.markerClass + '" aria-hidden="true">' + (idx + 1) + '</span>' +
                  '<span class="truncate text-base font-semibold text-[#0F172A]">' + escapeHtml(item.name) + '</span>' +
                '</span>' +
                '<span class="flex shrink-0 items-center gap-2">' +
                  '<span class="text-lg font-bold tabular-nums text-[#0F172A]">' + item.outputs + ' <span class="text-sm font-normal text-[#64748B]">un</span></span>' +
                  ICON_CHEVRON +
                '</span>' +
              '</button>' +
              '<div id="' + detailId + '" hidden class="mb-3 ml-10 rounded-lg border border-slate-200 bg-slate-50/70 p-3 text-sm">' +
                '<div class="flex flex-wrap items-center justify-between gap-2">' +
                  '<div class="flex flex-wrap items-center gap-2">' +
                    '<span class="text-xs font-medium text-[#64748B]">Categoria: <strong class="font-semibold text-[#0F172A]">' + escapeHtml(item.category) + '</strong></span>' +
                    '<span class="text-slate-300" aria-hidden="true">•</span>' +
                    '<span class="text-xs font-medium text-[#64748B]">Estoque: <strong class="font-bold tabular-nums text-[#0F172A]">' + item.stock + ' un</strong></span>' +
                    buildBadgeHtml(statusKey) +
                  '</div>' +
                  '<a href="products.php?status=' + statusKey + '"' +
                    ' class="inline-flex min-h-11 items-center rounded-lg px-2.5 text-xs font-semibold text-[#0F172A] underline decoration-[#00ABE4] decoration-2 underline-offset-4 hover:bg-white outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">' +
                    'Ver no Estoque' +
                  '</a>' +
                '</div>' +
              '</div>' +
            '</li>'
          );
        }).join('');
      }

      function handleRankingAccordion(event) {
        var button = event.target.closest('[data-ranking-toggle]');
        if (!button) return;
        var detail = document.getElementById(button.getAttribute('aria-controls'));
        if (!detail) return;

        var isExpanded = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', String(!isExpanded));
        detail.hidden = isExpanded;

        var chevron = button.querySelector('[data-chevron]');
        if (chevron) {
          chevron.classList.toggle('rotate-180', !isExpanded);
        }
      }

      renderRankingList(sellersListEl, 'sellers');
      renderRankingList(idleListEl, 'idle');
      sellersListEl.addEventListener('click', handleRankingAccordion);
      idleListEl.addEventListener('click', handleRankingAccordion);

      // =====================================================
      // 5A. COPY SUMMARY (CLIPBOARD API)
      // =====================================================
      function copyText(text) {
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
          return navigator.clipboard.writeText(text);
        }
        return new Promise(function (resolve, reject) {
          var textarea = document.createElement('textarea');
          textarea.value = text;
          textarea.setAttribute('readonly', '');
          textarea.style.position = 'fixed';
          textarea.style.opacity = '0';
          document.body.appendChild(textarea);
          textarea.select();
          try {
            document.execCommand('copy');
            resolve();
          } catch (err) {
            reject(err);
          } finally {
            document.body.removeChild(textarea);
          }
        });
      }

      document.querySelectorAll('[data-copy-ranking]').forEach(function (button) {
        button.addEventListener('click', function () {
          var key = button.getAttribute('data-copy-ranking');
          var data = RANKING_DATA[key];
          if (!data) return;

          var lines = [data.title + ' — ' + <?= json_encode($user['store_name'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>];
          data.items.forEach(function (item, idx) {
            lines.push((idx + 1) + '. ' + item.name + ' (' + item.outputs + ' un)');
          });

          copyText(lines.join('\n')).then(function () {
            showToast('Resumo copiado para a área de transferência!');
          }).catch(function () {
            showToast('Não foi possível copiar o resumo.');
          });
        });
      });

      // =====================================================
      // 5B. MOBILE-ONLY RANKING TABS (< 768px)
      // =====================================================
      function selectMobileTab(tabKey, moveFocus) {
        mobileTabs.forEach(function (tab) {
          var isSelected = tab.getAttribute('data-ranking-tab') === tabKey;
          tab.setAttribute('aria-selected', String(isSelected));
          tab.tabIndex = isSelected ? 0 : -1;
          tab.classList.toggle('bg-[#E0F4FC]', isSelected);
          tab.classList.toggle('font-semibold', isSelected);
          tab.classList.toggle('text-[#0F172A]', isSelected);
          tab.classList.toggle('font-medium', !isSelected);
          tab.classList.toggle('text-[#475569]', !isSelected);
          if (isSelected && moveFocus) {
            tab.focus();
          }
        });

        // Show only the selected panel on mobile (< 768px); both stay visible from md upwards
        panelSellers.classList.toggle('hidden', tabKey !== 'sellers');
        panelSellers.classList.toggle('md:flex', tabKey !== 'sellers');
        panelIdle.classList.toggle('hidden', tabKey !== 'idle');
        panelIdle.classList.toggle('md:flex', tabKey !== 'idle');
      }

      mobileTabs.forEach(function (tab, index) {
        tab.addEventListener('click', function () {
          selectMobileTab(tab.getAttribute('data-ranking-tab'), false);
        });

        tab.addEventListener('keydown', function (event) {
          if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
            event.preventDefault();
            var nextIndex = (index + 1) % mobileTabs.length;
            selectMobileTab(mobileTabs[nextIndex].getAttribute('data-ranking-tab'), true);
          }
        });
      });
    })();
  </script>
</body>
</html>
