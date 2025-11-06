<?php
// CORREÇÃO: Caminhos de inclusão
include '../db/conn.php';
require_once '../db/tarefas_functions.php';

header('Content-Type: application/json');

$response = ['success' => false, 'html' => '', 'error' => ''];

if (isset($_GET['tarefa_id']) && is_numeric($_GET['tarefa_id'])) {
    $tarefa_id = (int)$_GET['tarefa_id'];
    
    // 1. Buscar informações da tarefa (incluindo a data limite e o tipo)
    $sql_tarefa = "SELECT titulo, descricao, materia_id, data_entrega, tipo FROM tarefas_provas WHERE id = ?"; // Adicionado data_entrega e tipo
    $stmt = $conn->prepare($sql_tarefa);
    
    if (!$stmt) {
        $response['error'] = 'Erro de preparação da consulta da tarefa: ' . $conn->error;
    } else {
        $stmt->bind_param("i", $tarefa_id);
        $stmt->execute();
        $result_tarefa = $stmt->get_result();
        
        if ($result_tarefa->num_rows > 0) {
            $tarefa = $result_tarefa->fetch_assoc();
            $stmt->close(); 
            
            // Data limite da tarefa para comparação
            $data_limite_tarefa = strtotime($tarefa['data_entrega']);

            // Simulação: buscar todos os alunos da matéria
            $alunos = get_alunos_by_materia($conn, $tarefa['materia_id']);
            
            if (is_string($alunos)) {
                $response['error'] = 'Erro ao buscar alunos para a matéria: ' . $alunos;
            } else {
                // 2. Buscar entregas
                $entregas_db = get_entregas_by_tarefa($conn, $tarefa_id);

                if (is_string($entregas_db)) {
                    $response['error'] = 'Erro ao buscar entregas: ' . $entregas_db;
                } else {
                    $entregas_map = [];
                    foreach ($entregas_db as $e) {
                        $entregas_map[$e['aluno_id']] = $e;
                    }
                    
                    // 3. Processar e calcular status
                    $entregues = 0;
                    $nao_entregues = 0;
                    $atrasadas = 0;
                    $lista_entregas = [];
                    
                    foreach ($alunos as $aluno) {
                        $entrega = $entregas_map[$aluno['id']] ?? [
                            'aluno_id' => $aluno['id'],
                            'data_entrega' => null,
                            'arquivo_path' => null,
                            'nota' => null,
                            'status' => 'nao_entregue' // Padrão
                        ];
                        
                        $entrega['aluno_nome'] = $aluno['nome'];
                        $entrega['rm'] = $aluno['rm'];
                        
                        // Lógica de status aprimorada
                        // O status deve vir do banco de dados (tabela 'entregas')
                        if ($entrega['status'] === 'entregue_no_prazo') {
                            $entregues++;
                        } elseif ($entrega['status'] === 'entregue_atrasado') {
                            $atrasadas++;
                        } else {
                            // Se o status for 'nao_entregue' ou qualquer outro que não seja de entrega
                            $nao_entregues++;
                            
                            // Se o prazo expirou, o status visual deve ser "Atrasado"
                            if ($data_limite_tarefa < time()) {
                                $entrega['status'] = 'atrasado';
                            } else {
                                $entrega['status'] = 'pendente';
                            }
                        }
                        
                        $lista_entregas[] = $entrega;
                    }
                    
                    // 4. Gerar HTML
                    $tipo = $tarefa['tipo'] ?? 'tarefa'; // Usar o tipo real do banco
                    $data_limite_formatada = date('d/m/Y', $data_limite_tarefa);
                    
                    $html = '
                        <div class="inspecao-header">
                            <div class="d-flex align-items-center mb-2">
                                <h2 class="mb-0">' . htmlspecialchars($tarefa['titulo']) . '</h2>
                                <span class="tipo-badge tipo-' . htmlspecialchars($tipo) . '">' . strtoupper($tipo) . '</span>
                            </div>
                            <p class="descricao">' . htmlspecialchars($tarefa['descricao']) . '</p>
                            <p class="text-muted">Prazo Final: ' . $data_limite_formatada . '</p>
                            
                            <div class="stats">
                                <div class="stat">
                                    <span class="stat-label">Total de Alunos</span>
                                    <span class="stat-value">' . count($alunos) . '</span>
                                </div>
                                <div class="stat">
                                    <span class="stat-label">Entregues (No Prazo)</span>
                                    <span class="stat-value entregues">' . $entregues . '</span>
                                </div>
                                <div class="stat">
                                    <span class="stat-label">Entregues (Atrasado)</span>
                                    <span class="stat-value atrasadas">' . $atrasadas . '</span>
                                </div>
                                <div class="stat">
                                    <span class="stat-label">Não Entregues</span>
                                    <span class="stat-value nao-entregues">' . $nao_entregues . '</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="inspecao-table mt-4">
                            <table class="tabela-entregas">
                                <thead>
                                    <tr>
                                        <th>Aluno</th>
                                        <th>RM</th>
                                        <th>Status</th>
                                        <th>Data de Entrega</th>
                                        <th>Arquivo</th>
                                        <th>Nota</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>';
                    
                    foreach ($lista_entregas as $entrega) {
                        $status_text = '';
                        $status_class = '';
                        
                        switch ($entrega['status']) {
                            case 'entregue_no_prazo':
                                $status_text = 'Entregue no Prazo';
                                $status_class = 'status-entregue-no-prazo';
                                break;
                            case 'entregue_atrasado':
                                $status_text = 'Entregue Atrasado';
                                $status_class = 'status-entregue-atrasado';
                                break;
                            case 'atrasado':
                                $status_text = 'Atrasado';
                                $status_class = 'status-atrasado';
                                break;
                            case 'pendente':
                            case 'nao_entregue':
                            default:
                                $status_text = 'Pendente';
                                $status_class = 'status-pendente';
                                break;
                        }
                        $data_entrega = $entrega['data_entrega'] ? date('d/m/Y H:i', strtotime($entrega['data_entrega'])) : '-';
                        $nota = $entrega['nota'] ?? '-';
                        $arquivo_link = $entrega['arquivo_path'] ? '<a href="../' . htmlspecialchars($entrega['arquivo_path']) . '" target="_blank">Download</a>' : '-';
                        
                        $html .= '
                                    <tr>
                                        <td>' . htmlspecialchars($entrega['aluno_nome']) . '</td>
                                        <td>' . htmlspecialchars($entrega['rm']) . '</td>
                                        <td><span class="status-badge ' . $status_class . '">' . $status_text . '</span></td>
                                        <td>' . $data_entrega . '</td>
                                        <td>' . $arquivo_link . '</td>
                                        <td>' . $nota . '</td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" onclick="abrirModalNota(' . $entrega['aluno_id'] . ', ' . $tarefa_id . ', \'' . ($entrega['nota'] ?? 'null') . '\')">Atribuir Nota</button>
                                        </td>
                                    </tr>';
                    }
                    
                    $html .= '
                                </tbody>
                            </table>
                        </div>';
                    
                    $response['success'] = true;
                    $response['html'] = $html;
                }
            }
        } else {
            $response['error'] = 'Tarefa não encontrada.';
        }
    }
} else {
    $response['error'] = 'Parâmetro tarefa_id não fornecido.';
}

echo json_encode($response);
// Fechar a conexão se estiver aberta
if (isset($conn) && $conn) {
    $conn->close();
}
?>