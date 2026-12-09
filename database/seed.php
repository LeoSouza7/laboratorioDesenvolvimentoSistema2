<?php
/**
 * KLOP — Idempotent database seed.
 *
 * Usage (XAMPP):
 *   CLI:     C:\xampp\php\php.exe database\seed.php
 *   Browser: http://localhost/LABORATORIO/database/seed.php  (localhost only)
 *
 * 1. Creates the `controle` database and runs schema.sql (IF NOT EXISTS).
 * 2. Creates the default store "Mercearia São José".
 * 3. Creates the mandatory owner account admin@controle.com.br / Contr013.
 * 4. Creates the default product categories of the store.
 * 5. Seeds initial sample products and current-month stock movements ONLY if
 *    the default store has zero products (100% idempotent).
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

const SEED_STORE_NAME     = 'Mercearia São José';
const SEED_OWNER_NAME     = 'Administrador';
const SEED_OWNER_EMAIL    = 'admin@controle.com.br';
const SEED_OWNER_PASSWORD = 'Contr013';
const SEED_CATEGORIES     = ['Mercearia', 'Bebidas', 'Limpeza', 'Higiene', 'Hortifruti'];

/**
 * Sample catalog seeded once when the default store has no products yet.
 * Note: "Hortifruti" is intentionally left with 0 products so category deletion
 * can be tested alongside protected categories (ON DELETE RESTRICT).
 */
const SEED_PRODUCTS = [
    // Out of stock (0) — Semáforo: Zerado (excluded from Top 5 Parados)
    ['name' => 'Azeite Extra Virgem — 500ml',          'category' => 'Mercearia', 'quantity' => 0,  'out' => [],          'in' => []],
    ['name' => 'Fermento Químico — 100g',              'category' => 'Mercearia', 'quantity' => 0,  'out' => [2],         'in' => []],
    ['name' => 'Sabão em Barra Neutro — 5 un',         'category' => 'Limpeza',   'quantity' => 0,  'out' => [1],         'in' => []],

    // Low stock (1..5) — Semáforo: Estoque Baixo
    ['name' => 'Leite Integral UHT — 1L',              'category' => 'Bebidas',   'quantity' => 2,  'out' => [6, 4, 2],   'in' => []],
    ['name' => 'Papel Higiênico Folha Dupla — 4 rolos','category' => 'Higiene',   'quantity' => 3,  'out' => [],          'in' => []],
    ['name' => 'Café Torrado e Moído — 500g',          'category' => 'Mercearia', 'quantity' => 4,  'out' => [5, 4],      'in' => []],
    ['name' => 'Detergente Líquido Neutro — 500ml',    'category' => 'Limpeza',   'quantity' => 5,  'out' => [2, 1],      'in' => []],

    // Normal stock (> 5) — Semáforo: Estoque Normal
    ['name' => 'Arroz Tipo 1 — 5kg',                   'category' => 'Mercearia', 'quantity' => 28, 'out' => [10, 8, 6],  'in' => [12]],
    ['name' => 'Feijão Carioca — 1kg',                 'category' => 'Mercearia', 'quantity' => 19, 'out' => [9, 6, 4],   'in' => [10]],
    ['name' => 'Óleo de Soja — 900ml',                 'category' => 'Mercearia', 'quantity' => 15, 'out' => [7, 5, 3],   'in' => []],
    ['name' => 'Açúcar Refinado — 1kg',                'category' => 'Mercearia', 'quantity' => 12, 'out' => [3, 2],      'in' => []],
    ['name' => 'Gelatina Sabor Uva — 20g',             'category' => 'Mercearia', 'quantity' => 14, 'out' => [1],         'in' => []],
    ['name' => 'Milho Verde em Lata — 200g',           'category' => 'Mercearia', 'quantity' => 11, 'out' => [1],         'in' => []],
    ['name' => 'Palmito em Conserva — 300g',           'category' => 'Mercearia', 'quantity' => 8,  'out' => [],          'in' => []],
];

