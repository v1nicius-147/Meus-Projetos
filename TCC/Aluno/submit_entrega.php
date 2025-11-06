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
    
    // O arquivo é recebido via $_FILES
    $arquivo = $_FILES['arquivo'] ?? null;

    // 1. Validação inicial
    if (!$tarefa_id || !$aluno_id) {
        $response['error'] = 'Dados incompletos (ID da tarefa ou aluno ausente).';
    } elseif (!$arquivo || $arquivo['error'] !== UPLOAD_ERR_OK) {
        // Se o arquivo for opcional, esta validação deve ser ajustada.
        // Assumindo que o arquivo é obrigatório para a entrega.
        $response['error'] = 'Erro no upload do arquivo: ' . ($arquivo ? $arquivo['error'] : 'Arquivo não recebido.');
    } else {
        // 2. Buscar informações da tarefa para verificar o prazo
        $sql_tarefa = "SELECT data_entrega FROM tarefas_provas WHERE id = ?";
        $stmt = $conn->prepare($sql_tarefa);
        $stmt->bind_param("i", $tarefa_id);
        $stmt->execute();
        $result_tarefa = $stmt->get_result();
        $tarefa = $result_tarefa->fetch_assoc();
        $stmt->close();

        if (!$tarefa) {
            $response['error'] = 'Tarefa não encontrada.';
        } else {
            $data_limite = strtotime($tarefa['data_entrega']);
            $data_atual = time();
            
            // 3. Determinar o status da entrega
            $status = ($data_atual <= $data_limite) ? 'entregue_no_prazo' : 'entregue_atrasado';
            
            // 4. Processar o upload do arquivo
            // O diretório de uploads deve ser acessível publicamente, mas fora do diretório raiz do projeto (TCC) se possível.
            // Para simplificar, vamos usar um diretório dentro do projeto: ../uploads/entregas/
            $upload_dir = '../uploads/entregas/';
            
            // Cria o diretório se não existir
            if (!is_dir($upload_dir)) {
                if (!mkdir($upload_dir, 0777, true)) {
                    $response['error'] = 'Falha ao criar o diretório de uploads.';
                    echo json_encode($response);
                    exit;
                }
            }
            
            // Cria um nome de arquivo único para evitar colisões
            $extensao = pathinfo($arquivo['name'], PATHINFO_EXTENSION);
            $nome_arquivo = "tarefa_{$tarefa_id}_aluno_{$aluno_id}_" . time() . ".{$extensao}";
            $caminho_completo = $upload_dir . $nome_arquivo;
            
            // Caminho relativo para o banco de dados (acessível via URL)
            // Assumindo que o diretório 'uploads' está no mesmo nível de 'Aluno' e 'db'
            $caminho_db = '../uploads/entregas/' . $nome_arquivo; 

            if (move_uploaded_file($arquivo['tmp_name'], $caminho_completo)) {
                // 5. Atualizar o registro de entrega no banco de dados
                // O campo 'arquivo_path' deve existir na tabela 'entregas'
                $sql_update = "UPDATE entregas SET data_entrega = NOW(), arquivo_path = ?, status = ? WHERE tarefa_id = ? AND aluno_id = ?";
                $stmt_update = $conn->prepare($sql_update);
                
                if (!$stmt_update) {
                    $response['error'] = 'Erro de preparação da consulta de atualização: ' . $conn->error;
                } else {
                    // Tipos: s=string (arquivo_path), s=string (status), i=int (tarefa_id), i=int (aluno_id)
                    $stmt_update->bind_param("ssii", $caminho_db, $status, $tarefa_id, $aluno_id);
                    
                    if ($stmt_update->execute()) {
                        $response['success'] = true;
                        $response['message'] = 'Entrega realizada com sucesso! Status: ' . ($status === 'entregue_atrasado' ? 'Atrasado' : 'No Prazo');
                    } else {
                        $response['error'] = 'Erro ao atualizar o banco de dados: ' . $stmt_update->error;
                    }
                    $stmt_update->close();
                }
            } else {
                $response['error'] = 'Falha ao mover o arquivo para o diretório de uploads.';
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