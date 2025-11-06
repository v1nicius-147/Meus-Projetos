<?php
    // Ativar exibição de erros (para debug)
    error_reporting(E_ALL);
    ini_set('display_errors', 1);

    // Incluir verificação de sessão e header
    include("../includes/check_session.php"); 
    include("../includes/header.php");
?>
<div class="container mt-5">
    <h1 class="mb-5 text-center text-primary">Painel do Professor</h1>

    <!-- Layout de Grid para os Cards -->
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
        
        <!-- Turmas (Materias) -->
        <div class="col">
            <div class="card h-100 shadow-lg border-primary">
                <div class="card-body text-center d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="card-title text-primary"><i class="bi bi-people-fill me-2"></i> Turmas</h5>
                        <p class="card-text text-muted">Visualize e gerencie suas turmas e alunos.</p>
                    </div>
                    <a href="Materias.php" class="btn btn-outline-primary mt-3">Acessar</a>
                </div>
            </div>
        </div>

        <!-- Notas (Tarefas) -->
        <div class="col">
            <div class="card h-100 shadow-lg border-success">
                <div class="card-body text-center d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="card-title text-success"><i class="bi bi-journal-check me-2"></i> Notas</h5>
                        <p class="card-text text-muted">Registre e acompanhe as notas dos alunos (Tarefas/Provas).</p>
                    </div>
                    <a href="Tarefas.php" class="btn btn-outline-success mt-3">Acessar</a>
                </div>
            </div>
        </div>

        <!-- Advertências -->
        <div class="col">
            <div class="card h-100 shadow-lg border-danger">
                <div class="card-body text-center d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="card-title text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i> Advertências</h5>
                        <p class="card-text text-muted">Veja e registre advertências dos alunos.</p>
                    </div>
                    <a href="Advertencias.php" class="btn btn-outline-danger mt-3">Acessar</a>
                </div>
            </div>
        </div>

        <!-- Sugestões -->
        <div class="col">
            <div class="card h-100 shadow-lg border-info">
                <div class="card-body text-center d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="card-title text-info"><i class="bi bi-lightbulb-fill me-2"></i> Sugestões</h5>
                        <p class="card-text text-muted">Veja as sugestões enviadas pelos alunos.</p>
                    </div>
                    <a href="SugestoesProfe.php" class="btn btn-outline-info mt-3">Acessar</a>
                </div>
            </div>
        </div>
        
        <!-- Sair -->
        <div class="col">
            <div class="card h-100 shadow-lg border-secondary">
                <div class="card-body text-center d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="card-title text-secondary"><i class="bi bi-box-arrow-right me-2"></i> Sair</h5>
                        <p class="card-text text-muted">Desconecte-se do sistema de forma segura.</p>
                    </div>
                    <a href="logout.php" class="btn btn-danger mt-3">Sair</a>
                </div>
            </div>
        </div>
        
        <!-- Card Vazio para manter o layout de grid (se houver 5 cards) -->
        <?php if (5 % 3 != 0): ?>
            <!-- <div class="col d-none d-lg-block"></div> -->
        <?php endif; ?>
    </div>
</div>

<style>
    /* Estilos para o modo escuro (garantindo que os cards fiquem visíveis) */
    .dark-mode .card {
        background-color: #1e1e1e !important;
        color: #ffffff !important;
        border: 1px solid #333 !important;
    }
    .dark-mode .card-text.text-muted {
        color: #aaa !important;
    }
    /* Cores dos ícones */
    .text-primary { color: #0d6efd !important; }
    .text-success { color: #198754 !important; }
    .text-danger { color: #dc3545 !important; }
    .text-info { color: #0dcaf0 !important; }
    .text-secondary { color: #6c757d !important; }
</style>

<?php
    // Incluir footer (se existir)
    if (file_exists("../includes/footer.php")) {
        include("../includes/footer.php");
    } else {
        echo "</body></html>";
    }
?>