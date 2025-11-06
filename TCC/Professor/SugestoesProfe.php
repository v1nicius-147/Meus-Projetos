<?php 
include '../includes/header.php'; 
include '../db/conn.php';

// Verifica se a conexão foi estabelecida antes de prosseguir
if (!isset($conn) || $conn->connect_error) {
    die("Erro: Conexão com o banco de dados não estabelecida.");
}

// Buscar todas as sugestões enviadas pelos alunos
// Coluna 'conteudo' confirmada na última imagem do banco de dados
$sql = "SELECT s.id, s.conteudo, s.data_envio, a.nome as aluno_nome 
        FROM sugestoes s 
        INNER JOIN alunos a ON s.aluno_id = a.id 
        ORDER BY s.data_envio DESC";

$result = $conn->query($sql);

// Verifica se a query falhou
if ($result === false) {
    die("ERRO SQL: " . $conn->error . " Query: " . $sql);
}

?>

<div class="container mt-4">
    <!-- Título e Botão de Voltar -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0 text-info">💬 Sugestões dos Alunos</h1>
        <a href="professor_dashboard.php" class="btn btn-secondary">
            ⬅️ Voltar para o Dashboard
        </a>
    </div>

    <!-- Card Principal para a Tabela de Sugestões -->
    <div class="card shadow-sm">
        <div class="card-header bg-info text-white">
            <h5 class="mb-0">Sugestões Recebidas</h5>
        </div>
        <div class="card-body">
            <?php if ($result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 5%;">ID</th>
                                <th style="width: 20%;">Aluno</th>
                                <th style="width: 55%;">Sugestão</th>
                                <th style="width: 20%;">Data de Envio</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['id']); ?></td>
                                    <td><?php echo htmlspecialchars($row['aluno_nome']); ?></td>
                                    <!-- Exibe o conteúdo da coluna 'conteudo' -->
                                    <td><?php echo nl2br(htmlspecialchars($row['conteudo'])); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($row['data_envio'])); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center">
                    Nenhuma sugestão foi enviada ainda.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
// Fecha a conexão
if (isset($conn)) {
    $conn->close();
}
// Não há footer.php, então o HTML é fechado pelo header.php
?>