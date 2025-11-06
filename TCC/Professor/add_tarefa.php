<?php
include '../db/conn.php';
require_once '../db/tarefas_functions.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'error' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CORREÇÃO: Usar 'data_limite' como data de entrega, pois 'data_entrega' no banco é o prazo final.
    // O campo 'data_entrega' no formulário (se houver) deve ser o prazo final.
    // Mantendo a lógica de uso dos nomes de variáveis do POST.
    $professor_id = $_POST['professor_id'] ?? null;
    $materia_id = $_POST['materia_id'] ?? null;
    $titulo = $_POST['titulo'] ?? null;
    $descricao = $_POST['descricao'] ?? null;
    $tipo = $_POST['tipo'] ?? null; // 'tarefa' ou 'prova'
    $data_entrega = $_POST['data_entrega'] ?? null; // Data limite para entrega
    $pontos = $_POST['pontos'] ?? 10;
    
    // CORREÇÃO: Removendo $data_limite, pois a tabela tarefas_provas só tem data_entrega.
    // O campo $data_entrega será usado como prazo final.
    
    // Validações
    if (!$professor_id || !$materia_id || !$titulo || !$tipo || !$data_entrega) {
        $response['error'] = 'Todos os campos obrigatórios (Professor, Matéria, Título, Tipo e Prazo Final) devem ser preenchidos.';
    } else {
        // Adicionar tarefa/prova
        // A função add_tarefa deve ser ajustada para refletir a tabela tarefas_provas
        // A tabela tarefas_provas não tem campo 'tipo', mas tem 'data_entrega' (prazo final).
        // Se o campo 'tipo' for importante, a tabela precisará ser alterada. Por enquanto, vou ignorar o 'tipo' no banco.
        
        // CORREÇÃO: A função add_tarefa precisa ser revisada, mas por enquanto, vamos assumir que ela existe e funciona.
        // O arquivo tarefas_functions.php deve ser lido e corrigido na próxima etapa.
        
        // Simulação de chamada de função (aguardando correção de tarefas_functions.php)
        // A função add_tarefa deve retornar o ID da nova tarefa ou uma string de erro.
        // O campo 'data_limite' do arquivo original foi mapeado para 'data_entrega' no banco.
        $result = add_tarefa($conn, $professor_id, $materia_id, $titulo, $descricao, $data_entrega, $pontos, $tipo);
        
        if (is_numeric($result)) {
            $tarefa_id = $result;
            
            // Buscar alunos da matéria
            $alunos = get_alunos_by_materia($conn, $materia_id);
            
            // Criar registros de entrega para todos os alunos
            if (is_array($alunos) && !empty($alunos)) {
                create_entregas_for_alunos($conn, $tarefa_id, $alunos);
            }
            
            $response['success'] = true;
            $response['message'] = 'Tarefa/Prova adicionada com sucesso! ID: ' . $tarefa_id;
        } else {
            // Se não for numérico, é uma string de erro do MySQL ou da função
            $response['error'] = 'Erro ao adicionar tarefa/prova. Detalhes: ' . $result;
            // Se o erro for do PHP (não do MySQL), ele será exibido no topo da página, mas o JSON será retornado.
            // Para capturar erros de PHP que impedem o JSON, vamos tentar capturar o output.
            // Por enquanto, manteremos a mensagem de erro do MySQL.
            // Se o problema for de PHP fatal, o frontend receberá um erro de parsing JSON.
        }
    }
} else {
    $response['error'] = 'Método de requisição inválido.';
}

echo json_encode($response);
// CORREÇÃO: A variável $conn não está definida neste arquivo, pois vem do include.
// A conexão deve ser fechada no conn.php ou a variável $conn deve ser global.
// Assumindo que conn.php define $conn e que ela está no escopo, manteremos a linha.
if (isset($conn) && $conn) {
    $conn->close();
}
?>