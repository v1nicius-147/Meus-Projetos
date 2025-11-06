<?php
include '../db/conn.php';
require_once '../db/tarefas_functions.php';

header('Content-Type: application/json');

$response = ['success' => false, 'tarefas' => [], 'error' => ''];

if (isset($_GET['professor_id']) && is_numeric($_GET['professor_id'])) {
    $professor_id = (int)$_GET['professor_id'];
    
    // CORREÇÃO: A função get_tarefas_by_professor precisa ser definida em tarefas_functions.php.
    $tarefas = get_tarefas_by_professor($conn, $professor_id);
    
    // Verificação de erro na função
    if (is_string($tarefas)) {
        $response['error'] = 'Erro ao buscar tarefas: ' . $tarefas;
    } else {
        $response['success'] = true;
        $response['tarefas'] = $tarefas;
    }
} else {
    $response['error'] = 'Parâmetro professor_id não fornecido ou inválido.';
}

echo json_encode($response);
// CORREÇÃO: Fechar a conexão se estiver aberta
if (isset($conn) && $conn) {
    $conn->close();
}
?>