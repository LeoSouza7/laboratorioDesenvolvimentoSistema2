<?php
/**
 * KLOP — Gestão da Loja (owner / manager).
 *
 * - owner:   gerencia Categorias e Equipe da Loja (listagem, cadastro e exclusão reais via PDO).
 * - manager: gerencia apenas Categorias (card Equipe da Loja oculto e ações de equipe bloqueadas no servidor).
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_role(['owner', 'manager']);
$canManageCategories = user_can('manage_category', $user);
$canManageTeam       = user_can('manage_team', $user);

/** Normalizes category names: trims edges and collapses internal whitespace. */
function normalize_category_name(string $raw): string
{
    return preg_replace('/\s+/u', ' ', trim($raw)) ?? '';
}

if (is_post()) {
    if (!verify_csrf()) {
        flash('error', 'Sessão do formulário expirada. Tente novamente.');
        redirect('settings.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    // -----------------------------------------------------------------
    // CATEGORIES (owner & manager)
    // -----------------------------------------------------------------
    if ($action === 'create_category') {
        if (!$canManageCategories) {
            flash('error', 'Você não tem permissão para gerenciar categorias.');
            redirect('settings.php');
        }

        $categoryName = normalize_category_name((string) ($_POST['category_name'] ?? ''));
        $categoryError = '';

        if ($categoryName === '') {
            $categoryError = 'Informe o nome da categoria.';
        } elseif (mb_strlen($categoryName, 'UTF-8') > 80) {
            $categoryError = 'O nome da categoria deve ter no máximo 80 caracteres.';
        } else {
            $dupCatStmt = db()->prepare(
                'SELECT id FROM categories WHERE store_id = :store_id AND name = :name LIMIT 1'
            );
            $dupCatStmt->execute([
                ':store_id' => $user['store_id'],
                ':name'     => $categoryName,
            ]);
            if ($dupCatStmt->fetchColumn() !== false) {
                $categoryError = 'Esta categoria já está cadastrada.';
            }
        }

        if ($categoryError !== '') {
            flash_set('category_old', $categoryName);
            flash_set('category_error', $categoryError);
            if ($categoryError === 'Esta categoria já está cadastrada.') {
                flash('error', $categoryError);
            }
            redirect('settings.php');
        }

        try {
            db()->prepare(
                'INSERT INTO categories (store_id, name) VALUES (:store_id, :name)'
            )->execute([
                ':store_id' => $user['store_id'],
                ':name'     => $categoryName,
            ]);

            flash('success', 'Categoria adicionada com sucesso!');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $dupMsg = 'Esta categoria já está cadastrada.';
                flash_set('category_old', $categoryName);
                flash_set('category_error', $dupMsg);
                flash('error', $dupMsg);
            } else {
                error_log('[KLOP] Failed to create category: ' . $exception->getMessage());
                flash('error', 'Não foi possível adicionar a categoria. Tente novamente.');
            }
        }

        redirect('settings.php');
    }

    if ($action === 'delete_category') {
        if (!$canManageCategories) {
            flash('error', 'Você não tem permissão para gerenciar categorias.');
            redirect('settings.php');
        }

        $categoryId = (int) ($_POST['category_id'] ?? 0);
        if ($categoryId <= 0) {
            flash('error', 'Categoria inválida.');
            redirect('settings.php');
        }

        $targetCatStmt = db()->prepare(
            'SELECT c.id, c.name, COUNT(p.id) AS product_count
               FROM categories c
               LEFT JOIN products p
                 ON p.category_id = c.id
                AND p.store_id = c.store_id
              WHERE c.id = :id
                AND c.store_id = :store_id
              GROUP BY c.id, c.name
              LIMIT 1'
        );
        $targetCatStmt->execute([
            ':id'       => $categoryId,
            ':store_id' => $user['store_id'],
        ]);
        $targetCategory = $targetCatStmt->fetch();

        if ($targetCategory === false) {
            flash('error', 'Categoria não encontrada nesta loja.');
            redirect('settings.php');
        }

        $linkedCount = (int) $targetCategory['product_count'];
        $targetCatName = (string) $targetCategory['name'];

        if ($linkedCount > 0) {
            $unit = $linkedCount === 1 ? 'produto vinculado' : 'produtos vinculados';
            flash(
                'error',
                'Não é possível excluir a categoria "' . $targetCatName . '" pois ela possui ' . $linkedCount . ' ' . $unit . '.'
            );
            redirect('settings.php');
        }

        try {
            db()->prepare(
                'DELETE FROM categories WHERE id = :id AND store_id = :store_id LIMIT 1'
            )->execute([
                ':id'       => $categoryId,
                ':store_id' => $user['store_id'],
            ]);

            flash('success', 'Categoria "' . $targetCatName . '" excluída com sucesso!');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                flash(
                    'error',
                    'Não é possível excluir a categoria "' . $targetCatName . '" pois existem produtos vinculados a ela.'
                );
            } else {
                error_log('[KLOP] Failed to delete category: ' . $exception->getMessage());
                flash('error', 'Não foi possível excluir a categoria. Tente novamente.');
            }
        }

        redirect('settings.php');
    }

    // -----------------------------------------------------------------
    // STORE TEAM (owner only)
    // -----------------------------------------------------------------
    if ($action === 'create_member') {
        if (!$canManageTeam) {
            flash('error', 'Apenas o proprietário pode cadastrar membros na equipe.');
            redirect('settings.php');
        }

        $memberName     = trim((string) ($_POST['member_name'] ?? ''));
        $memberEmail    = mb_strtolower(trim((string) ($_POST['member_email'] ?? '')), 'UTF-8');
        $memberPassword = (string) ($_POST['member_password'] ?? '');
        $memberRole     = (string) ($_POST['member_role'] ?? '');

        $fieldErrors = [];
        $teamAlert   = '';

        if ($memberName === '') {
            $fieldErrors['member_name'] = 'Informe o nome do usuário.';
        } elseif (mb_strlen($memberName, 'UTF-8') > 100) {
            $fieldErrors['member_name'] = 'O nome do usuário deve ter no máximo 100 caracteres.';
        }

        if ($memberEmail === '') {
            $fieldErrors['member_email'] = 'Informe o e-mail do usuário.';
        } elseif (!filter_var($memberEmail, FILTER_VALIDATE_EMAIL)) {
            $fieldErrors['member_email'] = 'Informe um e-mail válido.';
        } elseif (mb_strlen($memberEmail, 'UTF-8') > 190) {
            $fieldErrors['member_email'] = 'O e-mail deve ter no máximo 190 caracteres.';
        }

        if ($memberPassword === '') {
            $fieldErrors['member_password'] = 'Informe uma senha provisória.';
        } elseif (mb_strlen($memberPassword, 'UTF-8') < 6) {
            $fieldErrors['member_password'] = 'A senha provisória deve ter pelo menos 6 caracteres.';
        }

        if (!in_array($memberRole, ['attendant', 'manager'], true)) {
            $fieldErrors['member_role'] = 'Selecione um nível de acesso válido (Atendente ou Gerente).';
        }

        if (!$fieldErrors) {
            $existsStmt = db()->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $existsStmt->execute([':email' => $memberEmail]);
            if ($existsStmt->fetchColumn() !== false) {
                $fieldErrors['member_email'] = 'Este e-mail já está em uso.';
                $teamAlert = 'Este e-mail já está em uso.';
            }
        }

        if ($fieldErrors) {
            flash_set('team_old', [
                'member_name'  => $memberName,
                'member_email' => $memberEmail,
                'member_role'  => in_array($memberRole, ['attendant', 'manager'], true) ? $memberRole : 'attendant',
            ]);
            flash_set('team_errors', $fieldErrors);
            if ($teamAlert !== '') {
                flash_set('team_alert', $teamAlert);
                flash('error', $teamAlert);
            }
            redirect('settings.php');
        }

        try {
            db()->prepare(
                'INSERT INTO users (store_id, name, email, password_hash, role)
                 VALUES (:store_id, :name, :email, :password_hash, :role)'
            )->execute([
                ':store_id'      => $user['store_id'],
                ':name'          => $memberName,
                ':email'         => $memberEmail,
                ':password_hash' => password_hash($memberPassword, PASSWORD_DEFAULT),
                ':role'          => $memberRole,
            ]);

            flash('success', 'Usuário cadastrado com sucesso!');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                flash_set('team_old', [
                    'member_name'  => $memberName,
                    'member_email' => $memberEmail,
                    'member_role'  => $memberRole,
                ]);
                flash_set('team_errors', ['member_email' => 'Este e-mail já está em uso.']);
                flash_set('team_alert', 'Este e-mail já está em uso.');
                flash('error', 'Este e-mail já está em uso.');
            } else {
                error_log('[KLOP] Failed to create team member: ' . $exception->getMessage());
                flash('error', 'Não foi possível cadastrar o usuário. Tente novamente.');
            }
        }

        redirect('settings.php');
    }

    if ($action === 'remove_member') {
        if (!$canManageTeam) {
            flash('error', 'Apenas o proprietário pode remover membros da equipe.');
            redirect('settings.php');
        }

        $targetId = (int) ($_POST['member_id'] ?? 0);

        if ($targetId <= 0 || $targetId === $user['user_id']) {
            flash('error', 'Não é possível remover o seu próprio usuário.');
            redirect('settings.php');
        }

        $targetStmt = db()->prepare(
            'SELECT id, name, role
               FROM users
              WHERE id = :id AND store_id = :store_id
              LIMIT 1'
        );
        $targetStmt->execute([
            ':id'       => $targetId,
            ':store_id' => $user['store_id'],
        ]);
        $targetMember = $targetStmt->fetch();

        if ($targetMember === false) {
            flash('error', 'Membro não encontrado nesta loja.');
            redirect('settings.php');
        }

        if ((string) $targetMember['role'] === 'owner') {
            flash('error', 'Não é possível remover um usuário com perfil de proprietário.');
            redirect('settings.php');
        }

        db()->prepare(
            'DELETE FROM users
              WHERE id = :id AND store_id = :store_id AND role <> :owner_role
              LIMIT 1'
        )->execute([
            ':id'         => $targetId,
            ':store_id'   => $user['store_id'],
            ':owner_role' => 'owner',
        ]);

        flash('success', 'Membro "' . (string) $targetMember['name'] . '" removido da equipe.');
        redirect('settings.php');
    }

    redirect('settings.php');
}

