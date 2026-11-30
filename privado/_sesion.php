<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function bd_csrf(): string {
    return $_SESSION['bd_csrf'] ??= bin2hex(random_bytes(32));
}

function bd_validar_csrf(): void {
    $recibido = $_POST['csrf'] ?? '';
    if (!is_string($recibido) || !hash_equals(bd_csrf(), $recibido)) {
        http_response_code(403);
        exit('El formulario venció. Vuelve a la página e inténtalo otra vez.');
    }
}
