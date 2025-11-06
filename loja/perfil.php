<?php
require 'includes/conexao.php';
require 'includes/header.php';
if(!isset($_SESSION['usuario'])){ header('Location: login.php'); exit; }
$u = $_SESSION['usuario'];
?>
<h1>Olá, <?=htmlspecialchars($u['nome'])?></h1>
<p>Email: <?=htmlspecialchars($u['email'])?></p>
<h2>Meus pedidos</h2>
<?php
$stmt = $pdo->prepare("SELECT * FROM pedidos WHERE usuario_id = :uid ORDER BY data DESC");
$stmt->execute([':uid'=>$u['id']]);
$pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
if(!$pedidos) echo '<p>Nenhum pedido ainda.</p>';
else{
echo '<ul>';
foreach($pedidos as $p) echo '<li>Pedido #' . $p['id'] . ' - R$ ' . number_format($p['total'],2,',','.') . ' - ' . $p['data'] . '</li>';
echo '</ul>';
}
?>
<?php require 'includes/footer.php'; ?>