<?php 
// Incluir arquivos de sessão e cabeçalho
// Inclui o arquivo de verificação de sessão do aluno
include 'check_session_aluno.php';
include '../includes/header.php'; 
include '../db/conn.php'; 
require_once '../db/tarefas_functions.php'; 

// Assumindo que o aluno está logado e sua ID e materia_id estão em sessão
$aluno_id = $_SESSION['aluno_id'] ?? 1; // Padrão para teste
$materia_id = $_SESSION['materia_id'] ?? 1; // Padrão para teste

// Buscar tarefas do aluno
// A função get_tarefas_by_aluno será implementada na próxima fase
$tarefas = get_tarefas_by_aluno($conn, $aluno_id, $materia_id);
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">📚 Minhas Tarefas e Provas</h1>
        <a href="aluno_dashboard.php" class="btn btn-secondary">
            ⬅️ Voltar para o Dashboard
        </a>
    </div>

    <div class="row">
        <!-- Coluna para a lista de tarefas -->
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">📌 Atividades Pendentes e Entregues</h5>
                </div>
                <div class="card-body">
                    <div id="tarefasContainer" class="row row-cols-1 row-cols-md-2 g-4">
                        <?php if (is_string($tarefas)): ?>
                            <div class="col-12">
                                <p class="text-center text-danger">Erro ao carregar tarefas: <?php echo htmlspecialchars($tarefas); ?></p>
                            </div>
                        <?php elseif (empty($tarefas)): ?>
                            <div class="col-12">
                                <p class="text-center text-muted">Nenhuma tarefa/prova encontrada para sua matéria.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($tarefas as $tarefa): 
                                $tipo = $tarefa['tipo'] ?? 'tarefa';
                                $status_entrega = $tarefa['status'] ?? 'nao_entregue';
                                $data_entrega_aluno = $tarefa['data_entrega_aluno'] ?? null;
                                $arquivo_path = $tarefa['arquivo_path'] ?? null;
                                $nota = $tarefa['nota'] ?? '-';

// Lógica de status visual
	                                $status_badge_class = 'bg-secondary';
	                                $status_badge_text = 'Pendente';
	                                
	                                $data_limite = strtotime($tarefa['data_entrega']);
	                                $prazo_expirado = $data_limite < time();
	                                
	                                if ($status_entrega === 'entregue_no_prazo') {
	                                    $status_badge_class = 'bg-success';
	                                    $status_badge_text = 'Entregue (No Prazo)';
	                                } elseif ($status_entrega === 'entregue_atrasado') {
	                                    $status_badge_class = 'bg-warning text-dark';
	                                    $status_badge_text = 'Entregue (Atrasado)';
	                                } elseif ($prazo_expirado) {
	                                    $status_badge_class = 'bg-danger';
	                                    $status_badge_text = 'Atrasado';
	                                } else {
	                                    // Se não entregue e não expirado, é Pendente
	                                    $status_badge_class = 'bg-info';
	                                    $status_badge_text = 'Pendente';
	                                }
                            ?>
                                <div class="col">
                                    <div class="card h-100 tarefa-card <?php echo $tipo; ?>">
                                        <div class="card-body d-flex flex-column">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <h5 class="card-title"><?php echo htmlspecialchars($tarefa['titulo']); ?></h5>
                                                <span class="tipo-badge tipo-<?php echo $tipo; ?>"><?php echo strtoupper($tipo); ?></span>
                                            </div>
                                            <h6 class="card-subtitle mb-2 text-muted">Matéria: <?php echo htmlspecialchars($tarefa['materia_nome']); ?></h6>
                                            <p class="card-text"><?php echo htmlspecialchars(substr($tarefa['descricao'], 0, 80)); ?>...</p>
                                            <div class="mt-auto">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <span class="badge <?php echo $status_badge_class; ?>"><?php echo $status_badge_text; ?></span>
                                                    <small class="text-muted">Prazo: <?php echo $tarefa['data_entrega_formatada']; ?></small>
                                                </div>
                                                <button class="btn btn-sm btn-primary w-100 btn-detalhes" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#modalDetalhes" 
                                                        data-tarefa-id="<?php echo $tarefa['id']; ?>">
                                                    Ver Detalhes e Entregar (<?php echo htmlspecialchars($tarefa['pontos'] ?? 'N/A'); ?> pts)
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Detalhes e Entrega -->
<div class="modal fade" id="modalDetalhes" tabindex="-1" aria-labelledby="modalDetalhesLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content bg-<?= $currentTheme === 'dark' ? 'dark' : 'light' ?> text-<?= $currentTheme === 'dark' ? 'light' : 'dark' ?>">
            <div class="modal-header border-<?= $currentTheme === 'dark' ? 'secondary' : 'light' ?>">
                <h5 class="modal-title" id="modalDetalhesLabel">Detalhes da Atividade</h5>
                <button type="button" class="btn-close btn-close-<?= $currentTheme === 'dark' ? 'white' : 'dark' ?>" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="modalDetalhesBody">
                <!-- Conteúdo carregado via AJAX -->
                <div class="text-center">Carregando...</div>
            </div>
            <div class="modal-footer border-<?= $currentTheme === 'dark' ? 'secondary' : 'light' ?>">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>

