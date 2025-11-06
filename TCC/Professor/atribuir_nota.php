<?php
// Arquivo: Professor/atribuir_nota.php

include '../db/conn.php';
require_once '../db/tarefas_functions.php'; // Inclui funções de tarefas

header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'error' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $aluno_id = $_POST['aluno_id'] ?? null;
    $tarefa_id = $_POST['tarefa_id'] ?? null;
    $nota = $_POST['nota'] ?? null;
    
    // Validações básicas
    if (!$aluno_id || !$tarefa_id || !isset($nota) || !is_numeric($nota)) {
        $response['error'] = 'Dados incompletos ou inválidos para atribuição de nota.';
    } else {
        $nota = (float)$nota;
        
        // Função para atualizar a nota na tabela 'entregas'
        $sql = "UPDATE entregas SET nota = ? WHERE aluno_id = ? AND tarefa_id = ?";
        
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            $response['error'] = "Erro de preparação da consulta: " . $conn->error;
        } else {
            // 'd' para decimal/float, 'i' para integer
            $stmt->bind_param("dii", $nota, $aluno_id, $tarefa_id);
            
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Nota atribuída com sucesso!';
            } else {
                $response['error'] = 'Erro ao atribuir nota: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
} else {
    $response['error'] = 'Método de requisição inválido.';
}

echo json_encode($response);
if (isset($conn) && $conn) {
    $conn->close();
}
?>