// Fetch real store categories + linked product counts
$categoriesStmt = db()->prepare(
    'SELECT c.id, c.name, COUNT(p.id) AS product_count
       FROM categories c
       LEFT JOIN products p
         ON p.category_id = c.id
        AND p.store_id = c.store_id
      WHERE c.store_id = :store_id
      GROUP BY c.id, c.name
      ORDER BY c.name ASC'
);
$categoriesStmt->execute([':store_id' => $user['store_id']]);
$storeCategories = array_map(
    static function (array $row): array {
        $count = (int) $row['product_count'];

        return [
            'id'           => (int) $row['id'],
            'name'         => (string) $row['name'],
            'hasProducts'  => $count > 0,
            'productCount' => $count,
        ];
    },
    $categoriesStmt->fetchAll()
);

$teamMembers = [];
if ($canManageTeam) {
    $teamStmt = db()->prepare(
        "SELECT id, name, email, role
           FROM users
          WHERE store_id = :store_id
          ORDER BY FIELD(role, 'owner', 'manager', 'attendant'), name ASC"
    );
    $teamStmt->execute([':store_id' => $user['store_id']]);
    $teamMembers = array_map(
        static fn (array $row): array => [
            'id'    => (int) $row['id'],
            'name'  => (string) $row['name'],
            'email' => (string) $row['email'],
            'role'  => (string) $row['role'],
        ],
        $teamStmt->fetchAll()
    );
}

$oldCategoryName = (string) flash_get('category_old', '');
$categoryError   = (string) flash_get('category_error', '');

$teamOld    = (array) flash_get('team_old', []);
$teamErrors = (array) flash_get('team_errors', []);
$teamAlert  = (string) flash_get('team_alert', '');

$oldMemberName  = (string) ($teamOld['member_name'] ?? '');
$oldMemberEmail = (string) ($teamOld['member_email'] ?? '');
$oldMemberRole  = (string) ($teamOld['member_role'] ?? 'attendant');

