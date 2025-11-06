<?php
// CORREÇÃO: Caminhos de inclusão
require_once '../db/conn.php';
require_once '../db/functions.php';

header('Content-Type: application/json');

$response = ['success' => false, 'html' => '', 'error' => ''];

if (isset($_GET['materia_id']) && is_numeric($_GET['materia_id'])) {
    $materia_id = (int)$_GET['materia_id'];

    if ($materia_id > 0) {
        // CORREÇÃO: A função get_alunos_by_materia_id precisa ser definida em functions.php.
        // A função deve retornar um array de alunos ou uma string de erro.
        $alunos = get_alunos_by_materia_id($conn, $materia_id);

        if (is_string($alunos)) {
            $response['error'] = 'Erro ao buscar alunos: ' . $alunos;
        } elseif (!empty($alunos)) {
            // Início da tabela HTML
            // MELHORIA: Usar htmlspecialchars em todos os dados de saída.
            $html = '
                <h2 id="nomeMateria">' . htmlspecialchars($alunos[0]['nome_materia'] ?? 'Turma') . '</h2>
                <div style="overflow-x: auto;">
                <table class="tabela-alunos">
                    <thead>
                        <tr>
                            <th>Aluno</th>
                            <th>Notas</th>
                            <th>Média</th>
                            <th>Presença</th>
                            <th>Frequência</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>';

            // Preenchimento das linhas da tabela
            foreach ($alunos as $aluno) {
                // MELHORIA: Garantir que as chaves existam para evitar Notices
                $status = htmlspecialchars($aluno['status'] ?? 'N/A');
                $status_class = ($status == 'Aprovado') ? 'status-aprovado' : 'status-reprovado';
                $html .= '
                        <tr>
                            <td>' . htmlspecialchars($aluno['nome'] ?? 'N/A') . '</td>
                            <td>' . htmlspecialchars($aluno['notas'] ?? 'N/A') . '</td>
                            <td>' . htmlspecialchars($aluno['media'] ?? 'N/A') . '</td>
                            <td>' . htmlspecialchars($aluno['presenca'] ?? 'N/A') . '</td>
                            <td>' . htmlspecialchars($aluno['frequencia'] ?? 'N/A') . '</td>
                            <td class="' . $status_class . '">' . $status . '</td>
                        </tr>';
            }

            // Fim da tabela HTML
            $html .= '
                    </tbody>
                </table>
                </div>';

            $response['success'] = true;
            $response['html'] = $html;
        } else {
            $response['success'] = true;
            $response['html'] = '<p>Nenhum aluno encontrado para esta matéria.</p>';
        }
    } else {
        $response['error'] = 'ID da matéria inválido.';
    }
} else {
    $response['error'] = 'Parâmetro materia_id não fornecido.';
}

echo json_encode($response);
// CORREÇÃO: Fechar a conexão se estiver aberta
if (isset($conn) && $conn) {
    $conn->close();
}
?>