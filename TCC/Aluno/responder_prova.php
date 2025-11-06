<?php
// Inclui a verificação de sessão do aluno
include 'check_session_aluno.php';
include '../includes/header.php'; 
include '../db/conn.php'; 
require_once '../db/tarefas_functions.php'; 

$aluno_id = $_SESSION['aluno_id'] ?? 1;
$tarefa_id = $_GET['tarefa_id'] ?? null;

if (!$tarefa_id) {
    echo '<div class="container mt-5"><div class="alert alert-danger">ID da prova não fornecido.</div></div>';
    exit;
}

$tarefa = get_tarefa_detalhes_by_aluno($conn, $tarefa_id, $aluno_id);

if (is_string($tarefa) || !$tarefa || $tarefa['tipo'] !== 'prova') {
    echo '<div class="container mt-5"><div class="alert alert-danger">Prova inválida ou não encontrada.</div></div>';
    exit;
}

// Verifica se a prova já foi entregue
if ($tarefa['status'] !== 'nao_entregue') {
    echo '<div class="container mt-5"><div class="alert alert-info">Você já entregou esta prova. Sua nota atual é: ' . ($tarefa['nota'] ?? '-') . '</div>';
    echo '<a href="tarefas.php" class="btn btn-primary">Voltar para Tarefas</a></div>';
    exit;
}

// Verifica se o prazo expirou
$data_limite = strtotime($tarefa['data_entrega']);
if ($data_limite < time()) {
    echo '<div class="container mt-5"><div class="alert alert-danger">O prazo para esta prova expirou em ' . date('d/m/Y', $data_limite) . '. Não é mais possível responder.</div>';
    echo '<a href="tarefas.php" class="btn btn-primary">Voltar para Tarefas</a></div>';
    exit;
}

// Simulação de Perguntas (Em um sistema real, as perguntas viriam do banco de dados)
$perguntas = [
    [
        'id' => 1,
        'pergunta' => 'Qual é a capital do Brasil?',
        'opcoes' => ['Rio de Janeiro', 'São Paulo', 'Brasília', 'Salvador'],
        'tipo' => 'radio'
    ],
    [
        'id' => 2,
        'pergunta' => 'Quais linguagens de programação você conhece? (Marque todas que se aplicam)',
        'opcoes' => ['PHP', 'Python', 'JavaScript', 'Java', 'C#'],
        'tipo' => 'checkbox'
    ],
    [
        'id' => 3,
        'pergunta' => 'Explique brevemente o conceito de Orientação a Objetos.',
        'tipo' => 'textarea'
    ]
];

?>

<div class="container mt-5">
    <div class="card shadow-lg">
        <div class="card-header bg-danger text-white">
            <h3 class="mb-0">📝 Prova: <?php echo htmlspecialchars($tarefa['titulo']); ?></h3>
        </div>
        <div class="card-body">
            <p class="lead">Matéria: <?php echo htmlspecialchars($tarefa['materia_nome']); ?></p>
            <p class="text-muted">Prazo Final: <?php echo date('d/m/Y H:i', $data_limite); ?></p>
            <p class="text-muted">Pontuação Máxima: <?php echo htmlspecialchars($tarefa['pontos']); ?> pts</p>
            <hr>
            
            <form id="formProva">
                <input type="hidden" name="tarefa_id" value="<?php echo $tarefa_id; ?>">
                <input type="hidden" name="aluno_id" value="<?php echo $aluno_id; ?>">

                <?php foreach ($perguntas as $p): ?>
                    <div class="mb-4 p-3 border rounded">
                        <p class="fw-bold">Questão <?php echo $p['id']; ?>: <?php echo htmlspecialchars($p['pergunta']); ?></p>
                        
                        <?php if ($p['tipo'] === 'radio'): ?>
                            <?php foreach ($p['opcoes'] as $opcao): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="resposta_<?php echo $p['id']; ?>" id="q<?php echo $p['id']; ?>_<?php echo md5($opcao); ?>" value="<?php echo htmlspecialchars($opcao); ?>" required>
                                    <label class="form-check-label" for="q<?php echo $p['id']; ?>_<?php echo md5($opcao); ?>">
                                        <?php echo htmlspecialchars($opcao); ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php elseif ($p['tipo'] === 'checkbox'): ?>
                            <?php foreach ($p['opcoes'] as $opcao): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="resposta_<?php echo $p['id']; ?>[]" id="q<?php echo $p['id']; ?>_<?php echo md5($opcao); ?>" value="<?php echo htmlspecialchars($opcao); ?>">
                                    <label class="form-check-label" for="q<?php echo $p['id']; ?>_<?php echo md5($opcao); ?>">
                                        <?php echo htmlspecialchars($opcao); ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php elseif ($p['tipo'] === 'textarea'): ?>
                            <textarea class="form-control" name="resposta_<?php echo $p['id']; ?>" rows="4" required></textarea>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <button type="submit" class="btn btn-danger btn-lg w-100 mt-4">Finalizar e Enviar Prova</button>
                <div id="provaMessage" class="mt-3"></div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const formProva = document.getElementById('formProva');
        const messageDiv = document.getElementById('provaMessage');

        formProva.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Confirmação antes de enviar
            if (!confirm("Tem certeza que deseja finalizar e enviar a prova? Esta ação não pode ser desfeita.")) {
                return;
            }

            const formData = new FormData(formProva);
            
            messageDiv.innerHTML = '<div class="text-center text-info">Enviando prova...</div>';

            fetch('submit_prova.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    messageDiv.innerHTML = `<div class="alert alert-success">${data.message}</div>`;
                    // Redireciona para a lista de tarefas após o envio
                    setTimeout(() => {
                        window.location.href = 'tarefas.php'; 
                    }, 2000);
                } else {
                    messageDiv.innerHTML = `<div class="alert alert-danger">Erro: ${data.error}</div>`;
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                messageDiv.innerHTML = '<div class="alert alert-danger">Erro de rede ao enviar a prova.</div>';
            });
        });
    });
</script>

<?php
// Fechar a conexão
if (isset($conn) && $conn) {
    $conn->close();
}
?>
