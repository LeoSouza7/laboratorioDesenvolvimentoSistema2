<?php
/**
 * KLOP — Estoque e Movimentação Rápida (página inicial do CRUD de Produtos).
 *
 * - Acessível por owner, manager e attendant.
 * - Clicar no produto abre os detalhes (`product-show.php?id=...`).
 * - Botão "+ Novo Produto" (`product-new.php`) e ícones de Editar/Deletar visíveis apenas para owner e manager.
 * - Movimentação rápida (+1 / -1 / Desfazer) via `api/stock-movement.php` (PDO transacional + CSRF).
 * - Exclusão segura via POST + CSRF + PRG + modal `<dialog>` acessível.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_auth();
$canManageProducts = user_can('create_product', $user);

// Handle product deletion (POST + CSRF + PRG — owner & manager only)
if (is_post()) {
    if (!verify_csrf()) {
        flash('error', 'Sessão do formulário expirada. Tente novamente.');
        redirect('products.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        if (!$canManageProducts) {
            flash('error', 'Você não tem permissão para excluir produtos.');
            redirect('products.php');
        }

        $productId = (int) ($_POST['product_id'] ?? 0);
        if ($productId <= 0) {
            flash('error', 'Produto inválido.');
            redirect('products.php');
        }

        $targetStmt = db()->prepare(
            'SELECT id, name FROM products WHERE id = :id AND store_id = :store_id LIMIT 1'
        );
        $targetStmt->execute([
            ':id'       => $productId,
            ':store_id' => $user['store_id'],
        ]);
        $targetProduct = $targetStmt->fetch();

        if ($targetProduct === false) {
            flash('error', 'Produto não encontrado nesta loja.');
            redirect('products.php');
        }

        try {
            db()->prepare(
                'DELETE FROM products WHERE id = :id AND store_id = :store_id LIMIT 1'
            )->execute([
                ':id'       => $productId,
                ':store_id' => $user['store_id'],
            ]);

            flash('success', 'Produto "' . (string) $targetProduct['name'] . '" excluído com sucesso!');
        } catch (PDOException $exception) {
            error_log('[KLOP] Failed to delete product: ' . $exception->getMessage());
            flash('error', 'Não foi possível excluir o produto. Tente novamente.');
        }

        redirect('products.php');
    }

    redirect('products.php');
}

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

$sql = 'SELECT p.id,
               p.name,
               c.name AS category,
               p.quantity,
               COUNT(sm.id) AS movement_count
          FROM products p
          INNER JOIN categories c
            ON c.id = p.category_id
           AND c.store_id = p.store_id
          LEFT JOIN stock_movements sm
            ON sm.product_id = p.id
           AND sm.store_id = p.store_id
         WHERE p.store_id = :store_id';

if ($statusFilter === 'out') {
    $sql .= ' AND p.quantity = 0';
} elseif ($statusFilter === 'low') {
    $sql .= ' AND p.quantity BETWEEN 1 AND 5';
} elseif ($statusFilter === 'normal') {
    $sql .= ' AND p.quantity > 5';
}

$sql .= ' GROUP BY p.id, p.name, c.name, p.quantity
          ORDER BY p.name ASC';

$prodStmt = db()->prepare($sql);
$prodStmt->execute([':store_id' => $user['store_id']]);
$storeProducts = array_map(
    static fn (array $row): array => [
        'id'            => (int) $row['id'],
        'name'          => (string) $row['name'],
        'category'      => (string) $row['category'],
        'quantity'      => (int) $row['quantity'],
        'movementCount' => (int) $row['movement_count'],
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
          <p class="mt-1 text-sm text-[#64748B]">Ajuste as quantidades em um clique ou clique no produto para ver detalhes</p>
        </div>

<?php if ($canManageProducts): ?>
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
                <th scope="col" class="px-5 py-4 text-sm font-medium text-[#64748B]">Status</th>
                <th scope="col" class="px-5 py-4 text-sm font-medium text-[#64748B]">Produto</th>
                <th scope="col" class="px-5 py-4 text-sm font-medium text-[#64748B]">Categoria</th>
                <th scope="col" class="px-5 py-4 text-right text-sm font-medium text-[#64748B]">Quantidade</th>
                <th scope="col" class="px-5 py-4 text-right text-sm font-medium text-[#64748B]">Movimentação</th>
<?php if ($canManageProducts): ?>
                <th scope="col" class="px-5 py-4 text-right text-sm font-medium text-[#64748B]">Ações</th>
<?php endif; ?>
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

<?php if ($canManageProducts): ?>
  <!-- Accessible confirmation modal for deleting a product -->
  <dialog id="delete-product-dialog"
          aria-labelledby="delete-product-title"
          class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-slate-200 bg-white p-0 text-[#0F172A] shadow-xl backdrop:bg-slate-900/40">
    <div class="p-6">
      <h2 id="delete-product-title" class="text-lg font-bold text-[#0F172A]">Excluir produto</h2>
      <p class="mt-2 text-sm text-[#64748B]">
        Tem certeza que deseja excluir o produto <strong id="delete-product-name" class="font-semibold text-[#0F172A]"></strong>? Esta ação não pode ser desfeita.
      </p>
      <p id="delete-product-movements-warning"
         class="mt-3 hidden rounded-lg border border-[#D97706]/30 bg-[#FEF3C7] px-3.5 py-2.5 text-xs font-medium text-[#92400E]">
      </p>

      <form id="delete-product-form" action="products.php" method="post" class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete" />
        <input type="hidden" name="product_id" id="delete-product-id" value="" />

        <button type="button" id="delete-product-cancel"
                class="btn btn-outline min-h-11 h-auto rounded-lg border-slate-300 bg-white px-5 text-base font-medium text-[#0F172A] hover:border-slate-400 hover:bg-slate-50 outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2 cursor-pointer">
          Cancelar
        </button>
        <button type="submit"
                class="btn min-h-11 h-auto rounded-lg border-[#DC2626] bg-[#DC2626] px-5 text-base font-semibold text-white shadow-sm hover:border-[#B91C1C] hover:bg-[#B91C1C] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2 cursor-pointer">
          Confirmar exclusão
        </button>
      </form>
    </div>
  </dialog>
<?php endif; ?>

  <!-- Toast feedback region (top-right on desktop, above bottom bar on mobile) -->
  <div id="toast-region"
       aria-live="polite" aria-atomic="true"
       class="pointer-events-none fixed inset-x-4 bottom-20 z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:items-end lg:top-6 lg:bottom-auto"><?= render_flash_toasts($flashMessages) ?></div>


<?php
require __DIR__ . '/includes/partials/bottom-nav.php';
require __DIR__ . '/includes/partials/footer-scripts.php';
?>

  <script>
    // Inventory quick movement + CRUD actions: real MySQL data & transactional fetch() API
    (function () {
      var products = <?= json_encode($storeProducts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
      var totalStoreProducts = <?= $totalStoreProducts ?>;
      var activeStatusFilter = <?= json_encode($statusFilter, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
      var canManageProducts = <?= $canManageProducts ? 'true' : 'false' ?>;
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
      var ICON_EDIT = '<svg class="size-5" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4"/><path d="M13.5 6.5l4 4"/></svg>';
      var ICON_TRASH = '<svg class="size-5" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7l16 0"/><path d="M10 11l0 6"/><path d="M14 11l0 6"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12"/><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3"/></svg>';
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

      var deleteDialog = document.getElementById('delete-product-dialog');
      var deleteDialogName = document.getElementById('delete-product-name');
      var deleteDialogId = document.getElementById('delete-product-id');
      var deleteDialogWarning = document.getElementById('delete-product-movements-warning');
      var deleteDialogCancel = document.getElementById('delete-product-cancel');
      var lastDeleteTrigger = null;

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
          return canManageProducts
            ? 'Nenhum produto cadastrado na loja ainda. <a href="product-new.php" class="font-semibold text-[#0F172A] underline decoration-[#00ABE4] decoration-2 underline-offset-4">Cadastrar primeiro produto</a>.'
            : 'Nenhum produto cadastrado na loja ainda.';
        }
        return 'Nenhum produto encontrado.';
      }

      function buildIconActionsHtml(product, safeName) {
        if (!canManageProducts) return '';
        return (
          '<a href="product-edit.php?id=' + product.id + '"' +
            ' aria-label="Editar produto ' + safeName + '"' +
            ' title="Editar produto"' +
            ' class="inline-flex size-11 min-h-11 min-w-11 items-center justify-center rounded-lg text-[#64748B] transition-colors hover:bg-[#E0F4FC] hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">' +
            ICON_EDIT +
          '</a>' +
          '<button type="button" data-delete-product="' + product.id + '"' +
            ' aria-label="Excluir produto ' + safeName + '"' +
            ' title="Excluir produto"' +
            ' class="inline-flex size-11 min-h-11 min-w-11 items-center justify-center rounded-lg text-[#64748B] transition-colors hover:bg-[#FEE2E2] hover:text-[#B91C1C] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">' +
            ICON_TRASH +
          '</button>'
        );
      }

      // Render desktop table & mobile cards (movement clicks update DOM nodes in place to preserve focus)
      function renderList() {
        var visibleProducts = getFilteredProducts();
        var colSpan = canManageProducts ? 6 : 5;

        if (!visibleProducts.length) {
          var emptyHtml = buildEmptyStateMessage();
          desktopBody.innerHTML =
            '<tr><td colspan="' + colSpan + '" class="px-6 py-10 text-center text-sm text-[#64748B]">' + emptyHtml + '</td></tr>';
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
          var iconActionsHtml = buildIconActionsHtml(product, safeName);

          var minusBaseClasses =
            'inline-flex min-h-11 min-w-11 touch-manipulation select-none items-center justify-center rounded-lg border border-slate-300 bg-slate-50 text-[#0F172A] transition-colors hover:border-slate-400 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:border-slate-300 disabled:hover:bg-slate-50 outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2 cursor-pointer';

          var plusBaseClasses =
            'inline-flex min-h-11 min-w-11 touch-manipulation select-none items-center justify-center rounded-lg border border-[#00ABE4] bg-[#00ABE4] text-[#0F172A] shadow-sm transition-colors hover:border-[#0098CC] hover:bg-[#0098CC] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2 cursor-pointer';

          // Desktop table row
          desktopHtml +=
            '<tr data-product-id="' + product.id + '" class="transition-colors hover:bg-slate-50/70">' +
              '<td class="px-5 py-4 whitespace-nowrap" data-badge-slot>' + badgeHtml + '</td>' +
              '<td class="px-5 py-4">' +
                '<a href="product-show.php?id=' + product.id + '"' +
                  ' class="inline-block rounded text-base font-semibold text-[#0F172A] transition-colors hover:text-[#0098CC] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">' +
                  safeName +
                '</a>' +
              '</td>' +
              '<td class="px-5 py-4 text-sm text-[#64748B]">' + safeCategory + '</td>' +
              '<td class="px-5 py-4 text-right whitespace-nowrap select-none">' +
                '<span data-quantity-value class="text-lg font-bold tabular-nums ' + qtyColorClass + '">' + product.quantity + '</span>' +
              '</td>' +
              '<td class="px-5 py-4 whitespace-nowrap">' +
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
              (canManageProducts
                ? '<td class="px-5 py-4 whitespace-nowrap">' +
                    '<div class="flex items-center justify-end gap-1">' + iconActionsHtml + '</div>' +
                  '</td>'
                : '') +
            '</tr>';

          // Mobile stacked card (two clean bands to prevent accidental taps)
          mobileHtml +=
            '<li data-product-id="' + product.id + '" class="card rounded-xl border border-slate-200 bg-white shadow-sm">' +
              '<div class="card-body p-4">' +
                // Top band: clickable product name + category on the left, subtle icon-only Edit/Delete on the top-right
                '<div class="flex items-start justify-between gap-2">' +
                  '<a href="product-show.php?id=' + product.id + '"' +
                    ' class="group min-w-0 flex-1 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">' +
                    '<h3 class="truncate text-base font-semibold text-[#0F172A] transition-colors group-hover:text-[#0098CC]">' + safeName + '</h3>' +
                    '<p class="mt-0.5 text-xs text-[#64748B]">' + safeCategory + '</p>' +
                  '</a>' +
                  (canManageProducts
                    ? '<div class="flex shrink-0 items-center gap-0.5 -mr-1.5 -mt-1">' + iconActionsHtml + '</div>'
                    : '') +
                '</div>' +
                // Bottom band: traffic light badge on the left, "- [qty] +" controls on the right
                '<div class="mt-3 flex items-center justify-between gap-3 border-t border-slate-100 pt-3">' +
                  '<div data-badge-slot class="shrink-0">' + badgeHtml + '</div>' +
                  '<div class="flex items-center gap-2.5">' +
                    '<button type="button" data-action="decrement" data-product-id="' + product.id + '"' +
                      (isZero ? ' disabled' : '') +
                      ' aria-label="Remover 1 unidade de ' + safeName + '"' +
                      ' class="size-11 ' + minusBaseClasses + '">' + ICON_MINUS + '</button>' +
                    '<span data-quantity-value class="min-w-[2.25rem] text-center text-xl font-bold leading-none tabular-nums select-none ' + qtyColorClass + '">' + product.quantity + '</span>' +
                    '<button type="button" data-action="increment" data-product-id="' + product.id + '"' +
                      ' aria-label="Adicionar 1 unidade de ' + safeName + '"' +
                      ' class="size-11 ' + plusBaseClasses + '">' + ICON_PLUS + '</button>' +
                  '</div>' +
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
      // DELETE CONFIRMATION MODAL (OWNER / MANAGER)
      // =====================================================
      function openDeleteModal(product, triggerButton) {
        if (!deleteDialog || !product) return;
        lastDeleteTrigger = triggerButton;
        deleteDialogId.value = String(product.id);
        deleteDialogName.textContent = product.name;

        if (product.movementCount > 0) {
          var unit = product.movementCount === 1 ? 'movimentação registrada' : 'movimentações registradas';
          deleteDialogWarning.textContent =
            'Atenção: este produto possui ' + product.movementCount + ' ' + unit + ' no histórico, que também serão removidas.';
          deleteDialogWarning.classList.remove('hidden');
        } else {
          deleteDialogWarning.textContent = '';
          deleteDialogWarning.classList.add('hidden');
        }

        deleteDialog.showModal();
      }

      if (deleteDialog && deleteDialogCancel) {
        deleteDialogCancel.addEventListener('click', function () {
          deleteDialog.close();
        });
        deleteDialog.addEventListener('click', function (event) {
          if (event.target === deleteDialog) {
            deleteDialog.close();
          }
        });
        deleteDialog.addEventListener('close', function () {
          if (lastDeleteTrigger) {
            lastDeleteTrigger.focus();
            lastDeleteTrigger = null;
          }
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
          if (product.movementCount > 0) product.movementCount -= 1;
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
      // 1, 2 & 3. MOVEMENT GUARDS + DELETE TRIGGER
      // =====================================================
      function handleListClick(event) {
        var deleteBtn = event.target.closest('button[data-delete-product]');
        if (deleteBtn) {
          var delId = Number(deleteBtn.getAttribute('data-delete-product'));
          var targetProduct = products.find(function (item) { return item.id === delId; });
          if (targetProduct) openDeleteModal(targetProduct, deleteBtn);
          return;
        }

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
          product.movementCount = (product.movementCount || 0) + 1;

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

      desktopBody.addEventListener('click', handleListClick);
      mobileList.addEventListener('click', handleListClick);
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
