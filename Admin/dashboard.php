<?php
session_start();
require_once 'db_conn.php'; // Inclui a conexão com o banco de dados

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$nome_admin = $_SESSION['nome'] ?? 'Admin'; // Nome do admin logado

// A lógica de adicionar aluno foi removida e será implementada em gerenciar_alunos.php
// A lógica de leitura de alunos foi removida.

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Painel do Admin</title>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f6fa;
            margin: 0;
            padding: 0;
        }

        header {
            background: #007bff;
            color: white;
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 {
            font-size: 22px;
        }

        .logout-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 14px;
            border-radius: 8px;
            text-decoration: none;
            transition: 0.3s;
        }

        .logout-btn:hover {
            background: #c82333;
        }

        .container {
            max-width: 800px; /* Aumentado para acomodar o menu */
            margin: 50px auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        h2 {
            color: #333;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .menu-admin {
            display: flex;
            justify-content: space-around;
            margin-top: 30px;
            padding: 20px;
            background: #f1f1f1;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .menu-item {
            background: #007bff;
            color: white;
            padding: 15px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            transition: 0.3s;
            text-align: center;
        }

        .menu-item:hover {
            background: #0056b3;
        }

        /* Estilos removidos/adaptados */
        form, input, button, .mensagem, .lista, .aluno, .vazio {
            display: none; /* Esconde elementos antigos */
        }
    </style>
</head>
<body>
    <header>
        <h1>Painel Administrativo - Olá, <?php echo htmlspecialchars($nome_admin); ?></h1>
        <a href="logout.php" class="logout-btn">Sair</a>
    </header>

    <div class="container">
        <h2>Bem-vindo, <?php echo htmlspecialchars($nome_admin); ?>!</h2>
        <p style="text-align: center;">Selecione uma opção no menu abaixo para gerenciar o sistema.</p>
        
        <div class="menu-admin">
            <a href="gerenciar_alunos.php" class="menu-item">Gerenciar Alunos</a>
            <a href="gerenciar_professores.php" class="menu-item">Gerenciar Professores</a>
        </div>
        
        <!-- O conteúdo de gerenciamento será exibido nas páginas específicas -->
        
    </div>
</body>
</html>
