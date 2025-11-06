<?php
// Arquivo: Professor/logout.php

// Inicia a sessão se ainda não estiver iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Destrói todas as variáveis de sessão
$_SESSION = array();

// Se for desejado destruir completamente a sessão, também é necessário
// apagar o cookie de sessão.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finalmente, destrói a sessão
session_destroy();

// Redireciona para a página de login (ou index.php na raiz do projeto)
// O arquivo original redirecionava para 'index.php', que deve ser o index principal.
header("Location: index.php");
exit;
?>