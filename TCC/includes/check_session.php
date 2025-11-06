<?php
session_start();

// Verifica se o usuário está logado
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../index.php"); // Redireciona para o login se não estiver logado
    exit();
}

// Opcional: Verifica se o perfil é o correto para esta página (Professor)
if (isset($_SESSION['perfil']) && $_SESSION['perfil'] !== 'professor') {
    // Redireciona para o dashboard correto se for o perfil errado
    if ($_SESSION['perfil'] === 'aluno') {
        header("Location: ../aluno_dashboard.php");
    } else {
        header("Location: ../index.php");
    }
    exit();
}

// Se chegou até aqui, o usuário está logado e é um professor.
?>
