<?php
require '../includes/conexao.php';
// Aqui em um sistema real é preciso autenticar admin. Este exemplo é simples.
require '../includes/header.php';
?>
<h1>Painel Admin (simples)</h1>
<ul>
<li><a href="produtos.php">Gerenciar Produtos</a></li>
<li><a href="pedidos.php">Ver Pedidos</a></li>
</ul>
<?php require '../includes/footer.php'; ?>