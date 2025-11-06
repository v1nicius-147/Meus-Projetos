<?php 
// CORREÇÃO: Adicionar check_session.php
include '../includes/check_session.php';
// CORREÇÃO: Caminhos de inclusão
include '../includes/header.php'; 
include '../db/conn.php'; 
require_once '../db/tarefas_functions.php'; 

// Assumindo que o professor está logado e sua ID está em sessão
// MELHORIA: Usar a variável de sessão de forma segura e verificar se existe.
$professor_id = $_SESSION['professor_id'] ?? 1; // Padrão para teste, deve ser removido em produção
$materia_id = $_SESSION['materia_id'] ?? 1; // Padrão para teste, deve ser removido em produção

// Buscar tarefas do professor
// CORREÇÃO: A função get_tarefas_by_professor foi implementada em db/tarefas_functions.php
$tarefas = get_tarefas_by_professor($conn, $professor_id);

// Buscar materias para o dropdown
$sql_materias = "SELECT id, nome FROM materia ORDER BY nome"; // MELHORIA: Selecionar apenas as colunas necessárias
$result_materias = $conn->query($sql_materias);
$materias = [];
if ($result_materias && $result_materias->num_rows > 0) {
    while ($row = $result_materias->fetch_assoc()) {
        $materias[] = $row;
    }
}
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">📋 Gerenciamento de Tarefas e Provas</h1>
        <a href="professor_dashboard.php" class="btn btn-secondary">
            ⬅️ Voltar para o Dashboard
        </a>
    </div>

    <div class="row">
        <!-- Coluna para Adicionar Nova Tarefa/Prova (30% da tela) -->
        <div class="col-md-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">➕ Adicionar Nova Tarefa/Prova</h5>
                </div>
                <div class="card-body">
                    <form id="formTarefa">
                        <div class="mb-3">
                            <label for="materia" class="form-label">Matéria:</label>
                            <select id="materia" name="materia_id" class="form-select" required>
                                <option value="">Selecione uma matéria...</option>
                                <?php foreach ($materias as $materia): ?>
                                    <option value="<?php echo $materia['id']; ?>"><?php echo htmlspecialchars($materia['nome']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="tipo" class="form-label">Tipo:</label>
                            <select id="tipo" name="tipo" class="form-select" required>
                                <option value="">Selecione...</option>
                                <option value="tarefa">Tarefa</option>
                                <option value="prova">Prova</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="titulo" class="form-label">Título:</label>
                            <input type="text" id="titulo" name="titulo" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label for="descricao" class="form-label">Descrição:</label>
                            <textarea id="descricao" name="descricao" class="form-control" rows="3"></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="dataEntrega" class="form-label">Prazo Final:</label>
                                <input type="date" id="dataEntrega" name="data_entrega" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="pontos" class="form-label">Pontos:</label>
                                <input type="number" id="pontos" name="pontos" value="10" min="1" class="form-control">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100">Adicionar</button>
                    </form>
                    <div id="formMessage" class="mt-3"></div>
                </div>
            </div>
        </div>

        <!-- Coluna para Tarefas/Provas Pendentes (70% da tela) -->
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">📌 Tarefas e Provas Pendentes</h5>
                </div>
                <div class="card-body">
                    <div id="tarefasContainer" class="row row-cols-1 row-cols-md-2 g-4">
                        <!-- O conteúdo será carregado via JavaScript -->
                        <div class="col-12">
                            <p class="text-center text-muted">Carregando...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Seção de Inspeção (Oculta por padrão) -->
    <div id="inspecaoContainer" class="card shadow-lg mt-4" style="display: none;">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0">Detalhes da Tarefa</h5>
        </div>
        <div class="card-body">
            <div id="inspecaoContent"></div>
            <button class="btn btn-secondary mt-3" id="btnVoltar">← Voltar para a Lista</button>
        </div>
    </div>
    
    <div id="formMessage" class="mt-3"></div>
</div>

<style>
    /* Estilos para o modo escuro, se aplicável */
    .dark-mode .card {
        background-color: #1e1e1e !important;
        color: #ffffff !important;
    }
    .dark-mode .card-header {
        /* Mantém as cores primárias/info, mas garante texto branco */
        color: #ffffff !important;
    }
    .dark-mode .form-control {
        background-color: #2c2c2c;
        color: #ffffff;
        border-color: #444;
    }
    .dark-mode .form-select {
        background-color: #2c2c2c;
        color: #ffffff;
        border-color: #444;
    }
    .dark-mode .text-muted {
        color: #aaa !important;
    }

    /* Estilos para os Cards de Tarefas */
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
    .dark-mode .tipo-badge.tipo-tarefa {
        background-color: #1a3c6d;
        color: #6daffc;
    }
    .dark-mode .tipo-badge.tipo-prova {
        background-color: #4e1d21;
        color: #f1787e;
    }
    .status-badge {
        font-size: 0.8rem;
        font-weight: bold;
        padding: 0.3rem 0.6rem;
        border-radius: 0.25rem;
        background-color: #28a745; /* Verde padrão */
        color: white;
    }
    .status-atrasado {
        background-color: #dc3545;
    }
    .btn-inspecionar {
        margin-top: 10px;
    }

    /* Estilos para a Seção de Inspeção */
    .inspecao-header {
        padding-bottom: 15px;
        border-bottom: 1px solid #eee;
        margin-bottom: 20px;
    }
    .inspecao-header h2 {
        font-size: 1.8rem;
        margin-bottom: 5px;
    }
    .inspecao-header .descricao {
        font-style: italic;
        color: #6c757d;
        margin-bottom: 15px;
    }
    .inspecao-header .tipo-badge {
        font-size: 1rem;
        padding: 0.4rem 0.8rem;
        margin-left: 10px;
        vertical-align: top;
    }
    .inspecao-header .stats {
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
        margin-top: 15px;
    }
    .inspecao-header .stat {
        padding: 10px 15px;
        border-radius: 5px;
        background-color: #f8f9fa;
        border: 1px solid #dee2e6;
        min-width: 150px;
        text-align: center;
    }
    .dark-mode .inspecao-header .stat {
        background-color: #2c2c2c;
        border-color: #444;
    }
    .inspecao-header .stat-label {
        display: block;
        font-size: 0.8rem;
        color: #6c757d;
        margin-bottom: 3px;
    }
    .inspecao-header .stat-value {
        font-size: 1.2rem;
        font-weight: bold;
        display: block;
    }
    .inspecao-header .stat-value.entregues { color: #198754; } /* Verde */
    .inspecao-header .stat-value.atrasadas { color: #ffc107; } /* Amarelo */
    .inspecao-header .stat-value.nao-entregues { color: #dc3545; } /* Vermelho */

    /* Estilos para a Tabela de Entregas */
    .tabela-entregas {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 8px; /* Espaçamento entre linhas */
    }
    .tabela-entregas th, .tabela-entregas td {
        padding: 12px 15px;
        text-align: left;
        vertical-align: middle;
    }
    .tabela-entregas thead th {
        background-color: #0d6efd; /* Azul primário */
        color: white;
        font-weight: 600;
        border: none;
    }
    .tabela-entregas thead th:first-child {
        border-top-left-radius: 5px;
        border-bottom-left-radius: 5px;
    }
    .tabela-entregas thead th:last-child {
        border-top-right-radius: 5px;
        border-bottom-right-radius: 5px;
    }
    .tabela-entregas tbody tr {
        background-color: #ffffff;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        transition: all 0.3s ease;
    }
    .dark-mode .tabela-entregas tbody tr {
        background-color: #1e1e1e;
        box-shadow: 0 1px 3px rgba(255,255,255,0.1);
    }
    .tabela-entregas tbody tr:hover {
        background-color: #f1f1f1;
        transform: scale(1.01);
    }
    .dark-mode .tabela-entregas tbody tr:hover {
        background-color: #2c2c2c;
    }
    .tabela-entregas tbody td {
        border: none;
    }
    .tabela-entregas tbody tr td:first-child {
        border-top-left-radius: 5px;
        border-bottom-left-radius: 5px;
    }
    .tabela-entregas tbody tr td:last-child {
        border-top-right-radius: 5px;
        border-bottom-right-radius: 5px;
    }

    /* Estilos para os Status na Tabela */
    .status-badge.status-entregue-no-prazo {
        background-color: #d1e7dd; /* Verde claro */
        color: #0f5132; /* Verde escuro */
    }
    .dark-mode .status-badge.status-entregue-no-prazo {
        background-color: #144a2c;
        color: #90ee90;
    }
    .status-badge.status-entregue-atrasado {
        background-color: #fff3cd; /* Amarelo claro */
        color: #664d03; /* Amarelo escuro */
    }
    .dark-mode .status-badge.status-entregue-atrasado {
        background-color: #4e401b;
        color: #ffeb80;
    }
    .status-badge.status-nao-entregue {
        background-color: #f8d7da; /* Vermelho claro */
        color: #842029; /* Vermelho escuro */
    }
    .dark-mode .status-badge.status-nao-entregue {
        background-color: #58151c;
        color: #f1787e;
    }
</style>

<script>
    // O JavaScript original será adaptado para o novo HTML/Bootstrap
    const professorId = <?php echo $professor_id; ?>;

    document.addEventListener('DOMContentLoaded', function() {
        loadTarefas();
        setupFormListener();
        setupVoltarListener();
    });

    function loadTarefas() {
        const container = document.getElementById('tarefasContainer');
        container.innerHTML = '<div class="col-12"><p class="text-center text-muted">Carregando...</p></div>';

        fetch(`get_tarefas.php?professor_id=${professorId}`)
            .then(response => response.json())
            .then(data => {
                container.innerHTML = ''; // Limpa o "Carregando..."
                if (data.success && data.tarefas.length > 0) {
                    data.tarefas.forEach(tarefa => {
                        const col = document.createElement('div');
                        col.className = 'col';
                        col.appendChild(createTarefaCard(tarefa));
                        container.appendChild(col);
                    });
                } else if (data.error) {
                    container.innerHTML = `<div class="col-12"><p class="text-center text-danger">Erro ao carregar tarefas: ${htmlEscape(data.error)}</p></div>`;
                } else {
                    container.innerHTML = '<div class="col-12"><p class="text-center text-muted">Nenhuma tarefa/prova encontrada.</p></div>';
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                container.innerHTML = '<div class="col-12"><p class="text-center text-danger">Erro de rede ao carregar tarefas.</p></div>';
            });
    }

    function createTarefaCard(tarefa) {
        const card = document.createElement('div');
        const tipo = tarefa.tipo || 'tarefa'; 
        card.className = `card h-100 tarefa-card ${tipo}`;
        
        // Simulação de status, o ideal é que venha do PHP
        const hoje = new Date();
        const prazo = new Date(tarefa.data_entrega);
        const atrasado = prazo < hoje;
        
        const statusClass = atrasado ? 'status-atrasado' : 'status-no-prazo';
        const statusText = atrasado ? '❌ Atrasado' : '✅ No Prazo';
        
        const dataEntrega = new Date(tarefa.data_entrega).toLocaleDateString('pt-BR');

        card.innerHTML = `
            <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start">
                    <h5 class="card-title">${htmlEscape(tarefa.titulo)}</h5>
                    <span class="tipo-badge tipo-${tipo}">${tipo.toUpperCase()}</span>
                </div>
                <h6 class="card-subtitle mb-2 text-muted">Matéria: ${htmlEscape(tarefa.materia_nome)}</h6>
                <p class="card-text">${htmlEscape(tarefa.descricao).substring(0, 80)}...</p>
                <div class="mt-auto">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge ${statusClass}">${statusText}</span>
                        <small class="text-muted">Prazo: ${dataEntrega}</small>
                    </div>
                    <button class="btn btn-sm btn-primary w-100 btn-inspecionar" onclick="inspecionar(${tarefa.id})">
                        Inspecionar Alunos (${htmlEscape(tarefa.pontos)} pts)
                    </button>
                </div>
            </div>
        `;

        return card;
    }

    function inspecionar(tarefaId) {
        const container = document.getElementById('inspecaoContainer');
        const content = document.getElementById('inspecaoContent');
        
        content.innerHTML = '<div class="text-center text-info"><div class="spinner-border text-info" role="status"><span class="visually-hidden">Carregando...</span></div> Carregando dados...</div>';
        container.style.display = 'block';

        // Oculta as seções de listagem e formulário
        document.querySelector('.row').style.display = 'none';
        
        fetch(`get_entregas.php?tarefa_id=${tarefaId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // O HTML da tabela de entregas deve vir do get_entregas.php
                    content.innerHTML = data.html; 
                } else {
                    content.innerHTML = `<div class="alert alert-danger">Erro: ${htmlEscape(data.error)}</div>`;
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                content.innerHTML = '<div class="alert alert-danger">Erro de rede ao carregar dados.</div>';
            });
    }

    function setupFormListener() {
        const form = document.getElementById('formTarefa');
        const messageDiv = document.getElementById('formMessage');

        form.addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(form);
            formData.append('professor_id', professorId);

            fetch('add_tarefa.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    messageDiv.innerHTML = `<div class="alert alert-success">${htmlEscape(data.message)}</div>`;
                    form.reset();
                    setTimeout(() => {
                        messageDiv.innerHTML = '';
                        loadTarefas();
                    }, 2000);
                } else {
                    messageDiv.innerHTML = `<div class="alert alert-danger">Erro: ${htmlEscape(data.error)}</div>`;
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                messageDiv.innerHTML = '<div class="alert alert-danger">Erro ao adicionar tarefa/prova.</div>';
            });
        });
    }

    function setupVoltarListener() {
        document.getElementById('btnVoltar').addEventListener('click', function() {
            document.getElementById('inspecaoContainer').style.display = 'none';
            // Mostra as seções de listagem e formulário
            document.querySelector('.row').style.display = 'flex'; // Volta para 'flex' por causa do Bootstrap row
        });
    }
    
    // Funções de atribuição de nota (adaptadas para Bootstrap)
    function abrirModalNota(alunoId, tarefaId, notaAtual) {
        // Implementação de um modal simples via prompt para fins de teste
        let novaNota = prompt("Atribuir nota (0-10) para o aluno ID " + alunoId + " na tarefa ID " + tarefaId + ". Nota atual: " + (notaAtual === 'null' ? '-' : notaAtual) + ". Digite a nova nota:");
        
        if (novaNota !== null) {
            novaNota = parseFloat(novaNota.replace(',', '.')); // Garante que seja um float
            if (isNaN(novaNota) || novaNota < 0 || novaNota > 10) {
                alert("Nota inválida. Por favor, insira um valor entre 0 e 10.");
                return;
            }
            
            atribuirNota(alunoId, tarefaId, novaNota);
        }
    }

    function atribuirNota(alunoId, tarefaId, nota) {
        const messageDiv = document.getElementById('formMessage'); // Usando a div de mensagem principal
        const formData = new FormData();
        formData.append('aluno_id', alunoId);
        formData.append('tarefa_id', tarefaId);
        formData.append('nota', nota);

        fetch('atribuir_nota.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                messageDiv.innerHTML = `<div class="alert alert-success">${htmlEscape(data.message)}</div>`;
                // Recarrega a inspeção para atualizar a tabela
                inspecionar(tarefaId); 
                setTimeout(() => {
                    messageDiv.innerHTML = '';
                }, 3000);
            } else {
                messageDiv.innerHTML = `<div class="alert alert-danger">Erro: ${htmlEscape(data.error)}</div>`;
            }
        })
        .catch(error => {
            console.error('Erro:', error);
            messageDiv.innerHTML = '<div class="alert alert-danger">Erro ao comunicar com o servidor para atribuir nota.</div>';
        });
    }

    function htmlEscape(text) {
        if (typeof text !== 'string') return text;
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    }
</script>

<?php
// Fechar a conexão
if (isset($conn) && $conn) {
    $conn->close();
}
// Não há footer.php, então o HTML é fechado pelo header.php
?>