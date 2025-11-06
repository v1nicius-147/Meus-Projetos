<?php
require '../includes/conexao.php';
require '../includes/header.php';

// Pegar o ID do produto da URL
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    echo "<p>Produto inválido.</p>";
    require '../includes/footer.php';
    exit;
}

// Buscar produto no banco
$stmt = $pdo->prepare("SELECT * FROM produtos WHERE id = :id");
$stmt->execute([':id' => $id]);
$produto = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produto) {
    echo "<p>Produto não encontrado.</p>";
    require '../includes/footer.php';
    exit;
}

// Se enviou o formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $preco = floatval($_POST['preco']);
    $descricao = trim($_POST['descricao']);

    if ($nome && $preco >= 0) {
        $stmt = $pdo->prepare("UPDATE produtos SET nome = :nome, preco = :preco, descricao = :descricao WHERE id = :id");
        $stmt->execute([
            ':nome' => $nome,
            ':preco' => $preco,
            ':descricao' => $descricao,
            ':id' => $id
        ]);
        echo "<p style='color:green;'>Produto atualizado com sucesso!</p>";

        // Atualizar dados do produto para exibir no formulário
        $produto['nome'] = $nome;
        $produto['preco'] = $preco;
        $produto['descricao'] = $descricao;
    } else {
        echo "<p style='color:red;'>Preencha corretamente os campos.</p>";
    }
}
?>

<h1>Editar Produto</h1>

<form method="post">
    <label>Nome:</label><br>
    <input type="text" name="nome" value="<?= htmlspecialchars($produto['nome']) ?>" required><br><br>

    <label>Preço:</label><br>
    <input type="number" step="0.01" name="preco" value="<?= htmlspecialchars($produto['preco']) ?>" required><br><br>

    <label>Descrição:</label><br>
    <textarea name="descricao" rows="5"><?= htmlspecialchars($produto['descricao']) ?></textarea><br><br>

    <button type="submit">Salvar Alterações</button>
</form>

<p><a href="produtos.php">Voltar para lista de produtos</a></p>

<?php require '../includes/footer.php'; ?>