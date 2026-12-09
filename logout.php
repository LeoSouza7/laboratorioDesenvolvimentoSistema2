<?php
/**
 * KLOP — Secure logout (POST + CSRF only).
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

// Logout must never happen through a GET link (prevents CSRF logout via <img src>)
if (!is_post()) {
    redirect(is_authenticated() ? home_path_for_role((string) $_SESSION['user_role']) : 'login.php');
}

if (!is_authenticated()) {
    redirect('login.php');
}

if (!verify_csrf()) {
    flash('error', 'Não foi possível encerrar a sessão (token de segurança inválido). Tente novamente.');
    redirect(home_path_for_role((string) $_SESSION['user_role']));
}

force_logout('success', 'Você saiu do sistema com segurança.');
