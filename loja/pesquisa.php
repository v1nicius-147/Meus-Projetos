<?php
require 'includes/conexao.php';
require 'includes/header.php';

$q = $_GET['q'] ?? ''; // termo de pesquisa

// Evita pesquisa vazia
if (trim($q) === '') {
    echo "<h2 class='text-center text-gray-600 mt-10'>Digite algo para buscar 🔎</h2>";
    require 'includes/footer.php';
    exit;
}

// Buscar produtos que contenham o termo no nome ou descrição
$stmt = $pdo->prepare("SELECT * FROM produtos WHERE nome LIKE ? OR descricao LIKE ? ORDER BY id DESC");
$stmt->execute(["%$q%", "%$q%"]);
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h1 class="text-2xl font-bold mb-6">Resultados para: <span class="text-gray-500">"<?= htmlspecialchars($q) ?>"</span></h1>

<?php if (count($produtos) > 0): ?>
  <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-8">

    <?php foreach ($produtos as $p): ?>
      <div class="bg-white shadow-sm rounded-2xl overflow-hidden hover:shadow-lg transition">
        <div class="relative">
          <img src="https://via.placeholder.com/400x400?text=Sem+Imagem"
               alt="Produto"
               class="w-full h-64 object-cover">
          <span class="absolute top-2 left-2 bg-red-600 text-white text-xs px-2 py-1 rounded">-50%</span>
        </div>

        <div class="p-4">
          <h3 class="text-lg font-semibold mb-2"><?= htmlspecialchars($p['nome']) ?></h3>
          <p class="text-sm text-gray-600 mb-3"><?= nl2br(htmlspecialchars($p['descricao'])) ?></p>

          <div class="flex items-center gap-2 mb-4">
            <span class="text-xl font-bold text-green-600">
              R$ <?= number_format($p['preco'], 2, ',', '.') ?>
            </span>
            <span class="text-gray-400 line-through text-sm">
              R$ <?= number_format($p['preco'] * 1.5, 2, ',', '.') ?>
            </span>
          </div>

          <div class="flex justify-between text-sm">
            <a href="produto.php?id=<?= $p['id'] ?>" class="bg-gray-900 text-white px-4 py-2 rounded hover:bg-gray-700 transition">
              Ver Detalhes
            </a>
            <a href="carrinho.php?add=<?= $p['id'] ?>" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-500 transition">
              Adicionar
            </a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>

  </div>
<?php else: ?>
  <p class="text-center text-gray-600 mt-10">Nenhum produto encontrado 😕</p>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