$isCli = PHP_SAPI === 'cli';

// Browser access is restricted to the local machine
if (!$isCli) {
    $remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!in_array($remoteAddress, ['127.0.0.1', '::1'], true)) {
        http_response_code(403);
        exit('Acesso negado.');
    }
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Seed | KLOP</title></head>'
       . '<body style="font-family:system-ui,sans-serif;background:#E9F1FA;color:#0F172A;padding:2rem">'
       . '<h1 style="font-size:1.5rem">KLOP — Seed do banco <code>controle</code></h1><ul>';
}

function seed_log(string $message): void
{
    global $isCli;
    echo $isCli
        ? '- ' . $message . PHP_EOL
        : '<li>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</li>';
}

/**
 * Splits schema.sql into single statements (ignores "--" comment lines).
 */
function split_sql_statements(string $sql): array
{
    $lines = preg_split('/\R/', $sql) ?: [];
    $lines = array_filter($lines, static fn (string $line): bool => !str_starts_with(ltrim($line), '--'));
    $statements = preg_split('/;\s*(?:\R|$)/', implode("\n", $lines)) ?: [];

    return array_values(array_filter(array_map('trim', $statements), static fn (string $s): bool => $s !== ''));
}

try {
    // 1. Connect to the server (without database) and run the schema
    $serverDsn = sprintf('mysql:host=%s;port=%d;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
    $pdo = new PDO($serverDsn, DB_USER, DB_PASS, db_options());

    $schemaPath = __DIR__ . '/schema.sql';
    $schemaSql = file_get_contents($schemaPath);
    if ($schemaSql === false) {
        throw new RuntimeException('Não foi possível ler database/schema.sql.');
    }

    foreach (split_sql_statements($schemaSql) as $statement) {
        $pdo->exec($statement);
    }
    $pdo->exec('USE `' . DB_NAME . '`');
    seed_log('Banco "' . DB_NAME . '" e tabelas verificados/criados com sucesso.');

    $pdo->beginTransaction();

    // 2. Default store
    $storeStmt = $pdo->prepare('SELECT id FROM stores WHERE name = :name ORDER BY id LIMIT 1');
    $storeStmt->execute([':name' => SEED_STORE_NAME]);
    $storeId = $storeStmt->fetchColumn();

    if ($storeId === false) {
        $pdo->prepare('INSERT INTO stores (name) VALUES (:name)')->execute([':name' => SEED_STORE_NAME]);
        $storeId = (int) $pdo->lastInsertId();
        seed_log('Loja "' . SEED_STORE_NAME . '" criada (id ' . $storeId . ').');
    } else {
        $storeId = (int) $storeId;
        seed_log('Loja "' . SEED_STORE_NAME . '" já existia (id ' . $storeId . ').');
    }

    // 3. Mandatory owner account
    $userStmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = :email LIMIT 1');
    $userStmt->execute([':email' => SEED_OWNER_EMAIL]);
    $owner = $userStmt->fetch();

    if ($owner === false) {
        $pdo->prepare(
            'INSERT INTO users (store_id, name, email, password_hash, role)
             VALUES (:store_id, :name, :email, :password_hash, :role)'
        )->execute([
            ':store_id'      => $storeId,
            ':name'          => SEED_OWNER_NAME,
            ':email'         => SEED_OWNER_EMAIL,
            ':password_hash' => password_hash(SEED_OWNER_PASSWORD, PASSWORD_DEFAULT),
            ':role'          => 'owner',
        ]);
        $ownerId = (int) $pdo->lastInsertId();
        seed_log('Usuário owner "' . SEED_OWNER_EMAIL . '" criado.');
    } else {
        $ownerId = (int) $owner['id'];
        // Keep the activity credentials working: restore owner role/store and the default password if changed
        $pdo->prepare('UPDATE users SET store_id = :store_id, role = :role WHERE id = :id')
            ->execute([':store_id' => $storeId, ':role' => 'owner', ':id' => $owner['id']]);

        if (!password_verify(SEED_OWNER_PASSWORD, $owner['password_hash'])) {
            $pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id')
                ->execute([
                    ':password_hash' => password_hash(SEED_OWNER_PASSWORD, PASSWORD_DEFAULT),
                    ':id'            => $owner['id'],
                ]);
            seed_log('Usuário owner "' . SEED_OWNER_EMAIL . '" já existia — senha padrão restaurada.');
        } else {
            seed_log('Usuário owner "' . SEED_OWNER_EMAIL . '" já existia (nada a alterar).');
        }
    }

    // 4. Default categories (unique index (store_id, name) avoids duplicates)
    $categoryStmt = $pdo->prepare('INSERT IGNORE INTO categories (store_id, name) VALUES (:store_id, :name)');
    $createdCategories = 0;
    foreach (SEED_CATEGORIES as $categoryName) {
        $categoryStmt->execute([':store_id' => $storeId, ':name' => $categoryName]);
        $createdCategories += $categoryStmt->rowCount();
    }
    seed_log('Categorias padrão verificadas (' . $createdCategories . ' novas).');

    // 5. Sample products and current-month movements (only when store catalog is empty)
    $productCountStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE store_id = :store_id');
    $productCountStmt->execute([':store_id' => $storeId]);
    $existingProducts = (int) $productCountStmt->fetchColumn();

    if ($existingProducts === 0) {
        $catMapStmt = $pdo->prepare('SELECT name, id FROM categories WHERE store_id = :store_id');
        $catMapStmt->execute([':store_id' => $storeId]);
        $categoryMap = $catMapStmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $insertProductStmt = $pdo->prepare(
            'INSERT INTO products (store_id, category_id, name, quantity)
             VALUES (:store_id, :category_id, :name, :quantity)'
        );
        $insertMovementStmt = $pdo->prepare(
            'INSERT INTO stock_movements (store_id, product_id, user_id, type, quantity)
             VALUES (:store_id, :product_id, :user_id, :type, :quantity)'
        );

        $createdProducts  = 0;
        $createdMovements = 0;

        foreach (SEED_PRODUCTS as $sample) {
            $categoryId = $categoryMap[$sample['category']] ?? null;
            if ($categoryId === null) {
                continue;
            }

            $insertProductStmt->execute([
                ':store_id'    => $storeId,
                ':category_id' => (int) $categoryId,
                ':name'        => $sample['name'],
                ':quantity'    => $sample['quantity'],
            ]);
            $productId = (int) $pdo->lastInsertId();
            $createdProducts++;

            foreach ($sample['in'] as $inQty) {
                $insertMovementStmt->execute([
                    ':store_id'   => $storeId,
                    ':product_id' => $productId,
                    ':user_id'    => $ownerId,
                    ':type'       => 'in',
                    ':quantity'   => $inQty,
                ]);
                $createdMovements++;
            }

            foreach ($sample['out'] as $outQty) {
                $insertMovementStmt->execute([
                    ':store_id'   => $storeId,
                    ':product_id' => $productId,
                    ':user_id'    => $ownerId,
                    ':type'       => 'out',
                    ':quantity'   => $outQty,
                ]);
                $createdMovements++;
            }
        }

        seed_log(
            'Catálogo inicial populado: ' . $createdProducts . ' produtos e '
            . $createdMovements . ' movimentações de exemplo no mês atual.'
        );
    } else {
        seed_log('Catálogo da loja já possui ' . $existingProducts . ' produto(s) — exemplo inicial ignorado.');
    }

    $pdo->commit();

    seed_log('Seed concluído! Acesse login.php com ' . SEED_OWNER_EMAIL . ' / ' . SEED_OWNER_PASSWORD . '.');
    $exitCode = 0;
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    seed_log('ERRO: ' . $exception->getMessage());
    $exitCode = 1;
}

if (!$isCli) {
    echo '</ul><p><a href="../login.php">Ir para o login</a></p></body></html>';
}

exit($exitCode);
