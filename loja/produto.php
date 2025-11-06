<?php
require 'includes/conexao.php';
require 'includes/header.php';


$id = isset($_GET['id'])?intval($_GET['id']):0;
$stmt = $pdo->prepare("SELECT * FROM produtos WHERE id = :id");
$stmt->execute([':id'=>$id]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);
if(!$p){ echo '<p>Produto não encontrado.</p>'; require 'includes/footer.php'; exit; }
?>
<h1><?=htmlspecialchars($p['nome'])?></h1>
<p><?=nl2br(htmlspecialchars($p['descricao']))?></p>
<p>R$ <?=number_format($p['preco'],2,',','.')?></p>
<p><a href="carrinho.php?add=<?=$p['id']?>">Adicionar ao carrinho</a></p>
<?php require 'includes/footer.php'; ?>