$activePage      = 'settings';
$pageTitle       = 'Gestão da Loja';
$pageDescription = 'KLOP — Gerencie categorias de produtos e os níveis de acesso da equipe.';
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
      <header class="mb-6 lg:mb-8">
        <h1 class="text-2xl font-bold leading-tight tracking-tight text-[#0F172A]">Gestão da Loja</h1>
        <p class="mt-1 text-sm text-[#64748B]">
          <?= $canManageTeam
              ? 'Gerencie categorias de produtos e os níveis de acesso da equipe'
              : 'Gerencie as categorias de produtos da loja' ?>
        </p>
      </header>

      <!-- Two-column layout on desktop for owner; centered single column for manager -->
      <div class="<?= $canManageTeam ? 'grid grid-cols-1 items-start gap-4 lg:grid-cols-2 lg:gap-5' : 'max-w-2xl' ?>">

        <!-- ================================================= -->
        <!-- CARD 1 — CATEGORIES                               -->
        <!-- ================================================= -->
        <section aria-labelledby="categories-title"
                 class="card rounded-xl border border-slate-200 bg-white shadow-sm">
          <div class="card-body p-5 sm:p-6">
            <h2 id="categories-title" class="card-title mb-4 text-lg font-bold text-[#0F172A]">Categorias</h2>

            <form id="category-form" action="settings.php" method="post" novalidate class="flex flex-col gap-3">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="create_category" />

              <div>
                <label for="category-name" class="mb-1.5 block text-sm font-semibold text-[#0F172A]">
                  Nome da Categoria
                </label>
                <input id="category-name" name="category_name" type="text" maxlength="80" required
                       autocomplete="off"
                       value="<?= e($oldCategoryName) ?>"
                       placeholder="Ex: Bebidas, Mercearia..."
                       aria-describedby="category-name-error"<?= $categoryError !== '' ? ' aria-invalid="true"' : '' ?>
                       class="block min-h-11 h-12 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-base text-[#0F172A] placeholder:text-slate-400 transition-colors hover:border-slate-400 outline-none focus-visible:border-[#00ABE4] focus-visible:ring-2 focus-visible:ring-[#00ABE4] aria-invalid:border-[#DC2626]" />
                <p id="category-name-error" class="mt-1.5 <?= $categoryError !== '' ? '' : 'hidden ' ?>text-sm text-[#B91C1C]"><?= e($categoryError) ?></p>
              </div>

              <button type="submit"
                      class="btn btn-primary min-h-11 h-auto w-full rounded-lg border-[#00ABE4] bg-[#00ABE4] px-5 text-base font-semibold text-[#0F172A] shadow-sm hover:border-[#0098CC] hover:bg-[#0098CC] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
                <span aria-hidden="true" class="text-lg leading-none">+</span>
                Adicionar Categoria
              </button>
            </form>

            <!-- Hidden POST form used when confirming two-step category deletion -->
            <form id="delete-category-form" action="settings.php" method="post" class="hidden">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_category" />
              <input type="hidden" name="category_id" id="delete-category-id" value="" />
            </form>

            <!-- Category list (populated from real database records) -->
            <ul id="category-list" class="mt-6 divide-y divide-slate-200">
              <!-- Populated by script -->
            </ul>

            <p id="category-protection-hint" aria-live="polite"
               class="mt-4 border-t border-slate-100 pt-3 text-xs text-[#64748B]">
              Categorias com produtos vinculados não podem ser excluídas.
            </p>
          </div>
        </section>

<?php if ($canManageTeam): ?>
        <!-- ================================================= -->
        <!-- CARD 2 — STORE TEAM (OWNER ONLY)                  -->
        <!-- ================================================= -->
        <section aria-labelledby="team-title"
                 class="card rounded-xl border border-slate-200 bg-white shadow-sm">
          <div class="card-body p-5 sm:p-6">
            <h2 id="team-title" class="card-title mb-4 text-lg font-bold text-[#0F172A]">Equipe da Loja</h2>

            <!-- Inline form alert (e.g. duplicate email) -->
            <div id="team-feedback" aria-live="polite" aria-atomic="true" class="empty:hidden mb-4"><?php if ($teamAlert !== ''): ?>
              <div class="flex items-start gap-3 rounded-lg border border-[#DC2626]/30 bg-[#FEE2E2] px-4 py-3 text-sm font-medium text-[#B91C1C]">
                <svg class="mt-0.5 size-5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>
                <p><?= e($teamAlert) ?></p>
              </div>
