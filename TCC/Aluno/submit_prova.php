<?php
// Inclui a verificação de sessão do aluno
include 'check_session_aluno.php';
include '../db/conn.php';
require_once '../db/tarefas_functions.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'error' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tarefa_id = $_POST['tarefa_id'] ?? null;
    $aluno_id = $_POST['aluno_id'] ?? null;
    
    // Simulação: Coletar as respostas (em um sistema real, seriam salvas em uma tabela de respostas)
    $respostas = [];
    foreach ($_POST as $key => $value) {
        if (str_starts_with($key, 'resposta_')) {
            $respostas[$key] = is_array($value) ? implode(', ', $value) : $value;
        }
    }

    if (!$tarefa_id || !$aluno_id) {
        $response['error'] = 'Dados incompletos (ID da prova ou aluno ausente).';
    } else {
        // 1. Buscar informações da tarefa para verificar o prazo
        $sql_tarefa = "SELECT data_entrega FROM tarefas_provas WHERE id = ?";
        $stmt = $conn->prepare($sql_tarefa);
        $stmt->bind_param("i", $tarefa_id);
        $stmt->execute();
        $result_tarefa = $stmt->get_result();
        $tarefa = $result_tarefa->fetch_assoc();
        $stmt->close();

        if (!$tarefa) {
            $response['error'] = 'Prova não encontrada.';
        } else {
            $data_limite = strtotime($tarefa['data_entrega']);
            $data_atual = time();
            
            // 2. Determinar o status da entrega
            $status = ($data_atual <= $data_limite) ? 'entregue_no_prazo' : 'entregue_atrasado';
            
            // 3. Simulação: Salvar as respostas (aqui apenas simulamos o sucesso)
            // Em um sistema real, você salvaria $respostas no banco de dados.
            $respostas_json = json_encode($respostas);
            
            // 4. Atualizar o registro de entrega no banco de dados
            // Usamos o campo 'arquivo_path' para salvar as respostas em JSON (simulação)
            $sql_update = "UPDATE entregas SET data_entrega = NOW(), arquivo_path = ?, status = ? WHERE tarefa_id = ? AND aluno_id = ?";
            $stmt_update = $conn->prepare($sql_update);
            
            if (!$stmt_update) {
                $response['error'] = 'Erro de preparação da consulta de atualização: ' . $conn->error;
            } else {
                // O campo arquivo_path é usado para armazenar o JSON das respostas
                $stmt_update->bind_param("ssii", $respostas_json, $status, $tarefa_id, $aluno_id);
                
                if ($stmt_update->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'Prova enviada com sucesso! Aguardando correção do professor.';
                } else {
                    $response['error'] = 'Erro ao atualizar o banco de dados: ' . $stmt_update->error;
                }
                $stmt_update->close();
            }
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
