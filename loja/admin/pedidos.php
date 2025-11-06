<?php
require '../includes/conexao.php';
require '../includes/header.php';

// Para simplificação, não implementei autenticação de admin.
// Em produção, adicione login e permissão de admin.

echo "<h1>Pedidos</h1>";

// Buscar todos os pedidos junto com o nome do usuário
$stmt = $pdo->query("
    SELECT p.id, p.total, p.data, u.nome AS cliente
    FROM pedidos p
    JOIN usuarios u ON p.usuario_id = u.id
    ORDER BY p.data DESC
");

$pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$pedidos) {
    echo "<p>Nenhum pedido encontrado.</p>";
} else {
    echo "<table border='1' cellpadding='8' cellspacing='0'>";
    echo "<tr><th>ID</th><th>Cliente</th><th>Total</th><th>Data</th><th>Detalhes</th></tr>";
    foreach ($pedidos as $p) {
        echo "<tr>";
        echo "<td>{$p['id']}</td>";
        echo "<td>" . htmlspecialchars($p['cliente']) . "</td>";
        echo "<td>R$ " . number_format($p['total'], 2, ',', '.') . "</td>";
        echo "<td>{$p['data']}</td>";
        echo "<td><a href='pedido_detalhes.php?id={$p['id']}'>Ver Itens</a></td>";
        echo "</tr>";
    }
    echo "</table>";
}

require '../includes/footer.php';