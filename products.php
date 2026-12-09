<?php
/**
 * KLOP — Estoque e Movimentação Rápida (owner / manager / attendant).
 * Conectado ao banco `controle`: listagem real, filtro ?status=out|low|normal
 * e movimentação rápida (+1 / -1 / Desfazer) via api/stock-movement.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_auth();
$canCreateProduct = user_can('create_product', $user);

$statusFilterLabels = [
    'out'    => 'Zerados (0)',
    'low'    => 'Estoque Baixo (1–5)',
    'normal' => 'Estoque Normal (>5)',
];

$rawStatus    = (string) ($_GET['status'] ?? '');
$statusFilter = array_key_exists($rawStatus, $statusFilterLabels) ? $rawStatus : '';

// Total count of products in the store (to distinguish empty catalog vs empty status filter)
$totalStmt = db()->prepare('SELECT COUNT(*) FROM products WHERE store_id = :store_id');
$totalStmt->execute([':store_id' => $user['store_id']]);
$totalStoreProducts = (int) $totalStmt->fetchColumn();

$sql = 'SELECT p.id, p.name, c.name AS category, p.quantity
          FROM products p
          INNER JOIN categories c
            ON c.id = p.category_id
           AND c.store_id = p.store_id
         WHERE p.store_id = :store_id';

if ($statusFilter === 'out') {
    $sql .= ' AND p.quantity = 0';
} elseif ($statusFilter === 'low') {
    $sql .= ' AND p.quantity BETWEEN 1 AND 5';
} elseif ($statusFilter === 'normal') {
    $sql .= ' AND p.quantity > 5';
}

$sql .= ' ORDER BY p.name ASC';

$prodStmt = db()->prepare($sql);
$prodStmt->execute([':store_id' => $user['store_id']]);
$storeProducts = array_map(
    static fn (array $row): array => [
        'id'       => (int) $row['id'],
        'name'     => (string) $row['name'],
        'category' => (string) $row['category'],
        'quantity' => (int) $row['quantity'],
    ],
    $prodStmt->fetchAll()
);

$activePage      = 'products';
$pageTitle       = 'Estoque e Movimentação Rápida';
$pageDescription = 'KLOP — Lista de produtos com semáforo de estoque e movimentação rápida em um clique.';
$flashMessages   = get_flash_messages();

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
          <h1 class="text-2xl font-bold leading-tight tracking-tight text-[#0F172A]">Estoque e Movimentação Rápida</h1>
          <p class="mt-1 text-sm text-[#64748B]">Ajuste as quantidades em um clique</p>
        </div>

<?php if ($canCreateProduct): ?>
        <div class="flex flex-col gap-3 sm:flex-row">
          <a href="product-new.php"
             class="btn btn-primary min-h-11 h-auto rounded-lg border-[#00ABE4] bg-[#00ABE4] px-5 text-base font-semibold text-[#0F172A] shadow-sm hover:border-[#0098CC] hover:bg-[#0098CC] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
            <span aria-hidden="true" class="text-lg leading-none">+</span>
            Novo Produto
          </a>
        </div>
<?php endif; ?>
      </header>

      <!-- Active status filter banner (shown when arriving with ?status=out|low|normal) -->
      <div id="status-filter-banner"
           class="mb-4 <?= $statusFilter !== '' ? 'flex' : 'hidden' ?> items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm">
        <p class="text-[#334155]">
          Exibindo apenas produtos com status:
          <strong id="status-filter-label" class="font-semibold text-[#0F172A]"><?= e($statusFilterLabels[$statusFilter] ?? '') ?></strong>
        </p>
        <a href="products.php"
           class="inline-flex min-h-11 items-center rounded-lg px-3 font-semibold text-[#0F172A] underline decoration-[#00ABE4] decoration-2 underline-offset-4 hover:bg-slate-100 outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">
          Ver todos
        </a>
      </div>

      <!-- Quick search bar (real-time filter by name or category) -->
      <div class="mb-4">
        <label for="product-search" class="sr-only">Buscar produto por nome ou categoria</label>
        <div class="relative">
          <!-- Icon: search -->
          <svg class="pointer-events-none absolute left-3.5 top-1/2 size-5 -translate-y-1/2 text-[#64748B]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 10m-7 0a7 7 0 1 0 14 0a7 7 0 1 0 -14 0"/><path d="M21 21l-6 -6"/></svg>
          <input id="product-search" type="search" autocomplete="off"
                 placeholder="Buscar por produto ou categoria... (pressione /)"
                 class="block min-h-11 h-12 w-full rounded-xl border border-slate-300 bg-white pl-11 pr-12 text-base text-[#0F172A] placeholder:text-slate-400 shadow-sm transition-colors hover:border-slate-400 outline-none focus-visible:border-[#00ABE4] focus-visible:ring-2 focus-visible:ring-[#00ABE4]" />
          <button type="button" id="clear-search" aria-label="Limpar busca"
                  class="hidden absolute right-1 top-1/2 size-11 -translate-y-1/2 items-center justify-center rounded-lg text-[#64748B] transition-colors hover:bg-slate-100 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">
            <svg class="size-5" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6l-12 12"/><path d="M6 6l12 12"/></svg>
          </button>
        </div>
      </div>

      <!-- Product inventory section -->
      <section aria-labelledby="inventory-list-title">
        <h2 id="inventory-list-title" class="sr-only">Lista de produtos em estoque</h2>

        <!-- DESKTOP TABLE (>= 1024px) -->
        <div class="hidden lg:block overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
          <table class="w-full border-collapse text-left">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/60">
                <th scope="col" class="px-6 py-4 text-sm font-medium text-[#64748B]">Status</th>
                <th scope="col" class="px-6 py-4 text-sm font-medium text-[#64748B]">Produto</th>
                <th scope="col" class="px-6 py-4 text-sm font-medium text-[#64748B]">Categoria</th>
                <th scope="col" class="px-6 py-4 text-right text-sm font-medium text-[#64748B]">Quantidade</th>
                <th scope="col" class="px-6 py-4 text-right text-sm font-medium text-[#64748B]">Movimentação</th>
              </tr>
            </thead>
            <tbody id="desktop-product-rows" class="divide-y divide-slate-200">
              <!-- Populated by script -->
            </tbody>
          </table>
        </div>

        <!-- MOBILE / TABLET CARD LIST (< 1024px) -->
        <ul id="mobile-product-cards" class="lg:hidden flex flex-col gap-3">
          <!-- Populated by script -->
        </ul>
      </section>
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
    // Inventory quick movement: real MySQL data + transactional fetch() API (+1 / -1 / Undo)
    (function () {
      var products = <?= json_encode($storeProducts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
      var totalStoreProducts = <?= $totalStoreProducts ?>;
      var activeStatusFilter = <?= json_encode($statusFilter, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
      var canCreateProduct = <?= $canCreateProduct ? 'true' : 'false' ?>;
      var CSRF_TOKEN = <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
      var MOVEMENT_API_URL = 'api/stock-movement.php';

      var STATUS_CONFIG = {
        out: {
          label: 'Zerado',
          filterLabel: 'Zerados (0)',
          badgeClass: 'badge h-auto gap-1.5 rounded-md border-0 bg-[#FEE2E2] px-2.5 py-1 text-sm font-semibold text-[#B91C1C]',
          iconSvg: '<svg class="size-4 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>'
        },
        low: {
          label: 'Baixo',
          filterLabel: 'Estoque Baixo (1–5)',
          badgeClass: 'badge h-auto gap-1.5 rounded-md border-0 bg-[#FEF3C7] px-2.5 py-1 text-sm font-semibold text-[#92400E]',
          iconSvg: '<svg class="size-4 shrink-0 text-[#D97706]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1.67c.955 0 1.845.467 2.39 1.247l.105.16 8.114 13.548a2.914 2.914 0 0 1-2.307 4.363l-.195.008H3.882a2.914 2.914 0 0 1-2.582-4.2l.099-.185 8.11-13.538A2.91 2.91 0 0 1 12 1.67M12.01 15l-.127.007a1 1 0 0 0 0 1.986L12 17l.127-.007a1 1 0 0 0 0-1.986zM12 8a1 1 0 0 0-.993.883L11 9v4l.007.117a1 1 0 0 0 1.986 0L13 13V9l-.007-.117A1 1 0 0 0 12 8"/></svg>'
        },
        normal: {
          label: 'Normal',
          filterLabel: 'Estoque Normal (>5)',
          badgeClass: 'badge h-auto gap-1.5 rounded-md border-0 bg-[#DCFCE7] px-2.5 py-1 text-sm font-semibold text-[#166534]',
          iconSvg: '<svg class="size-4 shrink-0 text-[#16A34A]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3.34a10 10 0 1 1-14.995 8.984L2 12l.005-.324A10 10 0 0 1 17 3.34m-1.293 5.953a1 1 0 0 0-1.32-.083l-.094.083L11 12.585l-1.293-1.292-.094-.083a1 1 0 0 0-1.403 1.403l.083.094 2 2 .094.083a1 1 0 0 0 1.226 0l.094-.083 4-4 .083-.094a1 1 0 0 0-.083-1.32"/></svg>'
        }
      };

      var ICON_MINUS = '<svg class="size-5" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/></svg>';
      var ICON_PLUS = '<svg class="size-5" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>';
      var ICON_ERROR = '<svg class="mt-0.5 size-5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>';
      var ICON_SUCCESS = '<svg class="mt-0.5 size-5 shrink-0 text-[#16A34A]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3.34a10 10 0 1 1-14.995 8.984L2 12l.005-.324A10 10 0 0 1 17 3.34m-1.293 5.953a1 1 0 0 0-1.32-.083l-.094.083L11 12.585l-1.293-1.292-.094-.083a1 1 0 0 0-1.403 1.403l.083.094 2 2 .094.083a1 1 0 0 0 1.226 0l.094-.083 4-4 .083-.094a1 1 0 0 0-.083-1.32"/></svg>';
      var ICON_INFO = '<svg class="mt-0.5 size-5 shrink-0 text-[#00ABE4]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 9h-1a1 1 0 0 0 0 2v3a1 1 0 0 0 1 1h1a1 1 0 1 0 0-2v-3a1 1 0 0 0-1-1m.01-3h-.01a1 1 0 0 0 0 2h.01a1 1 0 0 0 0-2"/></svg>';

      var CLICK_COOLDOWN_MS = 250;
      var SEARCH_DEBOUNCE_MS = 150;
      var TOAST_DURATION_MS = 3500;

      var desktopBody = document.getElementById('desktop-product-rows');
      var mobileList = document.getElementById('mobile-product-cards');
      var toastRegion = document.getElementById('toast-region');
      var searchInput = document.getElementById('product-search');
      var clearSearchButton = document.getElementById('clear-search');

      var lastActionTimestamp = {};
      var inFlightProducts = {};
      var isUndoing = false;
      var lastMovement = null;
      var toastTimer = null;
      var searchTimer = null;
      var currentQuery = '';

      function getStockStatus(quantity) {
        if (quantity <= 0) return 'out';
        if (quantity <= 5) return 'low';
        return 'normal';
      }

      function normalizeSearch(text) {
        return text
          .toLowerCase()
          .normalize('NFD')
          .replace(/[\u0300-\u036f]/g, '')
          .trim();
      }

      function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
      }

      function buildBadgeHtml(quantity) {
        var cfg = STATUS_CONFIG[getStockStatus(quantity)];
        return '<span class="' + cfg.badgeClass + '">' + cfg.iconSvg + escapeHtml(cfg.label) + '</span>';
      }

      function getFilteredProducts() {
        var term = normalizeSearch(currentQuery);
        if (!term) return products;
        return products.filter(function (item) {
          return (
            normalizeSearch(item.name).indexOf(term) !== -1 ||
            normalizeSearch(item.category).indexOf(term) !== -1
          );
        });
      }

      function buildEmptyStateMessage() {
        var trimmedQuery = currentQuery.trim();
        if (trimmedQuery) {
          return 'Nenhum produto encontrado para <strong class="font-semibold text-[#0F172A]">"' + escapeHtml(trimmedQuery) + '"</strong>.';
        }
        if (activeStatusFilter && STATUS_CONFIG[activeStatusFilter]) {
          return 'Nenhum produto com status <strong class="font-semibold text-[#0F172A]">' +
            escapeHtml(STATUS_CONFIG[activeStatusFilter].filterLabel) + '</strong> no momento.';
        }
        if (totalStoreProducts === 0) {
          return canCreateProduct
            ? 'Nenhum produto cadastrado na loja ainda. <a href="product-new.php" class="font-semibold text-[#0F172A] underline decoration-[#00ABE4] decoration-2 underline-offset-4">Cadastrar primeiro produto</a>.'
            : 'Nenhum produto cadastrado na loja ainda.';
        }
        return 'Nenhum produto encontrado.';
      }

      // Render desktop table & mobile cards (movement clicks update DOM nodes in place to preserve focus)
      function renderList() {
        var visibleProducts = getFilteredProducts();

        if (!visibleProducts.length) {
          var emptyHtml = buildEmptyStateMessage();
          desktopBody.innerHTML =
            '<tr><td colspan="5" class="px-6 py-10 text-center text-sm text-[#64748B]">' + emptyHtml + '</td></tr>';
          mobileList.innerHTML =
            '<li class="card rounded-xl border border-slate-200 bg-white p-6 text-center text-sm text-[#64748B] shadow-sm">' + emptyHtml + '</li>';
          return;
        }

        var desktopHtml = '';
        var mobileHtml = '';

        visibleProducts.forEach(function (product) {
          var isZero = product.quantity <= 0;
          var qtyColorClass = isZero ? 'text-[#B91C1C]' : 'text-[#0F172A]';
          var safeName = escapeHtml(product.name);
          var safeCategory = escapeHtml(product.category);
          var badgeHtml = buildBadgeHtml(product.quantity);

          var minusBaseClasses =
            'inline-flex min-h-11 min-w-11 touch-manipulation select-none items-center justify-center rounded-lg border border-slate-300 bg-slate-50 text-[#0F172A] transition-colors hover:border-slate-400 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:border-slate-300 disabled:hover:bg-slate-50 outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2 cursor-pointer';

          var plusBaseClasses =
            'inline-flex min-h-11 min-w-11 touch-manipulation select-none items-center justify-center rounded-lg border border-[#00ABE4] bg-[#00ABE4] text-[#0F172A] shadow-sm transition-colors hover:border-[#0098CC] hover:bg-[#0098CC] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2 cursor-pointer';

          // Desktop table row
          desktopHtml +=
            '<tr data-product-id="' + product.id + '" class="transition-colors hover:bg-slate-50/70">' +
              '<td class="px-6 py-4 whitespace-nowrap" data-badge-slot>' + badgeHtml + '</td>' +
              '<td class="px-6 py-4 text-base font-semibold text-[#0F172A]">' + safeName + '</td>' +
              '<td class="px-6 py-4 text-sm text-[#64748B]">' + safeCategory + '</td>' +
              '<td class="px-6 py-4 text-right whitespace-nowrap select-none">' +
                '<span data-quantity-value class="text-lg font-bold tabular-nums ' + qtyColorClass + '">' + product.quantity + '</span>' +
              '</td>' +
              '<td class="px-6 py-4 whitespace-nowrap">' +
                '<div class="flex items-center justify-end gap-2">' +
                  '<button type="button" data-action="decrement" data-product-id="' + product.id + '"' +
                    (isZero ? ' disabled' : '') +
                    ' aria-label="Remover 1 unidade de ' + safeName + '"' +
                    ' class="size-11 ' + minusBaseClasses + '">' + ICON_MINUS + '</button>' +
                  '<button type="button" data-action="increment" data-product-id="' + product.id + '"' +
                    ' aria-label="Adicionar 1 unidade de ' + safeName + '"' +
                    ' class="size-11 ' + plusBaseClasses + '">' + ICON_PLUS + '</button>' +
                '</div>' +
              '</td>' +
            '</tr>';

          // Mobile stacked card
          mobileHtml +=
            '<li data-product-id="' + product.id + '" class="card rounded-xl border border-slate-200 bg-white shadow-sm">' +
              '<div class="card-body p-4">' +
                '<div class="flex items-center justify-between gap-2">' +
                  '<div data-badge-slot>' + badgeHtml + '</div>' +
                  '<span class="text-sm text-[#64748B]">' + safeCategory + '</span>' +
                '</div>' +
                '<h3 class="mt-2 text-base font-semibold text-[#0F172A]">' + safeName + '</h3>' +
                '<div class="mt-4 flex items-center justify-between gap-4 border-t border-slate-100 pt-3">' +
                  '<button type="button" data-action="decrement" data-product-id="' + product.id + '"' +
                    (isZero ? ' disabled' : '') +
                    ' aria-label="Remover 1 unidade de ' + safeName + '"' +
                    ' class="size-12 ' + minusBaseClasses + '">' + ICON_MINUS + '</button>' +
                  '<div class="flex flex-col items-center select-none">' +
                    '<span data-quantity-value class="text-2xl font-bold leading-none tabular-nums ' + qtyColorClass + '">' + product.quantity + '</span>' +
                    '<span class="mt-1 text-xs text-[#64748B]">em estoque</span>' +
                  '</div>' +
                  '<button type="button" data-action="increment" data-product-id="' + product.id + '"' +
                    ' aria-label="Adicionar 1 unidade de ' + safeName + '"' +
                    ' class="size-12 ' + plusBaseClasses + '">' + ICON_PLUS + '</button>' +
                '</div>' +
              '</div>' +
            '</li>';
        });

        desktopBody.innerHTML = desktopHtml;
        mobileList.innerHTML = mobileHtml;
      }

      // Sync both desktop row and mobile card for a single product without recreating elements
      function syncProductDom(product, triggerButton) {
        var isZero = product.quantity <= 0;
        var badgeHtml = buildBadgeHtml(product.quantity);

        document.querySelectorAll('tr[data-product-id="' + product.id + '"], li[data-product-id="' + product.id + '"]').forEach(function (container) {
          var badgeSlot = container.querySelector('[data-badge-slot]');
          if (badgeSlot) badgeSlot.innerHTML = badgeHtml;

          var qtyEl = container.querySelector('[data-quantity-value]');
          if (qtyEl) {
            qtyEl.textContent = String(product.quantity);
            qtyEl.classList.toggle('text-[#B91C1C]', isZero);
            qtyEl.classList.toggle('text-[#0F172A]', !isZero);
          }

          var minusBtn = container.querySelector('button[data-action="decrement"]');
          if (minusBtn) {
            minusBtn.disabled = isZero;
          }
        });

        // If the currently focused "-" button just became disabled, shift focus to sibling "+"
        if (isZero && triggerButton && triggerButton.getAttribute('data-action') === 'decrement') {
          var parentContainer = triggerButton.closest('tr, li');
          var siblingPlus = parentContainer && parentContainer.querySelector('button[data-action="increment"]');
          if (siblingPlus) siblingPlus.focus();
        }
      }

      function postMovement(payload) {
        payload._csrf_token = CSRF_TOKEN;
        return fetch(MOVEMENT_API_URL, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-Token': CSRF_TOKEN
          },
          body: JSON.stringify(payload)
        }).then(function (response) {
          return response.json().catch(function () { return { ok: false, error: 'Resposta inválida do servidor.' }; }).then(function (data) {
            return { status: response.status, data: data };
          });
        });
      }

      // =====================================================
      // 4 & 5. TOAST WITH UNDO BUTTON + ZERO-STOCK ALERT
      // =====================================================
      function showToast(options) {
        if (toastTimer) {
          window.clearTimeout(toastTimer);
        }

        var boxClasses = 'border-slate-200 bg-white text-[#0F172A]';
        var subtitleClass = 'text-[#64748B]';
        var undoBtnClasses = 'text-[#0F172A] hover:bg-slate-100';
        var iconHtml = ICON_INFO;

        if (options.variant === 'danger') {
          boxClasses = 'border-[#DC2626]/30 bg-[#FEE2E2] text-[#B91C1C]';
          subtitleClass = 'text-[#B91C1C]/90';
          undoBtnClasses = 'text-[#B91C1C] hover:bg-white/60';
          iconHtml = ICON_ERROR;
        } else if (options.variant === 'success') {
          iconHtml = ICON_SUCCESS;
        }

        var undoHtml = options.allowUndo
          ? '<button type="button" data-undo-movement' +
              ' class="inline-flex min-h-11 shrink-0 items-center rounded-lg px-3 text-xs font-bold underline decoration-[#00ABE4] decoration-2 underline-offset-4 transition-colors outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer ' + undoBtnClasses + '">' +
              'Desfazer' +
            '</button>'
          : '';

        toastRegion.innerHTML =
          '<div class="pointer-events-auto flex w-full max-w-sm items-center gap-3 rounded-xl border px-4 py-3 shadow-lg ' + boxClasses + '">' +
            iconHtml +
            '<div class="min-w-0 flex-1">' +
              '<p class="text-sm font-semibold">' + escapeHtml(options.title) + '</p>' +
              '<p class="truncate text-xs ' + subtitleClass + '">' + escapeHtml(options.subtitle) + '</p>' +
            '</div>' +
            undoHtml +
          '</div>';

        toastTimer = window.setTimeout(function () {
          toastRegion.innerHTML = '';
          lastMovement = null;
        }, TOAST_DURATION_MS);
      }

      toastRegion.addEventListener('click', function (event) {
        var undoBtn = event.target.closest('[data-undo-movement]');
        if (!undoBtn || !lastMovement || isUndoing) return;

        var movementToUndo = lastMovement;
        var product = products.find(function (item) { return item.id === movementToUndo.productId; });
        if (!product) return;

        isUndoing = true;
        undoBtn.disabled = true;

        postMovement({
          action: 'undo',
          movement_id: movementToUndo.movementId
        }).then(function (result) {
          if (result.status === 401) {
            window.location.href = 'login.php';
            return;
          }
          if (!result.data || !result.data.ok) {
            showToast({
              variant: 'danger',
              title: 'Não foi possível desfazer',
              subtitle: (result.data && result.data.error) || 'Tente novamente.',
              allowUndo: false
            });
            return;
          }

          product.quantity = Number(result.data.quantity);
          lastMovement = null;
          syncProductDom(product, null);
          showToast({
            variant: 'info',
            title: 'Movimentação desfeita',
            subtitle: product.name + ' • Estoque atual: ' + product.quantity + ' un',
            allowUndo: false
          });
        }).catch(function () {
          showToast({
            variant: 'danger',
            title: 'Erro de conexão',
            subtitle: 'Não foi possível desfazer a movimentação.',
            allowUndo: false
          });
        }).finally(function () {
          isUndoing = false;
        });
      });

      // =====================================================
      // 1, 2 & 3. MOVEMENT GUARDS (COOLDOWN, KEY REPEAT, DBLCLICK)
      // =====================================================
      function handleMovementClick(event) {
        var button = event.target.closest('button[data-action]');
        if (!button || button.disabled) return;

        var action = button.getAttribute('data-action');
        var productId = Number(button.getAttribute('data-product-id'));

        // Cooldown guard against accidental double-clicks/double-taps (< 250ms) + in-flight lock
        var now = Date.now();
        if (inFlightProducts[productId]) return;
        if (lastActionTimestamp[productId] && (now - lastActionTimestamp[productId]) < CLICK_COOLDOWN_MS) {
          return;
        }
        lastActionTimestamp[productId] = now;

        var product = products.find(function (item) { return item.id === productId; });
        if (!product) return;
        if (action === 'decrement' && product.quantity <= 0) return;

        inFlightProducts[productId] = true;

        postMovement({
          action: action === 'increment' ? 'in' : 'out',
          product_id: product.id
        }).then(function (result) {
          if (result.status === 401) {
            window.location.href = 'login.php';
            return;
          }
          if (!result.data || !result.data.ok) {
            if (result.data && typeof result.data.quantity === 'number') {
              product.quantity = result.data.quantity;
              syncProductDom(product, button);
            }
            showToast({
              variant: 'danger',
              title: 'Movimentação não registrada',
              subtitle: (result.data && result.data.error) || 'Tente novamente.',
              allowUndo: false
            });
            return;
          }

          var previousQuantity = Number(result.data.previous_quantity);
          product.quantity = Number(result.data.quantity);

          lastMovement = {
            movementId: Number(result.data.movement_id),
            productId: product.id,
            action: action
          };

          syncProductDom(product, button);

          var justHitZero = action === 'decrement' && previousQuantity > 0 && product.quantity === 0;
          if (justHitZero) {
            showToast({
              variant: 'danger',
              title: 'Saída registrada (-1) — Produto zerado!',
              subtitle: product.name + ' • Estoque atual: 0 un',
              allowUndo: true
            });
          } else {
            showToast({
              variant: action === 'increment' ? 'success' : 'info',
              title: action === 'increment' ? 'Entrada registrada (+1)' : 'Saída registrada (-1)',
              subtitle: product.name + ' • Estoque atual: ' + product.quantity + ' un',
              allowUndo: true
            });
          }
        }).catch(function () {
          showToast({
            variant: 'danger',
            title: 'Erro de conexão',
            subtitle: 'Verifique o servidor e tente novamente.',
            allowUndo: false
          });
        }).finally(function () {
          inFlightProducts[productId] = false;
        });
      }

      function handleMovementKeydown(event) {
        if (event.repeat && event.target.closest('button[data-action]')) {
          event.preventDefault();
        }
      }

      function handleMovementDblclick(event) {
        if (event.target.closest('button[data-action]')) {
          event.preventDefault();
        }
      }

      desktopBody.addEventListener('click', handleMovementClick);
      mobileList.addEventListener('click', handleMovementClick);
      desktopBody.addEventListener('keydown', handleMovementKeydown);
      mobileList.addEventListener('keydown', handleMovementKeydown);
      desktopBody.addEventListener('dblclick', handleMovementDblclick);
      mobileList.addEventListener('dblclick', handleMovementDblclick);

      // =====================================================
      // 6. REAL-TIME SEARCH (DEBOUNCED INPUT + "/" AND ESCAPE)
      // =====================================================
      function syncClearButton() {
        var hasText = searchInput.value.length > 0;
        clearSearchButton.classList.toggle('hidden', !hasText);
        clearSearchButton.classList.toggle('flex', hasText);
      }

      function applySearch(value) {
        currentQuery = value;
        syncClearButton();
        renderList();
      }

      searchInput.addEventListener('input', function () {
        syncClearButton();
        if (searchTimer) window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(function () {
          applySearch(searchInput.value);
        }, SEARCH_DEBOUNCE_MS);
      });

      clearSearchButton.addEventListener('click', function () {
        if (searchTimer) window.clearTimeout(searchTimer);
        searchInput.value = '';
        applySearch('');
        searchInput.focus();
      });

      searchInput.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && searchInput.value !== '') {
          event.preventDefault();
          if (searchTimer) window.clearTimeout(searchTimer);
          searchInput.value = '';
          applySearch('');
        }
      });

      document.addEventListener('keydown', function (event) {
        if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) return;
        var active = document.activeElement;
        var tag = active && active.tagName;
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (active && active.isContentEditable)) {
          return;
        }
        event.preventDefault();
        searchInput.focus();
        searchInput.select();
      });

      renderList();
    })();
  </script>
</body>
</html>
