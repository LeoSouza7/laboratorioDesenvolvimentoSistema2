<?php
/**
 * KLOP — Secure JSON endpoint for quick stock movements (+1 / -1) and immediate Undo.
 *
 * Actions (POST + CSRF + authenticated session):
 *   - in:   increments product quantity by 1 and logs stock_movements (type = 'in').
 *   - out:  atomically decrements product quantity by 1 (never < 0) and logs stock_movements (type = 'out').
 *   - undo: atomically deletes the original stock_movements row and reverts products.quantity.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function json_response(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function stock_status_for_quantity(int $quantity): string
{
    if ($quantity <= 0) {
        return 'out';
    }
    if ($quantity <= 5) {
        return 'low';
    }

    return 'normal';
}

if (!is_post()) {
    json_response(405, ['ok' => false, 'error' => 'Método não permitido.']);
}

// Authenticate for JSON clients (never emit an HTML redirect)
if (!is_authenticated()) {
    json_response(401, ['ok' => false, 'error' => 'Sessão expirada. Faça login novamente.']);
}

$lastActivity = (int) ($_SESSION['last_activity'] ?? 0);
if ($lastActivity > 0 && (time() - $lastActivity) > SESSION_IDLE_TIMEOUT) {
    logout_user();
    json_response(401, ['ok' => false, 'error' => 'Sua sessão expirou por inatividade. Entre novamente.']);
}

$pdo = db();

$userStmt = $pdo->prepare(
    'SELECT u.id, u.name, u.email, u.role, u.store_id, s.name AS store_name
       FROM users u
       INNER JOIN stores s ON s.id = u.store_id
      WHERE u.id = :id
      LIMIT 1'
);
$userStmt->execute([':id' => (int) $_SESSION['user_id']]);
$userRow = $userStmt->fetch();

if ($userRow === false) {
    logout_user();
    json_response(401, ['ok' => false, 'error' => 'Seu acesso foi removido. Fale com o proprietário da loja.']);
}

store_user_in_session($userRow);
$_SESSION['last_activity'] = time();
$user = current_user();

// Parse JSON body (falling back to $_POST)
$rawBody = file_get_contents('php://input');
$payload = [];
if (is_string($rawBody) && trim($rawBody) !== '') {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $payload = $decoded;
    }
}
if (!$payload && !empty($_POST)) {
    $payload = $_POST;
}

// Verify CSRF token (header or body)
$sentToken = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['_csrf_token'] ?? ''));
$storedToken = (string) ($_SESSION['_csrf_token'] ?? '');
if ($sentToken === '' || $storedToken === '' || !hash_equals($storedToken, $sentToken)) {
    json_response(403, ['ok' => false, 'error' => 'Token de segurança inválido. Recarregue a página e tente novamente.']);
}

$action  = (string) ($payload['action'] ?? '');
$storeId = $user['store_id'];
$userId  = $user['user_id'];

// =====================================================================
// ACTION: IN (+1) OR OUT (-1)
// =====================================================================
if ($action === 'in' || $action === 'out') {
    $productId = (int) ($payload['product_id'] ?? 0);
    if ($productId <= 0) {
        json_response(422, ['ok' => false, 'error' => 'Produto inválido.']);
    }

    try {
        $pdo->beginTransaction();

        $lockStmt = $pdo->prepare(
            'SELECT id, name, quantity
               FROM products
              WHERE id = :id AND store_id = :store_id
              FOR UPDATE'
        );
        $lockStmt->execute([
            ':id'       => $productId,
            ':store_id' => $storeId,
        ]);
        $product = $lockStmt->fetch();

        if ($product === false) {
            $pdo->rollBack();
            json_response(404, ['ok' => false, 'error' => 'Produto não encontrado nesta loja.']);
        }

        $previousQuantity = (int) $product['quantity'];

        if ($action === 'out') {
            if ($previousQuantity < 1) {
                $pdo->rollBack();
                json_response(409, [
                    'ok'       => false,
                    'error'    => 'Estoque zerado. Não é possível registrar saída.',
                    'quantity' => $previousQuantity,
                    'status'   => stock_status_for_quantity($previousQuantity),
                ]);
            }

            $updateStmt = $pdo->prepare(
                'UPDATE products
                    SET quantity = quantity - 1
                  WHERE id = :id AND store_id = :store_id AND quantity >= 1'
            );
            $updateStmt->execute([
                ':id'       => $productId,
                ':store_id' => $storeId,
            ]);

            if ($updateStmt->rowCount() !== 1) {
                $pdo->rollBack();
                json_response(409, [
                    'ok'       => false,
                    'error'    => 'Não foi possível registrar a saída porque o estoque já está zerado.',
                    'quantity' => 0,
                    'status'   => 'out',
                ]);
            }

            $newQuantity = $previousQuantity - 1;
        } else {
            $updateStmt = $pdo->prepare(
                'UPDATE products
                    SET quantity = quantity + 1
                  WHERE id = :id AND store_id = :store_id'
            );
            $updateStmt->execute([
                ':id'       => $productId,
                ':store_id' => $storeId,
            ]);
            $newQuantity = $previousQuantity + 1;
        }

        $insertMoveStmt = $pdo->prepare(
            'INSERT INTO stock_movements (store_id, product_id, user_id, type, quantity)
             VALUES (:store_id, :product_id, :user_id, :type, 1)'
        );
        $insertMoveStmt->execute([
            ':store_id'   => $storeId,
            ':product_id' => $productId,
            ':user_id'    => $userId,
            ':type'       => $action,
        ]);

        $movementId = (int) $pdo->lastInsertId();
        $pdo->commit();

        json_response(200, [
            'ok'                => true,
            'movement_id'       => $movementId,
            'product_id'        => $productId,
            'previous_quantity' => $previousQuantity,
            'quantity'          => $newQuantity,
            'status'            => stock_status_for_quantity($newQuantity),
        ]);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[KLOP] Stock movement failed: ' . $exception->getMessage());
        json_response(500, ['ok' => false, 'error' => 'Erro ao registrar movimentação. Tente novamente.']);
    }
}

// =====================================================================
// ACTION: UNDO (DELETE original movement + revert product balance)
// =====================================================================
if ($action === 'undo') {
    $movementId = (int) ($payload['movement_id'] ?? 0);
    if ($movementId <= 0) {
        json_response(422, ['ok' => false, 'error' => 'Movimentação inválida para desfazer.']);
    }

    try {
        $pdo->beginTransaction();

        $moveStmt = $pdo->prepare(
            'SELECT id, product_id, type, quantity
               FROM stock_movements
              WHERE id = :id AND store_id = :store_id
              FOR UPDATE'
        );
        $moveStmt->execute([
            ':id'       => $movementId,
            ':store_id' => $storeId,
        ]);
        $movement = $moveStmt->fetch();

        if ($movement === false) {
            $pdo->rollBack();
            json_response(404, ['ok' => false, 'error' => 'Movimentação não encontrada ou já desfeita.']);
        }

        $productId = (int) $movement['product_id'];
        $moveType  = (string) $movement['type'];
        $moveQty   = (int) $movement['quantity'];

        $prodStmt = $pdo->prepare(
            'SELECT id, quantity
               FROM products
              WHERE id = :id AND store_id = :store_id
              FOR UPDATE'
        );
        $prodStmt->execute([
            ':id'       => $productId,
            ':store_id' => $storeId,
        ]);
        $product = $prodStmt->fetch();

        if ($product === false) {
            $pdo->rollBack();
            json_response(404, ['ok' => false, 'error' => 'Produto associado não encontrado.']);
        }

        $currentQuantity = (int) $product['quantity'];

        if ($moveType === 'out') {
            $pdo->prepare(
                'UPDATE products
                    SET quantity = quantity + :qty
                  WHERE id = :id AND store_id = :store_id'
            )->execute([
                ':qty'      => $moveQty,
                ':id'       => $productId,
                ':store_id' => $storeId,
            ]);
            $restoredQuantity = $currentQuantity + $moveQty;
        } else {
            if ($currentQuantity < $moveQty) {
                $pdo->rollBack();
                json_response(409, [
                    'ok'       => false,
                    'error'    => 'Não é possível desfazer esta entrada porque o saldo atual ficaria negativo.',
                    'quantity' => $currentQuantity,
                    'status'   => stock_status_for_quantity($currentQuantity),
                ]);
            }

            $revertStmt = $pdo->prepare(
                'UPDATE products
                    SET quantity = quantity - :qty
                  WHERE id = :id AND store_id = :store_id AND quantity >= :qty_check'
            );
            $revertStmt->execute([
                ':qty'       => $moveQty,
                ':id'        => $productId,
                ':store_id'  => $storeId,
                ':qty_check' => $moveQty,
            ]);

            if ($revertStmt->rowCount() !== 1) {
                $pdo->rollBack();
                json_response(409, [
                    'ok'       => false,
                    'error'    => 'Não foi possível desfazer a entrada. Saldo insuficiente.',
                    'quantity' => $currentQuantity,
                    'status'   => stock_status_for_quantity($currentQuantity),
                ]);
            }

            $restoredQuantity = $currentQuantity - $moveQty;
        }

        $pdo->prepare(
            'DELETE FROM stock_movements WHERE id = :id AND store_id = :store_id LIMIT 1'
        )->execute([
            ':id'       => $movementId,
            ':store_id' => $storeId,
        ]);

        $pdo->commit();

        json_response(200, [
            'ok'         => true,
            'product_id' => $productId,
            'quantity'   => $restoredQuantity,
            'status'     => stock_status_for_quantity($restoredQuantity),
        ]);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[KLOP] Stock undo failed: ' . $exception->getMessage());
        json_response(500, ['ok' => false, 'error' => 'Erro ao desfazer movimentação. Tente novamente.']);
    }
}

json_response(422, ['ok' => false, 'error' => 'Ação inválida.']);
