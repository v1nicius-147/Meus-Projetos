<?php

// GARANTINDO QUE SESSION_START É A PRIMEIRA COISA
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Lógica para limpar o carrinho se o usuário não estiver logado
// Isso garante que o carrinho não seja persistido se o usuário não estiver logado
if (!isset($_SESSION['usuario']) && isset($_SESSION['carrinho'])) {
    unset($_SESSION['carrinho']);
}

// INCLUSÃO DA CONEXÃO
// Usamos require_once para evitar problemas se o arquivo for incluído mais de uma vez
require_once 'includes/conexao.php'; // Para ter acesso ao $pdo e buscar dados dos produtos

header('Content-Type: application/json');

// CORREÇÃO: Lê o input JSON enviado pelo JavaScript
$input_data = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $content_type = isset($_SERVER["CONTENT_TYPE"]) ? trim($_SERVER["CONTENT_TYPE"]) : '';
    
    if (strpos($content_type, 'application/json') !== false) {
        $input = file_get_contents('php://input');
        $input_data = json_decode($input, true);
    } else {
        // Fallback para FormData/x-www-form-urlencoded
        $input_data = $_POST;
    }
}

// Inicializa o carrinho na sessão se não existir
if (!isset($_SESSION['carrinho'])) {
    $_SESSION['carrinho'] = [];
}

// Função para buscar dados do produto no banco de dados
function getProdutoData($pdo, $id) {
    $stmt = $pdo->prepare("SELECT id, nome, preco FROM produtos WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $produto = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($produto) {
        // Simular imagem e preço antigo para produtos de tecnologia
        $imagem_url = "https://via.placeholder.com/100x100?text=" . urlencode($produto['nome']);
        $preco_antigo = $produto['preco'] * 1.5; // Simulação
        
        return [
            'id' => $produto['id'],
            'nome' => htmlspecialchars($produto['nome']),
            'imagem' => $imagem_url,
            'preco_unitario' => (float)$produto['preco'],
            'preco_antigo' => (float)$preco_antigo,
            'variacao' => 'Unidade' // Padrão para produtos de tecnologia
        ];
    }
    
    // FALLBACK DE SIMULAÇÃO: Se o produto não for encontrado no BD, simula um produto
    return [
        'id' => $id,
        'nome' => 'Produto Simulado (ID: ' . $id . ')',
        'imagem' => "https://via.placeholder.com/100x100?text=Simulado",
        'preco_unitario' => 99.90,
        'preco_antigo' => 199.90,
        'variacao' => 'Unidade'
    ];
}

// Função para calcular totais
function calcularTotais() {
    $subtotal = 0;
    $total_itens = 0;
    foreach ($_SESSION['carrinho'] as $item) {
        $subtotal += $item['preco_unitario'] * $item['quantidade'];
        $total_itens += $item['quantidade'];
    }
    
    return [
        'itens' => array_values($_SESSION['carrinho']), // Retorna como array indexado
        'total_itens' => $total_itens,
        'subtotal' => number_format($subtotal, 2, ',', '.'),
        'total' => number_format($subtotal, 2, ',', '.') // Sem frete/desconto na simulação
    ];
}

// Roteamento da API
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $response = ['success' => false];

    switch ($action) {
        case 'add':
            $id = isset($input_data['id']) ? (int)$input_data['id'] : 0;
            $qty = isset($input_data['qty']) ? (int)$input_data['qty'] : 1;
            
            if ($id > 0 && $qty > 0) {
                // Tenta buscar o produto no banco de dados (simulado)
                $produto = getProdutoData($pdo, $id);
                
                if ($produto) {
                    // Chave única para o item no carrinho (apenas o ID do produto, pois não há variações)
                    $cart_key = $id; 
                    
                    if (isset($_SESSION['carrinho'][$cart_key])) {
                        $_SESSION['carrinho'][$cart_key]['quantidade'] += $qty;
                    } else {
                        $produto['quantidade'] = $qty;
                        $_SESSION['carrinho'][$cart_key] = $produto;
                    }
                    $response['success'] = true;
                }
            }
            break;

        case 'remove':
            $id = isset($input_data['id']) ? (int)$input_data['id'] : 0;
            if ($id > 0) {
                $cart_key = $id; 
                if (isset($_SESSION['carrinho'][$cart_key])) {
                    unset($_SESSION['carrinho'][$cart_key]);
                    $response['success'] = true;
                }
            }
            break;

        case 'update':
            $id = isset($input_data['id']) ? (int)$input_data['id'] : 0;
            $qty = isset($input_data['qty']) ? (int)$input_data['qty'] : 0;
            
            if ($id > 0) {
                $cart_key = $id;
                if (isset($_SESSION['carrinho'][$cart_key])) {
                    if ($qty > 0) {
                        $_SESSION['carrinho'][$cart_key]['quantidade'] = $qty;
                        $response['success'] = true;
                    } else {
                        // Se a quantidade for 0 ou menos, remove o item
                        unset($_SESSION['carrinho'][$cart_key]);
                        $response['success'] = true;
                    }
                }
            }
            break;

        case 'get':
            // Retorna o carrinho completo
            $response = calcularTotais();
            $response['success'] = true;
            break;
    }
    
    // Para as ações de modificação, retorna o carrinho atualizado
    if ($action !== 'get') {
        $response['carrinho'] = calcularTotais();
    }
    
    echo json_encode($response);
    exit;
}

// Se não houver ação, retorna o carrinho por padrão
echo json_encode(calcularTotais());
?>