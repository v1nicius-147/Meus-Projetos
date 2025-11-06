<?php
// includes/header.php
if (session_status() == PHP_SESSION_NONE) session_start();

// Lógica para limpar o carrinho se o usuário não estiver logado
if (!isset($_SESSION['usuario']) && isset($_SESSION['carrinho'])) {
    // Se não houver usuário logado, mas houver um carrinho na sessão,
    // ele será limpo para simular a não persistência.
    unset($_SESSION['carrinho']);
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>InfoTech</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Font Awesome para ícones -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>


<body class="bg-gray-50 text-gray-800">

<!-- Header moderno -->
<header class="bg-white shadow-md sticky top-0 z-50">
  <div class="max-w-7xl mx-auto px-4 py-3 flex flex-col md:flex-row items-center justify-between gap-3">

    <!-- Barra de pesquisa -->
    <form action="/loja/pesquisa.php" method="get" class="w-full md:w-1/2 flex" style="margin-left: 300px;">
      <input 
        type="text" 
        name="q" 
        placeholder="Buscar produtos..."
        class="flex-grow border border-gray-300 rounded-l-full px-4 py-2 focus:outline-none focus:ring-2 focus:ring-gray-700"
        required
      >
      <button 
        type="submit"
        class="bg-gray-900 text-white px-5 rounded-r-full hover:bg-gray-700 transition"
      >
        <i class="fas fa-search"></i> <!-- Ícone de busca -->
      </button>
    </form>

    <!-- Navegação com ícones -->
    <nav class="flex items-center gap-6 font-medium">
      
      <!-- Ícone de Carrinho -->
      <a href="#" onclick="abrirModalCarrinho(); return false;" class="text-gray-600 hover:text-black transition relative" title="Carrinho">
        <i class="fas fa-shopping-cart text-2xl"></i>
        <span class="absolute -top-2 -right-3 bg-red-600 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center font-bold">
          <?php echo isset($_SESSION["carrinho"]) ? array_sum($_SESSION["carrinho"]) : 0; ?>
        </span>
      </a>

      <?php if (isset($_SESSION["usuario"])):
        // Se o usuário estiver logado, mostra o ícone de perfil e sair
        ?>
        <!-- Ícone de Perfil -->
        <a href="/loja/perfil.php" class="text-gray-600 hover:text-black transition" title="Minha Conta">
          <i class="fas fa-user-circle text-2xl"></i>
        </a>
        <!-- Link para Sair -->
        <a href="/loja/logout.php" class="text-red-600 hover:text-red-800 transition text-sm font-semibold">Sair</a>
      <?php else:
        // Se o usuário não estiver logado, mostra apenas o ícone de Login
        ?>
        <!-- Ícone de Login -->
        <a href="/loja/login.php" class="text-gray-600 hover:text-black transition" title="Login">
          <i class="fas fa-user-circle text-2xl"></i>
        </a>
      <?php endif; ?>
    </nav>

  </div>
</header>