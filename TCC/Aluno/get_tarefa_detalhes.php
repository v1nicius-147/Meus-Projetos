<?php
// Inclui a verificação de sessão do aluno
include 'check_session_aluno.php';
include '../db/conn.php';
require_once '../db/tarefas_functions.php';

// Assumindo que o aluno está logado e sua ID está em sessão
$aluno_id = $_GET['aluno_id'] ?? 1; // Padrão para teste
$tarefa_id = $_GET['tarefa_id'] ?? null;

if (!$tarefa_id) {
    echo '<div class="alert alert-danger">ID da tarefa não fornecido.</div>';
    exit;
}

$tarefa = get_tarefa_detalhes_by_aluno($conn, $tarefa_id, $aluno_id);

if (is_string($tarefa)) {
    echo '<div class="alert alert-danger">Erro ao buscar detalhes da tarefa: ' . htmlspecialchars($tarefa) . '</div>';
    exit;
}

if (!$tarefa) {
    echo '<div class="alert alert-warning">Tarefa não encontrada.</div>';
    exit;
}

// Lógica de status
$data_limite = strtotime($tarefa['data_entrega']);
$data_limite_formatada = date('d/m/Y', $data_limite);
$prazo_expirado = $data_limite < time();

$status_entrega = $tarefa['status'] ?? 'nao_entregue';
$data_entrega_aluno = $tarefa['data_entrega_aluno'] ?? null;
$arquivo_path = $tarefa['arquivo_path'] ?? null;
$nota = $tarefa['nota'] ?? '-';

$status_badge_class = 'bg-secondary';
$status_badge_text = 'Pendente';

if ($status_entrega === 'entregue_no_prazo') {
    $status_badge_class = 'bg-success';
    $status_badge_text = 'Entregue (No Prazo)';
} elseif ($status_entrega === 'entregue_atrasado') {
    $status_badge_class = 'bg-warning text-dark';
    $status_badge_text = 'Entregue (Atrasado)';
} elseif ($prazo_expirado) {
    $status_badge_class = 'bg-danger';
    $status_badge_text = 'Atrasado';
}

// HTML para o modal
?>

<div class="tarefa-detalhes">
    <div class="d-flex justify-content-between align-items-start mb-3">
        <h4 class="mb-0"><?php echo htmlspecialchars($tarefa['titulo']); ?></h4>
        <span class="badge <?php echo $status_badge_class; ?>"><?php echo $status_badge_text; ?></span>
    </div>
    
    <p>Matéria: <?php echo htmlspecialchars($tarefa['materia_nome']); ?></p>
    <p>Tipo: <span class="tipo-badge tipo-<?php echo $tarefa['tipo']; ?>"><?php echo strtoupper($tarefa['tipo']); ?></span></p>
    <p>Pontuação: <?php echo htmlspecialchars($tarefa['pontos'] ?? 'N/A'); ?> pts</p>
    <p>Prazo Final: <?php echo $data_limite_formatada; ?></p>
    
    <hr>
    
    <h5>Descrição:</h5>
    <p><?php echo nl2br(htmlspecialchars($tarefa['descricao'])); ?></p>
    
    <hr>
    
    <h5>Sua Entrega:</h5>
    <div class="row">
        <div class="col-md-6">
            <p>Status: <span class="badge <?php echo $status_badge_class; ?>"><?php echo $status_badge_text; ?></span></p>
            <p>Data de Entrega: <?php echo $data_entrega_aluno ? date('d/m/Y H:i', strtotime($data_entrega_aluno)) : 'Não entregue'; ?></p>
            <p>Nota: <span class="badge bg-info"><?php echo $nota; ?></span></p>
        </div>
        <div class="col-md-6">
            <?php if ($tarefa['tipo'] === 'tarefa'): ?>
<p>Arquivo Enviado: 
	                    <?php if ($arquivo_path): ?>
	                        <a href="../<?php echo htmlspecialchars($arquivo_path); ?>" target="_blank" class="btn btn-sm btn-success">Download</a>
	                    <?php else: ?>
	                        Nenhum arquivo enviado.
	                    <?php endif; ?>
	                </p>
            <?php elseif ($tarefa['tipo'] === 'prova'): ?>
                <p>Prova: <span class="badge bg-danger">Aguardando Resposta</span></p>
            <?php endif; ?>
        </div>
    </div>
    
    <hr>
    
    <?php if ($tarefa['tipo'] === 'tarefa'): ?>
        <?php if (!$prazo_expirado || $arquivo_path): // Permite reenvio mesmo após o prazo, mas avisa ?>
            <h5><?php echo $arquivo_path ? 'Reenviar' : 'Enviar'; ?> Arquivo:</h5>
            <?php if ($prazo_expirado && !$arquivo_path): ?>
                <div class="alert alert-warning">O prazo para esta atividade expirou em <?php echo $data_limite_formatada; ?>. A entrega será marcada como **Atrasada**.</div>
            <?php endif; ?>
            
            <form id="formEntrega" enctype="multipart/form-data">
                <input type="hidden" name="tarefa_id" value="<?php echo $tarefa_id; ?>">
                <input type="hidden" name="aluno_id" value="<?php echo $aluno_id; ?>">
                
                <div class="mb-3">
                    <label for="arquivo" class="form-label">Selecione o arquivo (PDF, DOCX, ZIP, etc.):</label>
                    <input class="form-control" type="file" id="arquivo" name="arquivo" required>
                </div>
                
                <button type="submit" class="btn btn-primary">Enviar Entrega</button>
                <div id="entregaMessage" class="mt-3"></div>
            </form>
        <?php else: ?>
            <div class="alert alert-danger">O prazo para esta atividade expirou em <?php echo $data_limite_formatada; ?> e não é mais possível enviar o arquivo.</div>
        <?php endif; ?>
    <?php elseif ($tarefa['tipo'] === 'prova'): ?>
        <?php if ($status_entrega === 'nao_entregue' && !$prazo_expirado): ?>
            <div class="alert alert-info">
                Esta é uma prova. Você deve respondê-la em uma página separada.
            </div>
            <a href="responder_prova.php?tarefa_id=<?php echo $tarefa_id; ?>" class="btn btn-danger w-100">
                <i class="bi bi-pencil-square"></i> Iniciar Prova
            </a>
        <?php elseif ($status_entrega !== 'nao_entregue'): ?>
            <div class="alert alert-success">
                Prova já entregue. Aguardando correção do professor.
            </div>
        <?php else: ?>
            <div class="alert alert-danger">
                O prazo para esta prova expirou em <?php echo $data_limite_formatada; ?>.
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php
// Fechar a conexão
if (isset($conn) && $conn) {
    $conn->close();
}
?>