<style>
    /* Estilos para os Cards de Tarefas (Reutilizados do Professor) */
    .tarefa-card {
        border-left: 5px solid;
        transition: transform 0.2s;
    }
    .tarefa-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    .tarefa-card.tarefa {
        border-left-color: #0d6efd; /* Azul para Tarefa */
    }
    .tarefa-card.prova {
        border-left-color: #dc3545; /* Vermelho para Prova */
    }
    .tipo-badge {
        font-size: 0.75rem;
        padding: 0.25rem 0.5rem;
        border-radius: 0.25rem;
        font-weight: bold;
    }
    .tipo-badge.tipo-tarefa {
        background-color: #cfe2ff;
        color: #0d6efd;
    }
    .tipo-badge.tipo-prova {
        background-color: #f8d7da;
        color: #dc3545;
    }
    
    /* Correção de contraste para text-muted no modo escuro */
    body.dark-mode .text-muted {
        color: #b0b0b0 !important; /* Cinza mais claro para melhor contraste */
    }
    
    /* Adicionar estilos para dark-mode se necessário */
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const modalDetalhes = document.getElementById('modalDetalhes');
        const modalDetalhesBody = document.getElementById('modalDetalhesBody');

        modalDetalhes.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const tarefaId = button.getAttribute('data-tarefa-id');
            
            modalDetalhesBody.innerHTML = '<div class="text-center"><div class="spinner-border text-info" role="status"><span class="visually-hidden">Carregando...</span></div> Carregando detalhes...</div>';

            // Chamada AJAX para carregar os detalhes da tarefa e o formulário de entrega
            fetch(`get_tarefa_detalhes.php?tarefa_id=${tarefaId}&aluno_id=<?php echo $aluno_id; ?>`)
                .then(response => response.text())
                .then(html => {
                    modalDetalhesBody.innerHTML = html;
                    setupFormEntrega(); // Configura o listener do formulário após o carregamento
                })
                .catch(error => {
                    console.error('Erro ao carregar detalhes:', error);
                    modalDetalhesBody.innerHTML = '<div class="alert alert-danger">Erro ao carregar detalhes da tarefa.</div>';
                });
        });
    });

    function setupFormEntrega() {
        const formEntrega = document.getElementById('formEntrega');
        if (formEntrega) {
            formEntrega.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(formEntrega);
                const messageDiv = document.getElementById('entregaMessage');
                
                messageDiv.innerHTML = '<div class="text-center text-info">Enviando...</div>';

                fetch('submit_entrega.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        messageDiv.innerHTML = `<div class="alert alert-success">${data.message}</div>`;
                        // Recarregar a página ou o card da tarefa para refletir o novo status
                        setTimeout(() => {
                            window.location.reload(); 
                        }, 1500);
                    } else {
                        messageDiv.innerHTML = `<div class="alert alert-danger">Erro: ${data.error}</div>`;
                    }
                })
                .catch(error => {
                    console.error('Erro:', error);
                    messageDiv.innerHTML = '<div class="alert alert-danger">Erro de rede ao enviar a entrega.</div>';
                });
            });
        }
    }
</script>

<?php
// Fechar a conexão
if (isset($conn) && $conn) {
    $conn->close();
}
// Não há footer.php, então o HTML é fechado pelo header.php
?>