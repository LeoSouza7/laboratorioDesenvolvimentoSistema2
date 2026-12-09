<?php
/**
 * KLOP — Entry point: sends the visitor to the login page or to the role home page.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_authenticated()) {
    redirect(home_path_for_role((string) $_SESSION['user_role']));
}

redirect('login.php');