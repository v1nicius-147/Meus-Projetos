<?php
require 'includes/conexao.php';
require 'includes/header.php';


$stmt = $pdo->query("SELECT * FROM produtos ORDER BY nome");
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<h1>Produtos</h1>
<div class="row">
<?php foreach($produtos as $p): ?>
<div class="col-sm-4 produto">
<h3><?=htmlspecialchars($p['nome'])?></h3>
<p>R$ <?=number_format($p['preco'],2,',','.')?></p>
<p><a href="produto.php?id=<?=$p['id']?>">Detalhes</a> • <a href="carrinho.php?add=<?=$p['id']?>">Adicionar</a></p>
</div>
<?php endforeach; ?>
</div>
<?php require 'includes/footer.php'; ?>