<?php


// Adicionar
if(isset($_GET['add'])){
$id = intval($_GET['add']);
if(!isset($_SESSION['carrinho'][$id])) $_SESSION['carrinho'][$id] = 1;
else $_SESSION['carrinho'][$id]++;
header('Location: carrinho.php'); exit;
}


// Remover
if(isset($_GET['remove'])){
$id = intval($_GET['remove']);
unset($_SESSION['carrinho'][$id]);
header('Location: carrinho.php'); exit;
}


// Alterar quantidades
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quant'])){
foreach($_POST['quant'] as $id=>$q){
$id = intval($id); $q = intval($q);
if($q <= 0) unset($_SESSION['carrinho'][$id]);
else $_SESSION['carrinho'][$id] = $q;
}
}


$items = [];
$total = 0.0;
if(!empty($_SESSION['carrinho'])){
$ids = implode(',', array_keys($_SESSION['carrinho']));
$stmt = $pdo->query("SELECT * FROM produtos WHERE id IN ($ids)");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach($rows as $r){
$q = $_SESSION['carrinho'][$r['id']];
$r['quant'] = $q;
$r['subtotal'] = $r['preco'] * $q;
$total += $r['subtotal'];
$items[] = $r;
}
}
?>
<h1>Carrinho</h1>
<form method="post">
<table>
<tr><th>Produto</th><th>Preço</th><th>Quantidade</th><th>Subtotal</th><th></th></tr>
<?php foreach($items as $it): ?>
<tr>
<td><?=htmlspecialchars($it['nome'])?></td>
<td>R$ <?=number_format($it['preco'],2,',','.')?></td>
<td><input type="number" name="quant[<?=$it['id']?>]" value="<?=$it['quant']?>" min="0"></td>
<td>R$ <?=number_format($it['subtotal'],2,',','.')?></td>
<td><a href="carrinho.php?remove=<?=$it['id']?>">Remover</a></td>
</tr>
<?php endforeach; ?>
</table>
<button type="submit">Atualizar</button>
</form>
<p>Total: R$ <?=number_format($total,2,',','.')?></p>
<p><a href="checkout.php">Finalizar compra</a></p>
<?php require 'includes/footer.php'; ?>