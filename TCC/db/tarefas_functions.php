<?php
// Arquivo: db/tarefas_functions.php

/**
 * Busca todas as tarefas/provas criadas por um professor.
 * @param mysqli $conn Objeto de conexão com o banco de dados.
 * @param int $professor_id ID do professor.
 * @return array|string Array de tarefas ou string de erro.
 */
function get_tarefas_by_professor(mysqli $conn, int $professor_id) {
    $sql = "SELECT 
                tp.id, 
                tp.titulo, 
                tp.descricao, 
                tp.data_entrega,
                DATE_FORMAT(tp.data_entrega, '%d/%m/%Y') AS data_entrega_formatada,
                tp.tipo,
                m.nome AS materia_nome
            FROM 
                tarefas_provas tp
            JOIN 
                materia m ON tp.materia_id = m.id
            WHERE 
                tp.professor_id = ?
            ORDER BY 
                tp.data_entrega DESC";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        return "Erro de preparação da consulta: " . $conn->error;
    }
    
    $stmt->bind_param("i", $professor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result === false) {
        $error = $stmt->error;
        $stmt->close();
        return "Erro de execução da consulta: " . $error;
    }
    
    $tarefas = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $tarefas;
}

/**
 * Adiciona uma nova tarefa ou prova.
 * @param mysqli $conn Objeto de conexão com o banco de dados.
 * @param int $professor_id ID do professor.
 * @param int $materia_id ID da matéria.
 * @param string $titulo Título da tarefa.
 * @param string|null $descricao Descrição da tarefa.
 * @param string $data_entrega Data limite de entrega (formato YYYY-MM-DD).
 * @param float $pontos Pontuação máxima.
 * @param string $tipo Tipo da tarefa ('tarefa' ou 'prova').
 * @return int|string O ID da nova tarefa ou string de erro.
 */
function add_tarefa(mysqli $conn, int $professor_id, int $materia_id, string $titulo, string $descricao, string $data_entrega_form, float $pontos, string $tipo) {
    // O formulário envia a data no formato YYYY-MM-DD. O campo 'data_entrega' no banco é DATE.
    // A função original estava tentando lidar com datetime-local (YYYY-MM-DDTHH:MM), o que não é o caso do input type="date".
    // Vamos garantir que a data seja apenas YYYY-MM-DD.
    
    // A data de entrada é YYYY-MM-DD (do input type="date").
    $data_entrega = $data_entrega_form; 
    
    // Validação básica de formato (opcional, mas bom)
    if (empty($data_entrega_form) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_entrega_form)) {
        return "Erro: Formato de data inválido. Esperado: YYYY-MM-DD";
    }
    
    // CORREÇÃO: A coluna 'pontos' não existe na tabela tarefas_provas, de acordo com o erro.
    // Removendo 'pontos' da query de INSERT e do bind_param.
    $sql = "INSERT INTO tarefas_provas (professor_id, materia_id, titulo, descricao, data_entrega, tipo) 
            VALUES (?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        return "Erro de preparação da consulta: " . $conn->error;
    }
    
    // Tipos: i=int, s=string. 
    // iissss: professor_id(i), materia_id(i), titulo(s), descricao(s), data_entrega(s), tipo(s)
    // Removido o bind para 'pontos' (que era 'd').
    
    // Tipos: iissss
    $stmt->bind_param("iissss", $professor_id, $materia_id, $titulo, $descricao, $data_entrega, $tipo);
    
    if ($stmt->execute()) {
        $new_id = $stmt->insert_id;
        $stmt->close();
        return $new_id;
    } else {
        $error = $stmt->error;
        $stmt->close();
        return "Erro de execução da consulta: " . $error;
    }
}


/**
 * Busca todos os alunos de uma matéria.
 * @param mysqli $conn Objeto de conexão com o banco de dados.
 * @param int $materia_id ID da matéria.
 * @return array|string Array de alunos (id, nome, rm) ou string de erro.
 */
function get_alunos_by_materia(mysqli $conn, int $materia_id) {
    // CORREÇÃO: A tabela alunos tem materia_id diretamente, não precisa de JOIN com turmas
    $sql = "SELECT id, nome, rm FROM alunos WHERE materia_id = ?";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        return "Erro de preparação da consulta: " . $conn->error;
    }
    
    $stmt->bind_param("i", $materia_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result === false) {
        $error = $stmt->error;
        $stmt->close();
        return "Erro de execução da consulta: " . $error;
    }
    
    $alunos = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $alunos;
}

/**
 * Cria registros de entrega para uma nova tarefa para todos os alunos fornecidos.
 * @param mysqli $conn Objeto de conexão com o banco de dados.
 * @param int $tarefa_id ID da tarefa.
 * @param array $alunos Array de alunos (deve conter o 'id').
 * @return bool|string True em caso de sucesso ou string de erro.
 */