<?php endif; ?></div>

            <form id="team-form" action="settings.php" method="post" novalidate class="flex flex-col gap-4">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="create_member" />

              <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <!-- Member name -->
                <div>
                  <label for="member-name" class="mb-1.5 block text-sm font-semibold text-[#0F172A]">
                    Nome do Usuário
                  </label>
                  <input id="member-name" name="member_name" type="text" required
                         autocomplete="name"
                         value="<?= e($oldMemberName) ?>"
                         placeholder="Ex: Maria Oliveira"
                         aria-describedby="member-name-error"<?= isset($teamErrors['member_name']) ? ' aria-invalid="true"' : '' ?>
                         class="block min-h-11 h-12 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-base text-[#0F172A] placeholder:text-slate-400 transition-colors hover:border-slate-400 outline-none focus-visible:border-[#00ABE4] focus-visible:ring-2 focus-visible:ring-[#00ABE4] aria-invalid:border-[#DC2626]" />
                  <p id="member-name-error" class="mt-1.5 <?= isset($teamErrors['member_name']) ? '' : 'hidden ' ?>text-sm text-[#B91C1C]"><?= e($teamErrors['member_name'] ?? '') ?></p>
                </div>

                <!-- Member email -->
                <div>
                  <label for="member-email" class="mb-1.5 block text-sm font-semibold text-[#0F172A]">
                    E-mail
                  </label>
                  <input id="member-email" name="member_email" type="email" required
                         autocomplete="off" inputmode="email" autocapitalize="none" spellcheck="false"
                         value="<?= e($oldMemberEmail) ?>"
                         placeholder="maria@email.com"
                         aria-describedby="member-email-error"<?= isset($teamErrors['member_email']) ? ' aria-invalid="true"' : '' ?>
                         class="block min-h-11 h-12 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-base text-[#0F172A] placeholder:text-slate-400 transition-colors hover:border-slate-400 outline-none focus-visible:border-[#00ABE4] focus-visible:ring-2 focus-visible:ring-[#00ABE4] aria-invalid:border-[#DC2626]" />
                  <p id="member-email-error" class="mt-1.5 <?= isset($teamErrors['member_email']) ? '' : 'hidden ' ?>text-sm text-[#B91C1C]"><?= e($teamErrors['member_email'] ?? '') ?></p>
                </div>

                <!-- Temporary password with show/hide toggle -->
                <div>
                  <label for="member-password" class="mb-1.5 block text-sm font-semibold text-[#0F172A]">
                    Senha Provisória
                  </label>
                  <div class="relative">
                    <input id="member-password" name="member_password" type="password" required
                           autocomplete="new-password"
                           placeholder="Mínimo 6 caracteres"
                           aria-describedby="member-password-error"<?= isset($teamErrors['member_password']) ? ' aria-invalid="true"' : '' ?>
                           class="block min-h-11 h-12 w-full rounded-lg border border-slate-300 bg-white pl-3.5 pr-14 text-base text-[#0F172A] placeholder:text-slate-400 transition-colors hover:border-slate-400 outline-none focus-visible:border-[#00ABE4] focus-visible:ring-2 focus-visible:ring-[#00ABE4] aria-invalid:border-[#DC2626]" />
                    <button type="button" id="toggle-member-password"
                            aria-controls="member-password" aria-pressed="false" aria-label="Mostrar senha provisória"
                            class="absolute right-1 top-1/2 flex size-11 -translate-y-1/2 items-center justify-center rounded-lg text-[#64748B] transition-colors hover:bg-slate-100 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">
                      <!-- Icon: eye (password hidden) -->
                      <svg data-icon="show" class="size-5" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0-4 0"/><path d="M21 12c-2.4 4-5.4 6-9 6c-3.6 0-6.6-2-9-6c2.4-4 5.4-6 9-6c3.6 0 6.6 2 9 6"/></svg>
                      <!-- Icon: eye-off (password visible) -->
                      <svg data-icon="hide" class="hidden size-5" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.585 10.587a2 2 0 0 0 2.829 2.828"/><path d="M16.681 16.673A8.717 8.717 0 0 1 12 18c-3.6 0-6.6-2-9-6c1.272-2.12 2.712-3.678 4.32-4.674m2.86-1.146A9.055 9.055 0 0 1 12 6c3.6 0 6.6 2 9 6c-.666 1.11-1.379 2.067-2.138 2.87"/><path d="M3 3l18 18"/></svg>
                    </button>
                  </div>
                  <p id="member-password-error" class="mt-1.5 <?= isset($teamErrors['member_password']) ? '' : 'hidden ' ?>text-sm text-[#B91C1C]"><?= e($teamErrors['member_password'] ?? '') ?></p>
                </div>

                <!-- Access level -->
                <div>
                  <label for="member-role" class="mb-1.5 block text-sm font-semibold text-[#0F172A]">
                    Nível de Acesso
                  </label>
                  <div class="relative">
                    <select id="member-role" name="member_role" required
                            aria-describedby="member-role-help member-role-error"<?= isset($teamErrors['member_role']) ? ' aria-invalid="true"' : '' ?>
                            class="block min-h-11 h-12 w-full appearance-none rounded-lg border border-slate-300 bg-white pl-3.5 pr-10 text-base text-[#0F172A] transition-colors hover:border-slate-400 outline-none focus-visible:border-[#00ABE4] focus-visible:ring-2 focus-visible:ring-[#00ABE4] aria-invalid:border-[#DC2626] cursor-pointer">
                      <option value="attendant"<?= $oldMemberRole === 'attendant' ? ' selected' : '' ?>>Atendente</option>
                      <option value="manager"<?= $oldMemberRole === 'manager' ? ' selected' : '' ?>>Gerente</option>
                    </select>
                    <!-- Icon: chevron down -->
                    <svg class="pointer-events-none absolute right-3 top-1/2 size-5 -translate-y-1/2 text-[#64748B]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6l6-6"/></svg>
                  </div>
                  <p id="member-role-help" aria-live="polite" class="mt-1.5 text-xs text-[#64748B]"></p>
                  <p id="member-role-error" class="mt-1.5 <?= isset($teamErrors['member_role']) ? '' : 'hidden ' ?>text-sm text-[#B91C1C]"><?= e($teamErrors['member_role'] ?? '') ?></p>
                </div>
              </div>

              <button type="submit"
                      class="btn btn-primary min-h-11 h-auto w-full rounded-lg border-[#00ABE4] bg-[#00ABE4] px-5 text-base font-semibold text-[#0F172A] shadow-sm hover:border-[#0098CC] hover:bg-[#0098CC] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
                <span aria-hidden="true" class="text-lg leading-none">+</span>
                Adicionar Membro
              </button>
            </form>

            <!-- Hidden POST form used when confirming two-step member removal -->
            <form id="remove-member-form" action="settings.php" method="post" class="hidden">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="remove_member" />
              <input type="hidden" name="member_id" id="remove-member-id" value="" />
            </form>

            <!-- Team member list (populated from real database records) -->
            <ul id="team-list" class="mt-6 divide-y divide-slate-200">
              <!-- Populated by script -->
            </ul>
          </div>
        </section>
