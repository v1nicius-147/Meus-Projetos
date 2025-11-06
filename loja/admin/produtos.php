<?php
require '../includes/conexao.php';
require '../includes/header.php';


// Inserir produto (form básico)
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nome'])){
$stmt = $pdo->prepare("INSERT INTO produtos (nome, descricao, preco) VALUES (:n, :d, :p)");
$stmt->execute([':n'=>$_POST['nome'], ':d'=>$_POST['descricao'], ':p'=>floatval($_POST['preco'])]);
echo '<p>Produto adicionado.</p>';
}


$produtos = $pdo->query("SELECT * FROM produtos ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<h1>Produtos</h1>
<form method="post">
<label>Nome</label><input name="nome" required>
<label>Descrição</label><input name="descricao">
<label>Preço</label><input name="preco" required>
<button type="submit">Adicionar</button>
</form>
<hr>
<ul>
<?php foreach($produtos as $p) echo '<li>' . htmlspecialchars($p['nome']) . ' - R$ ' . number_format($p['preco'],2,',','.') . '</li>'; ?>
</ul>
<?php require '../includes/footer.php'; ?>