function create_entregas_for_alunos(mysqli $conn, int $tarefa_id, array $alunos) {
    if (empty($alunos)) {
        return true; 
    }

    $conn->begin_transaction();

    // MELHORIA: Usar INSERT IGNORE para evitar duplicatas se a função for chamada acidentalmente mais de uma vez.
    $sql = "INSERT IGNORE INTO entregas (tarefa_id, aluno_id, status) VALUES (?, ?, 'nao_entregue')";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $conn->rollback();
        return "Erro de preparação da consulta: " . $conn->error;
    }

    // Bind do parâmetro tarefa_id fora do loop, pois é constante
    $stmt->bind_param("ii", $tarefa_id, $aluno_id);

    foreach ($alunos as $aluno) {
        $aluno_id = $aluno['id'];
        
        // CORREÇÃO: Para usar bind_param fora do loop, precisamos usar bind_param com a variável $aluno_id
        // Como o bind_param foi feito acima, o execute() usará o valor atual de $aluno_id.
        // Com INSERT IGNORE, duplicatas serão ignoradas silenciosamente
        $stmt->execute();
        // Não verificamos erro aqui porque INSERT IGNORE não gera erro em duplicatas
    }

    $stmt->close();
    $conn->commit();
    return true;
}

/**
 * Busca todas as entregas de uma tarefa.
 * @param mysqli $conn Objeto de conexão com o banco de dados.
 * @param int $tarefa_id ID da tarefa.
 * @return array|string Array de entregas ou string de erro.
 */
function get_entregas_by_tarefa(mysqli $conn, int $tarefa_id) {
    // MELHORIA: Selecionar apenas os campos da tabela 'entregas', pois o join com 'alunos' não é mais necessário aqui (feito no get_entregas.php)
    $sql = "SELECT 
                id, 
                aluno_id, 
                data_entrega, 
                arquivo_path, 
                nota,
                status
            FROM 
                entregas
            WHERE 
                tarefa_id = ?";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        return "Erro de preparação da consulta: " . $conn->error;
    }
    
    $stmt->bind_param("i", $tarefa_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result === false) {
        $error = $stmt->error;
        $stmt->close();
        return "Erro de execução da consulta: " . $error;
    }
    
    $entregas = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $entregas;
}

// Outras funções relacionadas a tarefas podem ser adicionadas aqui

/**
 * Busca todas as tarefas/provas de uma matéria e o status de entrega de um aluno.
 * @param mysqli $conn Objeto de conexão com o banco de dados.
 * @param int $aluno_id ID do aluno.
 * @param int $materia_id ID da matéria do aluno.
 * @return array|string Array de tarefas com status de entrega ou string de erro.
 */
function get_tarefas_by_aluno(mysqli $conn, int $aluno_id, int $materia_id) {
    // CORREÇÃO: A coluna 'tp.pontos' não existe na tabela tarefas_provas.
$sql = "SELECT 
	                tp.id, 
	                tp.titulo, 
	                tp.descricao, 
	                tp.data_entrega,
	                DATE_FORMAT(tp.data_entrega, '%d/%m/%Y') AS data_entrega_formatada,
	                tp.tipo,
	                m.nome AS materia_nome,
	                e.status,
	                e.data_entrega AS data_entrega_aluno,
	                e.arquivo_path,
	                e.nota
	            FROM 
	                tarefas_provas tp
	            JOIN 
	                materia m ON tp.materia_id = m.id
	            LEFT JOIN 
	                entregas e ON tp.id = e.tarefa_id AND e.aluno_id = ?
	            WHERE 
	                tp.materia_id = ?
	            ORDER BY 
	                tp.data_entrega DESC";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        return "Erro de preparação da consulta: " . $conn->error;
    }
    
    $stmt->bind_param("ii", $aluno_id, $materia_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result === false) {
        $error = $stmt->error;
        $stmt->close();
        return "Erro de execução da consulta: " . $error;
    }
    
    $tarefas = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $tarefas;
}

/**
 * Busca os detalhes de uma tarefa e o status de entrega de um aluno.
 * @param mysqli $conn Objeto de conexão com o banco de dados.
 * @param int $tarefa_id ID da tarefa.
 * @param int $aluno_id ID do aluno.
 * @return array|string Array com os detalhes da tarefa e entrega ou string de erro.
 */
function get_tarefa_detalhes_by_aluno(mysqli $conn, int $tarefa_id, int $aluno_id) {
    // CORREÇÃO: A coluna 'tp.pontos' não existe na tabela tarefas_provas.
    $sql = "SELECT 
                tp.id, 
                tp.titulo, 
                tp.descricao, 
                tp.data_entrega,
                tp.tipo,
                m.nome AS materia_nome,
                e.status,
                e.data_entrega AS data_entrega_aluno,
                e.arquivo_path,
                e.nota
            FROM 
                tarefas_provas tp
            JOIN 
                materia m ON tp.materia_id = m.id
            LEFT JOIN 
                entregas e ON tp.id = e.tarefa_id AND e.aluno_id = ?
            WHERE 
                tp.id = ?
            LIMIT 1";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        return "Erro de preparação da consulta: " . $conn->error;
    }
    
    $stmt->bind_param("ii", $aluno_id, $tarefa_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result === false) {
        $error = $stmt->error;
        $stmt->close();
        return "Erro de execução da consulta: " . $error;
    }
    
    $tarefa = $result->fetch_assoc();
    $stmt->close();
    
    return $tarefa;
}
?>