<?php endif; ?>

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
    // Store management: real categories & team CRUD via PDO/POST (PRG + CSRF)
    (function () {
      var EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
      var ALLOWED_ROLES = ['attendant', 'manager'];
      var MIN_PASSWORD_LENGTH = 6;
      var DEBOUNCE_MS = 250;
      var DEFAULT_PROTECTION_HINT = 'Categorias com produtos vinculados não podem ser excluídas.';

      var ICON_ERROR = '<svg class="mt-0.5 size-5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>';
      var ICON_SUCCESS = '<svg class="mt-0.5 size-5 shrink-0 text-[#16A34A]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3.34a10 10 0 1 1-14.995 8.984L2 12l.005-.324A10 10 0 0 1 17 3.34m-1.293 5.953a1 1 0 0 0-1.32-.083l-.094.083L11 12.585l-1.293-1.292-.094-.083a1 1 0 0 0-1.403 1.403l.083.094 2 2 .094.083a1 1 0 0 0 1.226 0l.094-.083 4-4 .083-.094a1 1 0 0 0-.083-1.32"/></svg>';

      var ROLE_CONFIG = {
        owner: { label: 'Proprietário', badgeClass: 'bg-[#E0F4FC] text-[#0F172A]' },
        manager: {
          label: 'Gerente',
          badgeClass: 'bg-slate-100 text-[#0F172A]',
          summary: 'Gerente: acessa Dashboard, cadastra produtos e gerencia categorias.'
        },
        attendant: {
          label: 'Atendente',
          badgeClass: 'bg-slate-100 text-[#475569]',
          summary: 'Atendente: apenas registra entradas (+) e saídas (-) no Estoque.'
        }
      };

      // Real store categories & product counts loaded from MySQL (`categories` + `products`)
      var categories = <?= json_encode($storeCategories, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

      // Real store members loaded from MySQL (`users` table filtered by session store_id)
      var members = <?= json_encode($teamMembers, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
      var currentUserId = <?= (int) $user['user_id'] ?>;

      var categoryForm = document.getElementById('category-form');
      var categoryInput = document.getElementById('category-name');
      var categoryList = document.getElementById('category-list');
      var protectionHint = document.getElementById('category-protection-hint');
      var deleteCategoryForm = document.getElementById('delete-category-form');
      var deleteCategoryIdInput = document.getElementById('delete-category-id');

      var teamForm = document.getElementById('team-form');
      var teamFeedback = document.getElementById('team-feedback');
      var memberNameInput = document.getElementById('member-name');
      var memberEmailInput = document.getElementById('member-email');
      var memberPasswordInput = document.getElementById('member-password');
      var toggleMemberPasswordBtn = document.getElementById('toggle-member-password');
      var memberRoleSelect = document.getElementById('member-role');
      var memberRoleHelp = document.getElementById('member-role-help');
      var teamList = document.getElementById('team-list');
      var removeMemberForm = document.getElementById('remove-member-form');
      var removeMemberIdInput = document.getElementById('remove-member-id');

      var toastRegion = document.getElementById('toast-region');
      var toastTimer = null;
      var categoryDebounceTimer = null;
      var emailDebounceTimer = null;
      var isSubmittingCategory = false;

      // Tracks an active two-step inline confirmation: { type: 'category' | 'member', id: number }
      var pendingConfirm = null;

      function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
      }

      function normalizeCategoryName(text) {
        return text.trim().replace(/\s+/g, ' ');
      }

      function showToast(type, message) {
        if (toastTimer) window.clearTimeout(toastTimer);

        var isError = type === 'error';
        var boxClass = isError
          ? 'border-[#DC2626]/30 bg-[#FEE2E2] text-[#B91C1C]'
          : 'border-[#16A34A]/30 bg-[#DCFCE7] text-[#166534]';
        var icon = isError ? ICON_ERROR : ICON_SUCCESS;

        toastRegion.innerHTML =
          '<div class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border px-4 py-3 shadow-lg ' + boxClass + '">' +
            icon +
            '<p class="text-sm font-semibold">' + escapeHtml(message) + '</p>' +
          '</div>';

        toastTimer = window.setTimeout(function () {
          toastRegion.innerHTML = '';
        }, 3000);
      }

      function setFieldError(input, errorId, message) {
        var errorEl = document.getElementById(errorId);
        if (message) {
          input.setAttribute('aria-invalid', 'true');
          errorEl.textContent = message;
          errorEl.classList.remove('hidden');
        } else {
          input.removeAttribute('aria-invalid');
          errorEl.textContent = '';
          errorEl.classList.add('hidden');
        }
      }

      // ===================================================
      // TWO-STEP CONFIRMATION CANCEL (ESCAPE / OUTSIDE CLICK)
      // ===================================================
      function cancelPendingConfirm(restoreFocus) {
        if (!pendingConfirm) return;
        var prev = pendingConfirm;
        pendingConfirm = null;

        if (prev.type === 'category') {
          renderCategories();
          if (restoreFocus) {
            var catBtn = categoryList.querySelector('button[data-delete-category="' + prev.id + '"]');
            if (catBtn) catBtn.focus();
          }
        } else if (prev.type === 'member' && teamList) {
          renderTeam();
          if (restoreFocus) {
            var memberBtn = teamList.querySelector('button[data-remove-member="' + prev.id + '"]');
            if (memberBtn) memberBtn.focus();
          }
        }
      }

      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && pendingConfirm) {
          event.preventDefault();
          cancelPendingConfirm(true);
        }
      });

      document.addEventListener('click', function (event) {
        if (!pendingConfirm) return;
        if (event.target.closest('[data-confirm-row="true"]')) return;

        // Avoid stealing focus if the user explicitly clicked another interactive control
        var clickedInteractive = Boolean(event.target.closest('a, button, input, select, textarea, label'));
        cancelPendingConfirm(!clickedInteractive);
      });

      // ===================================================
      // CATEGORIES (OWNER & MANAGER — REAL DB)
      // ===================================================
      function categoryExists(normalizedName) {
        var lower = normalizedName.toLowerCase();
        return categories.some(function (cat) {
          return normalizeCategoryName(cat.name).toLowerCase() === lower;
        });
      }

      function validateCategoryName() {
        var normalized = normalizeCategoryName(categoryInput.value);
        if (!normalized) return 'Informe o nome da categoria.';
        if (normalized.length > 80) return 'O nome da categoria deve ter no máximo 80 caracteres.';
        if (categoryExists(normalized)) return 'Esta categoria já está cadastrada.';
        return '';
      }

      function setProtectionHint(cat) {
        if (!cat) {
          protectionHint.textContent = DEFAULT_PROTECTION_HINT;
          protectionHint.classList.remove('font-medium', 'text-[#92400E]');
          protectionHint.classList.add('text-[#64748B]');
          return;
        }
        var unit = cat.productCount === 1 ? 'produto vinculado' : 'produtos vinculados';
        protectionHint.textContent = cat.name + ' possui ' + cat.productCount + ' ' + unit + ' e não pode ser excluída.';
        protectionHint.classList.remove('text-[#64748B]');
        protectionHint.classList.add('font-medium', 'text-[#92400E]');
      }

      function renderCategories() {
        if (!categories.length) {
          categoryList.innerHTML =
            '<li class="py-4 text-center text-sm text-[#64748B]">' +
              'Nenhuma categoria cadastrada na loja ainda.' +
            '</li>';
          return;
        }

        categoryList.innerHTML = categories.map(function (cat) {
          var safeName = escapeHtml(cat.name);
          var isConfirming = pendingConfirm && pendingConfirm.type === 'category' && pendingConfirm.id === cat.id;

          var linkedBadge = cat.hasProducts
            ? '<span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-[#64748B]">' +
                cat.productCount + ' ' + (cat.productCount === 1 ? 'produto' : 'produtos') +
              '</span>'
            : '';

          var actionHtml;
          if (isConfirming) {
            actionHtml =
              '<div class="flex items-center gap-1.5">' +
                '<button type="button" data-confirm-delete-category="' + cat.id + '"' +
                  ' aria-label="Confirmar exclusão da categoria ' + safeName + '"' +
                  ' class="inline-flex min-h-11 items-center rounded-lg bg-[#DC2626] px-3 text-xs font-semibold text-white transition-colors hover:bg-[#B91C1C] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2 cursor-pointer">' +
                  'Confirmar' +
                '</button>' +
                '<button type="button" data-cancel-confirm' +
                  ' aria-label="Cancelar exclusão da categoria ' + safeName + '"' +
                  ' class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-[#0F172A] transition-colors hover:bg-slate-50 outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">' +
                  'Cancelar' +
                '</button>' +
              '</div>';
          } else if (cat.hasProducts) {
            actionHtml =
              '<button type="button" data-delete-category="' + cat.id + '" data-protected-category="true" aria-disabled="true"' +
                ' aria-label="Excluir categoria ' + safeName + ' (protegida: possui produtos vinculados)"' +
                ' class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-[#B91C1C] opacity-50 transition-colors hover:bg-slate-100 outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-not-allowed">' +
                'Excluir' +
              '</button>';
          } else {
            actionHtml =
              '<button type="button" data-delete-category="' + cat.id + '"' +
                ' aria-label="Excluir categoria ' + safeName + '"' +
                ' class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-[#B91C1C] transition-colors hover:bg-[#FEE2E2] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">' +
                'Excluir' +
              '</button>';
          }

          return (
            '<li' + (isConfirming ? ' data-confirm-row="true"' : '') + ' class="flex flex-wrap items-center justify-between gap-2 py-2.5">' +
              '<div class="flex flex-wrap items-center gap-2">' +
                '<span class="text-base font-medium text-[#0F172A]">' + safeName + '</span>' +
                linkedBadge +
              '</div>' +
              actionHtml +
            '</li>'
          );
        }).join('');
      }

      // 1. Blur validation on #category-name
      categoryInput.addEventListener('blur', function () {
        if (categoryDebounceTimer) window.clearTimeout(categoryDebounceTimer);
        categoryInput.value = normalizeCategoryName(categoryInput.value);
        setFieldError(categoryInput, 'category-name-error', validateCategoryName());
      });

      // 2. Proactive debounced duplicate check on #category-name
      categoryInput.addEventListener('input', function () {
        if (categoryDebounceTimer) window.clearTimeout(categoryDebounceTimer);

        if (categoryInput.hasAttribute('aria-invalid') && !validateCategoryName()) {
          setFieldError(categoryInput, 'category-name-error', '');
        }

        categoryDebounceTimer = window.setTimeout(function () {
          var normalized = normalizeCategoryName(categoryInput.value);
          if (normalized && categoryExists(normalized)) {
            setFieldError(categoryInput, 'category-name-error', 'Esta categoria já está cadastrada.');
          } else if (categoryInput.hasAttribute('aria-invalid')) {
            setFieldError(categoryInput, 'category-name-error', validateCategoryName());
          }
        }, DEBOUNCE_MS);
      });

      // 5. Submit with internal whitespace normalization -> submits real POST to PHP
      categoryForm.addEventListener('submit', function (event) {
        if (isSubmittingCategory) {
          event.preventDefault();
          return;
        }
        if (categoryDebounceTimer) window.clearTimeout(categoryDebounceTimer);

        var normalized = normalizeCategoryName(categoryInput.value);
        categoryInput.value = normalized;
        var error = validateCategoryName();

        if (error) {
          event.preventDefault();
          setFieldError(categoryInput, 'category-name-error', error);
          if (error.indexOf('já está cadastrada') !== -1) {
            showToast('error', error);
          }
          categoryInput.focus();
          return;
        }

        isSubmittingCategory = true;
        cancelPendingConfirm(false);
        setFieldError(categoryInput, 'category-name-error', '');
      });

      // 7. Hover / focus protection hint for categories with linked products
      function handleProtectedEnter(event) {
        var button = event.target.closest('button[data-protected-category="true"]');
        if (!button) return;
        var id = Number(button.getAttribute('data-delete-category'));
        var cat = categories.find(function (item) { return item.id === id; });
        if (cat) setProtectionHint(cat);
      }

      function handleProtectedLeave(event) {
        if (event.target.closest('button[data-protected-category="true"]')) {
          setProtectionHint(null);
        }
      }

      categoryList.addEventListener('mouseover', handleProtectedEnter);
      categoryList.addEventListener('mouseout', handleProtectedLeave);
      categoryList.addEventListener('focusin', handleProtectedEnter);
      categoryList.addEventListener('focusout', handleProtectedLeave);

      // 6 & 7. Two-step category deletion -> submits real POST form with CSRF to PHP
      categoryList.addEventListener('click', function (event) {
        if (event.target.closest('[data-cancel-confirm]')) {
          event.stopPropagation();
          cancelPendingConfirm(true);
          return;
        }

        var confirmBtn = event.target.closest('button[data-confirm-delete-category]');
        if (confirmBtn) {
          event.stopPropagation();
          var confirmId = Number(confirmBtn.getAttribute('data-confirm-delete-category'));
          var targetCat = categories.find(function (item) { return item.id === confirmId; });
          if (!targetCat || targetCat.hasProducts) return;

          deleteCategoryIdInput.value = String(confirmId);
          deleteCategoryForm.submit();
          return;
        }

        var deleteBtn = event.target.closest('button[data-delete-category]');
        if (!deleteBtn) return;

        var id = Number(deleteBtn.getAttribute('data-delete-category'));
        var cat = categories.find(function (item) { return item.id === id; });
        if (!cat) return;

        if (cat.hasProducts) {
          setProtectionHint(cat);
          showToast('error', 'Não é possível excluir uma categoria que possui produtos.');
          return;
        }

        event.stopPropagation();
        // Switch any previous confirmation off and open two-step confirmation for this row
        var prevType = pendingConfirm ? pendingConfirm.type : null;
        pendingConfirm = { type: 'category', id: id };
        if (prevType === 'member' && teamList) renderTeam();
        renderCategories();

        var newConfirmBtn = categoryList.querySelector('button[data-confirm-delete-category="' + id + '"]');
        if (newConfirmBtn) newConfirmBtn.focus();
      });

      // ===================================================
      // TEAM MEMBERS (OWNER ONLY — REAL DB)
      // ===================================================
      function renderTeam() {
        if (!teamList) return;

        teamList.innerHTML = members.map(function (member) {
          var safeName = escapeHtml(member.name);
          var safeEmail = escapeHtml(member.email);
          var roleCfg = ROLE_CONFIG[member.role] || ROLE_CONFIG.attendant;
          var isConfirming = pendingConfirm && pendingConfirm.type === 'member' && pendingConfirm.id === member.id;
          var canRemove = member.role !== 'owner' && member.id !== currentUserId;

          var actionHtml = '';
          if (canRemove) {
            if (isConfirming) {
              actionHtml =
                '<div class="flex items-center gap-1.5">' +
                  '<button type="button" data-confirm-remove-member="' + member.id + '"' +
                    ' aria-label="Confirmar remoção do membro ' + safeName + '"' +
                    ' class="inline-flex min-h-11 items-center rounded-lg bg-[#DC2626] px-3 text-xs font-semibold text-white transition-colors hover:bg-[#B91C1C] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2 cursor-pointer">' +
                    'Confirmar' +
                  '</button>' +
                  '<button type="button" data-cancel-confirm' +
                    ' aria-label="Cancelar remoção do membro ' + safeName + '"' +
                    ' class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-[#0F172A] transition-colors hover:bg-slate-50 outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">' +
                    'Cancelar' +
                  '</button>' +
                '</div>';
            } else {
              actionHtml =
                '<button type="button" data-remove-member="' + member.id + '"' +
                  ' aria-label="Remover membro ' + safeName + '"' +
                  ' class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-[#B91C1C] transition-colors hover:bg-[#FEE2E2] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">' +
                  'Remover' +
                '</button>';
            }
          }

          return (
            '<li' + (isConfirming ? ' data-confirm-row="true"' : '') + ' class="flex flex-wrap items-center justify-between gap-2 py-3">' +
              '<div class="min-w-0">' +
                '<p class="text-base font-semibold text-[#0F172A]">' + safeName + '</p>' +
                '<p class="truncate text-sm text-[#64748B]">' + safeEmail + '</p>' +
              '</div>' +
              '<div class="flex flex-wrap items-center gap-2">' +
                '<span class="badge h-auto rounded-md border-0 px-2.5 py-1 text-xs font-semibold ' + roleCfg.badgeClass + '">' +
                  escapeHtml(roleCfg.label) +
                '</span>' +
                actionHtml +
              '</div>' +
            '</li>'
          );
        }).join('');
      }

      if (teamForm && teamList) {
        function showTeamError(message) {
          teamFeedback.innerHTML =
            '<div class="flex items-start gap-3 rounded-lg border border-[#DC2626]/30 bg-[#FEE2E2] px-4 py-3 text-sm font-medium text-[#B91C1C]">' +
              ICON_ERROR + '<p>' + escapeHtml(message) + '</p>' +
            '</div>';
        }

        function clearTeamError() {
          teamFeedback.innerHTML = '';
        }

        function emailExists(email) {
          var lower = email.trim().toLowerCase();
          return members.some(function (member) {
            return member.email.toLowerCase() === lower;
          });
        }

        function validateMemberName() {
          return memberNameInput.value.trim() ? '' : 'Informe o nome do usuário.';
        }

        function validateMemberEmail() {
          var value = memberEmailInput.value.trim();
          if (!value) return 'Informe o e-mail do usuário.';
          if (!EMAIL_PATTERN.test(value)) return 'Informe um e-mail válido.';
          if (emailExists(value)) return 'Este e-mail já está em uso.';
          return '';
        }

        function validateMemberPassword() {
          var value = memberPasswordInput.value;
          if (!value) return 'Informe uma senha provisória.';
          if (value.length < MIN_PASSWORD_LENGTH) {
            return 'A senha provisória deve ter pelo menos ' + MIN_PASSWORD_LENGTH + ' caracteres.';
          }
          return '';
        }

        function validateMemberRole() {
          return ALLOWED_ROLES.indexOf(memberRoleSelect.value) !== -1
            ? ''
            : 'Selecione um nível de acesso válido (Atendente ou Gerente).';
        }

        function clearTeamErrorIfValid() {
          if (teamFeedback.innerHTML && !validateMemberEmail()) {
            clearTeamError();
          }
        }

        // 3. Password visibility toggle
        function setMemberPasswordVisibility(show) {
          memberPasswordInput.type = show ? 'text' : 'password';
          toggleMemberPasswordBtn.setAttribute('aria-pressed', String(show));
          toggleMemberPasswordBtn.setAttribute('aria-label', show ? 'Ocultar senha provisória' : 'Mostrar senha provisória');
          toggleMemberPasswordBtn.querySelector('[data-icon="show"]').classList.toggle('hidden', show);
          toggleMemberPasswordBtn.querySelector('[data-icon="hide"]').classList.toggle('hidden', !show);
        }

        toggleMemberPasswordBtn.addEventListener('click', function () {
          setMemberPasswordVisibility(memberPasswordInput.type === 'password');
        });

        // 4. Dynamic permissions summary on #member-role change
        function updateRoleSummary() {
          var cfg = ROLE_CONFIG[memberRoleSelect.value];
          memberRoleHelp.textContent = cfg && cfg.summary ? cfg.summary : '';
        }

        memberRoleSelect.addEventListener('change', function () {
          updateRoleSummary();
          setFieldError(memberRoleSelect, 'member-role-error', validateMemberRole());
        });

        // 1. Blur validation on team fields (with .trim())
        memberNameInput.addEventListener('blur', function () {
          memberNameInput.value = memberNameInput.value.trim();
          setFieldError(memberNameInput, 'member-name-error', validateMemberName());
        });

        memberEmailInput.addEventListener('blur', function () {
          if (emailDebounceTimer) window.clearTimeout(emailDebounceTimer);
          memberEmailInput.value = memberEmailInput.value.trim();
          var err = validateMemberEmail();
          setFieldError(memberEmailInput, 'member-email-error', err);
          if (err === 'Este e-mail já está em uso.') {
            showTeamError(err);
          } else {
            clearTeamErrorIfValid();
          }
        });

        memberPasswordInput.addEventListener('blur', function () {
          setFieldError(memberPasswordInput, 'member-password-error', validateMemberPassword());
        });

        // 2 & 3. Real-time input handlers (debounced duplicate email + min 6 chars password)
        memberNameInput.addEventListener('input', function () {
          if (memberNameInput.hasAttribute('aria-invalid') && !validateMemberName()) {
            setFieldError(memberNameInput, 'member-name-error', '');
          }
        });

        memberEmailInput.addEventListener('input', function () {
          if (emailDebounceTimer) window.clearTimeout(emailDebounceTimer);

          if (memberEmailInput.hasAttribute('aria-invalid') && !validateMemberEmail()) {
            setFieldError(memberEmailInput, 'member-email-error', '');
            clearTeamErrorIfValid();
          }

          emailDebounceTimer = window.setTimeout(function () {
            var raw = memberEmailInput.value.trim();
            if (raw && emailExists(raw)) {
              var dupMsg = 'Este e-mail já está em uso.';
              setFieldError(memberEmailInput, 'member-email-error', dupMsg);
              showTeamError(dupMsg);
            } else {
              if (memberEmailInput.hasAttribute('aria-invalid')) {
                setFieldError(memberEmailInput, 'member-email-error', validateMemberEmail());
              }
              clearTeamErrorIfValid();
            }
          }, DEBOUNCE_MS);
        });

        memberPasswordInput.addEventListener('input', function () {
          var value = memberPasswordInput.value;
          if (value.length > 0 && value.length < MIN_PASSWORD_LENGTH) {
            setFieldError(memberPasswordInput, 'member-password-error', validateMemberPassword());
          } else if (value.length >= MIN_PASSWORD_LENGTH) {
            setFieldError(memberPasswordInput, 'member-password-error', '');
          } else if (memberPasswordInput.hasAttribute('aria-invalid')) {
            setFieldError(memberPasswordInput, 'member-password-error', validateMemberPassword());
          }
        });

        // 5. Reinforced team submit: validates client-side and submits real POST to PHP
        teamForm.addEventListener('submit', function (event) {
          if (emailDebounceTimer) window.clearTimeout(emailDebounceTimer);
          clearTeamError();

          memberNameInput.value = memberNameInput.value.trim();
          memberEmailInput.value = memberEmailInput.value.trim();

          var nameError = validateMemberName();
          var emailError = validateMemberEmail();
          var passwordError = validateMemberPassword();
          var roleError = validateMemberRole();

          setFieldError(memberNameInput, 'member-name-error', nameError);
          setFieldError(memberEmailInput, 'member-email-error', emailError);
          setFieldError(memberPasswordInput, 'member-password-error', passwordError);
          setFieldError(memberRoleSelect, 'member-role-error', roleError);

          if (emailError === 'Este e-mail já está em uso.') {
            showTeamError(emailError);
            showToast('error', emailError);
          }

          if (nameError || emailError || passwordError || roleError) {
            event.preventDefault();
            if (nameError) memberNameInput.focus();
            else if (emailError) memberEmailInput.focus();
            else if (passwordError) memberPasswordInput.focus();
            else memberRoleSelect.focus();
            return;
          }

          cancelPendingConfirm(false);
          setMemberPasswordVisibility(false);
        });

        // 6 & 7. Two-step member removal -> submits real POST form with CSRF to PHP
        teamList.addEventListener('click', function (event) {
          if (event.target.closest('[data-cancel-confirm]')) {
            event.stopPropagation();
            cancelPendingConfirm(true);
            return;
          }

          var confirmBtn = event.target.closest('button[data-confirm-remove-member]');
          if (confirmBtn) {
            event.stopPropagation();
            var confirmId = Number(confirmBtn.getAttribute('data-confirm-remove-member'));
            var member = members.find(function (item) { return item.id === confirmId; });
            if (!member || member.role === 'owner' || member.id === currentUserId) return;

            removeMemberIdInput.value = String(confirmId);
            removeMemberForm.submit();
            return;
          }

          var removeBtn = event.target.closest('button[data-remove-member]');
          if (!removeBtn) return;

          var id = Number(removeBtn.getAttribute('data-remove-member'));
          var member = members.find(function (item) { return item.id === id; });
          if (!member || member.role === 'owner' || member.id === currentUserId) return;

          event.stopPropagation();
          var prevType = pendingConfirm ? pendingConfirm.type : null;
          pendingConfirm = { type: 'member', id: id };
          if (prevType === 'category') renderCategories();
          renderTeam();

          var newConfirmBtn = teamList.querySelector('button[data-confirm-remove-member="' + id + '"]');
          if (newConfirmBtn) newConfirmBtn.focus();
        });

        updateRoleSummary();
        renderTeam();
      }

      // Initial render for categories
      renderCategories();
    })();
  </script>
</body>
</html>
