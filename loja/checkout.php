<?php
require 'includes/conexao.php';
require 'includes/header.php';


if(empty($_SESSION['carrinho'])){ echo '<p>Carrinho vazio.</p>'; require 'includes/footer.php'; exit; }


// Buscar itens e calcular total
$ids = implode(',', array_keys($_SESSION['carrinho']));
$stmt = $pdo->query("SELECT * FROM produtos WHERE id IN ($ids)");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total = 0.0;
foreach($rows as $r){ $total += $r['preco'] * $_SESSION['carrinho'][$r['id']]; }


if($_SERVER['REQUEST_METHOD'] === 'POST'){
if(!isset($_SESSION['usuario'])){ echo '<p>Você precisa estar logado para finalizar.</p>'; require 'includes/footer.php'; exit; }


// Salva pedido simples (sem pagamento real)
$pdo->beginTransaction();
try{
$stmt = $pdo->prepare("INSERT INTO pedidos (usuario_id, total) VALUES (:uid, :total)");
$stmt->execute([':uid'=>$_SESSION['usuario']['id'], ':total'=>$total]);
$pedido_id = $pdo->lastInsertId();


$stmtItem = $pdo->prepare("INSERT INTO itens_pedido (pedido_id, produto_id, quantidade, preco) VALUES (:pid, :prod, :q, :preco)");
foreach($rows as $r){
$q = $_SESSION['carrinho'][$r['id']];
$stmtItem->execute([':pid'=>$pedido_id, ':prod'=>$r['id'], ':q'=>$q, ':preco'=>$r['preco']]);
}


$pdo->commit();
// Limpa carrinho
$_SESSION['carrinho'] = [];
echo '<p>Pedido criado com sucesso! ID: ' . $pedido_id . '</p>';
} catch (Exception $e){
$pdo->rollBack();
echo '<p>Erro ao criar pedido: ' . $e->getMessage() . '</p>';
}
}
?>
<h1>Checkout</h1>
<p>Total a pagar: R$ <?=number_format($total,2,',','.')?></p>
<form method="post">
<label>Endereço de entrega (simples)</label>
<input name="endereco" required>
<button type="submit">Confirmar pedido</button>
</form>
<?php require 'includes/footer.php'; ?>