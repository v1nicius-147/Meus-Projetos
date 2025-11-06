<?php
require 'includes/conexao.php';

header('Content-Type: application/json');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    // 1. Buscar informações básicas do produto
    $stmt = $pdo->prepare("SELECT id, nome, preco, estoque FROM produtos WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $produto = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($produto) {
        // 2. Simular que o produto tem uma imagem. 
        // Se o produto for o "celular" (ID 1), usa a imagem do celular.
        if ($id == 1) {
             $imagem_url = "https://via.placeholder.com/400x400?text=Celular";
             $preco_antigo = 1.50;
        } else {
             $imagem_url = "https://via.placeholder.com/400x400?text=" . urlencode($produto['nome']);
             // Simula um preço antigo com base no preço atual
             $preco_antigo = $produto['preco'] * 1.5;
        }

        // 3. Preparar os dados para o modal
        $dados_modal = [
            'id' => $produto['id'],
            'nome' => htmlspecialchars($produto['nome']),
            'preco' => number_format($produto['preco'], 2, ',', '.'), // Formatar para exibição
            'preco_antigo' => number_format($preco_antigo, 2, ',', '.'), // Preço antigo formatado
            'imagem' => $imagem_url,
            'estoque' => $produto['estoque']
        ];

        echo json_encode($dados_modal);
        exit;
    }
}

// Retornar erro se o produto não for encontrado
http_response_code(404);
echo json_encode(['erro' => 'Produto não encontrado']);
?>