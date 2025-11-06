<?php
// Arquivo: Professor/Advertencias.php

// CORREÇÃO: Usar o check_session.php para verificar a sessão do professor
include("../includes/check_session.php"); 
include("../includes/header.php");
include("../db/conn.php"); // Incluir a conexão para operações de banco de dados
include("../db/functions.php"); // Incluir funções gerais, onde add_advertencia e get_advertencias estão

// Inicialização de variáveis de mensagem
$mensagem_sucesso = null;
$mensagem_erro = null;

// Lógica de processamento de formulário para adicionar advertência
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_advertencia') {
    $aluno_id = filter_input(INPUT_POST, 'aluno_id', FILTER_VALIDATE_INT);
    $motivo = filter_input(INPUT_POST, 'motivo', FILTER_SANITIZE_SPECIAL_CHARS);
    // Assumindo que o ID do professor está na sessão
    $professor_id = $_SESSION['professor_id'] ?? null; 

    if ($aluno_id && $motivo && $professor_id) {
        // MELHORIA: A função add_advertencia deve ser definida em functions.php
        $result = add_advertencia($conn, $aluno_id, $motivo, $professor_id);
        
        if ($result === true) {
            $mensagem_sucesso = "Advertência registrada com sucesso!";
        } else {
            // Se for uma string, é um erro
            $mensagem_erro = "Erro ao registrar advertência: " . $result;
        }
    } else {
        $mensagem_erro = "Dados incompletos ou inválidos para registrar a advertência. Verifique o ID do aluno.";
    }
}

// Lógica para buscar advertências
// MELHORIA: A função get_advertencias deve ser definida em functions.php
$advertencias = get_advertencias($conn); 
if (is_string($advertencias)) {
    $mensagem_erro = $advertencias; // Se for string, é um erro retornado pela função
    $advertencias = [];
}
?>

<div class="container mt-4">
    <!-- Título e Botão de Voltar -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0 text-danger">⚠️ Registro e Consulta de Advertências</h1>
        <a href="professor_dashboard.php" class="btn btn-secondary">
            ⬅️ Voltar para o Dashboard
        </a>
    </div>

    <?php if (isset($mensagem_sucesso)): ?>
        <div class="alert alert-success" role="alert">
            <?php echo htmlspecialchars($mensagem_sucesso); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($mensagem_erro)): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo htmlspecialchars($mensagem_erro); ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Coluna para Adicionar Advertência (40% da tela) -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0">Registrar Nova Advertência</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="add_advertencia">
                        <div class="mb-3">
                            <label for="aluno_id" class="form-label">ID do Aluno</label>
                            <input type="number" class="form-control" id="aluno_id" name="aluno_id" required min="1">
                            <small class="form-text text-muted">Insira o ID do aluno.</small>
                        </div>
                        <div class="mb-3">
                            <label for="motivo" class="form-label">Motivo da Advertência</label>
                            <textarea class="form-control" id="motivo" name="motivo" rows="4" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-danger w-100">Registrar Advertência</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Coluna para Tabela de Advertências (60% da tela) -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0">Advertências Recentes <span class="badge bg-dark"><?php echo count($advertencias); ?></span></h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Aluno</th>
                                    <th>Motivo</th>
                                    <th>Data</th>
                                    <th>Professor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                if (!empty($advertencias)) {
                                    foreach ($advertencias as $adv) {
                                        echo "<tr>";
                                        echo "<td>" . htmlspecialchars($adv['id']) . "</td>";
                                        // MELHORIA: Assumindo que 'aluno_nome' e 'professor_nome' vêm do JOIN na função get_advertencias
                                        echo "<td>" . htmlspecialchars($adv['aluno_nome'] ?? 'N/A') . "</td>"; 
                                        echo "<td>" . htmlspecialchars($adv['motivo']) . "</td>";
                                        echo "<td>" . htmlspecialchars(date('d/m/Y H:i', strtotime($adv['data_advertencia']))) . "</td>";
                                        echo "<td>" . htmlspecialchars($adv['professor_nome'] ?? 'N/A') . "</td>"; 
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='5' class='text-center'>Nenhuma advertência registrada.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
if (isset($conn) && $conn) {
    $conn->close();
}
?>