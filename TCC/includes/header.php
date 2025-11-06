<?php
// Inicia sessão e define cookie de tema, se recebido por GET
if (session_status() == PHP_SESSION_NONE) { session_start(); }
if (isset($_GET['theme'])) {
  setcookie('theme', $_GET['theme'], time() + (86400 * 30), '/'); // 30 dias
  $_COOKIE['theme'] = $_GET['theme']; // Atualiza valor atual
}

// Define classe com base no tema
$themeClass = (isset($_COOKIE['theme']) && $_COOKIE['theme'] === 'dark') ? 'dark-mode' : 'bg-light';
$currentTheme = ($themeClass === 'dark-mode') ? 'dark' : 'light';
$newTheme = ($currentTheme === 'dark') ? 'light' : 'dark';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <title>Área do Aluno</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body.dark-mode {
      background-color: #121212 !important;
      color: #ffffff !important;
    }

    .dark-mode .card,
    .dark-mode .table {
      background-color: #1e1e1e;
      color: #ffffff;
    }

    .dark-mode .form-control {
      background-color: #2c2c2c;
      color: #ffffff;
      border-color: #444;
    }

    .dark-mode .form-control::placeholder {
      color: #aaa;
    }

    .dark-mode .btn-primary {
      background-color: #3f51b5;
      border-color: #3f51b5;
    }

    .theme-toggle {
      position: fixed;
      top: 1rem;
      right: 1rem;
      z-index: 1000;
    }
  
    .dark-mode .list-group-item {
      background-color: #1e1e1e;
      color: #ffffff;
      border-color: #444;
    }

    .dark-mode .list-group-item:hover {
      background-color: #2a2a2a;
      color: #fff;
    }
    .dark-mode .table {
      background-color: #1e1e1e;
      color: #ffffff;
      border-color: #444;
    }
.dark-mode .table {
  background-color: #1e1e1e;
  color: #ffffff;
}

.dark-mode .table thead th {
  background-color: #2a2a2a;
  color: #ffffff;
}

.dark-mode .table-striped > tbody > tr:nth-of-type(odd) {
  background-color: #252525;
}

.dark-mode .table-striped > tbody > tr:nth-of-type(even) {
  background-color: #1e1e1e;
}

.dark-mode .table td, 
.dark-mode .table th {
  border-color: #444;
}

 .voltar-dashboard {
    background-color: #e0e0e0;
    color: #000;
    border: 1px solid #ccc;
    margin-bottom: 1rem;
  }

  .voltar-dashboard:hover {
    background-color: #d0d0d0;
    color: #000;
  }

  /* Tema escuro */
  body.dark-mode .voltar-dashboard {
    background-color: #444;
    color: #fff;
    border-color: #555;
  }

  body.dark-mode .voltar-dashboard:hover {
    background-color: #555;
    color: #fff;
  }
  </style>
</head>
<body class="<?= $themeClass ?>">

<!-- Botão de alternância de tema -->
<a href="?theme=<?= $newTheme ?>" class="btn btn-sm btn-outline-secondary theme-toggle">
	  <?= $newTheme === 'dark' ? '🌙' : '☀️' ?>
	</a>
	
	<!-- Inclusão do Bootstrap JS -->
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>