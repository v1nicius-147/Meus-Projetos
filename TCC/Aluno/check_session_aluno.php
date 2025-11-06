<?php
// Arquivo: Aluno/check_session_aluno.php

// Inicia a sessão se ainda não estiver iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verifica se o usuário está logado e se o perfil é 'aluno'
if (!isset($_SESSION['logged_in']) || $_SESSION['perfil'] !== 'aluno') {
    // Se não estiver logado como aluno, redireciona para a página de login
    header('Location: ../index.php');
    exit;
}

// Se chegou até aqui, o usuário está logado e é um aluno.
?>
