<?php
    session_start();
    // Verifica se o usuário está logado e é aluno
    if (!isset($_SESSION['logged_in']) || $_SESSION['perfil'] !== 'aluno') {
        header('Location: ../index.php'); // Redireciona para a raiz do TCC
        exit;
    }

    // Inclui o header.php que contém o início do HTML, CSS e a lógica do tema
    // Assumindo que o arquivo está em TCC/Aluno/advertencias.php, o caminho é ../includes/header.php
    $page_title = 'Minhas Advertências';
    include '../includes/header.php';
    
    // Inclui a conexão com o banco
    include '../db/conn.php';
    
    // ID do aluno logado
    $aluno_id = $_SESSION['usuario_id'];

    // Prepara e executa a consulta ao banco de dados
    $sql = "SELECT * FROM advertencias WHERE aluno_id = ? ORDER BY data_advertencia DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $aluno_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Armazena todas as advertências em um array para reuso e contagem
    $advertencias = [];
    while ($row = $result->fetch_assoc()) {
        // Simulação da coluna 'gravidade' se ela não existir no banco
        // Alterna entre 'leve', 'media' e 'grave' para demonstração do destaque visual
        // NOTE: Se a coluna 'gravidade' existir no BD, esta simulação deve ser removida.
        $row['gravidade'] = match (($row['id'] % 3)) {
            0 => 'grave',
            1 => 'media',
            default => 'leve',
        };
        $advertencias[] = $row;
    }
    
    $total_advertencias = count($advertencias);
    
    // Fecha a conexão
    if (isset($conn)) {
        $conn->close();
    }
?>

    <style>
        /* Estilos de Destaque de Gravidade para Dark Mode */
        
        
        /* Estilos de Padronização */
        .card {
            border-radius: 0.75rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border: none;
        }

        /* Cabeçalho do Card (Tema Advertências - VERMELHO) */
        .card-header {
            background-color: #dc3545; /* Vermelho Danger do Bootstrap */
            color: #ffffff;
            font-size: 1.1rem;
            font-weight: 600;
            border-top-left-radius: 0.75rem !important;
            border-top-right-radius: 0.75rem !important;
            border-bottom: none;
        }
        
        /* Estilos para Modo Escuro */
        .dark-mode .card {
            background-color: #1e1e1e !important;
            color: #ffffff !important;
        }
        
        .dark-mode .card-header {
            color: #ffffff !important;
        }
        
        .dark-mode .form-select, .dark-mode .form-control {
            background-color: #2c2c2c;
            color: #ffffff;
            border-color: #444;
        }
        
        .dark-mode .form-select option {
            background-color: #2c2c2c;
            color: #ffffff;
        }
        
        .dark-mode .text-muted {
            color: #aaa !important;
        }
        
        /* Adaptação da Tabela para o Estilo do Card Escuro */
        .table {
            color: #212529; /* Padrão claro */
        }
        
        .dark-mode .table {
            color: #ffffff;
        }
        
        /* Cabeçalho da tabela em destaque vermelho no dark mode */
        .dark-mode .table thead {
            background-color: #dc3545 !important;
        }

        .dark-mode .table thead th {
            color: #ffffff;
        }
        
        /* Garante que o fundo base da linha seja escuro */
        .dark-mode .table > :not(caption) > * > * {
            background-color: #1e1e1e !important;
        }
        
        /* Garante que as linhas alternadas sejam mais escuras */
        .dark-mode .table-striped > tbody > tr:nth-of-type(odd) > * {
            background-color: #252525 !important;
        }
        
        /* Prioridade para as cores de gravidade no dark mode */
        .dark-mode tr.table-light-dark > * {
            --bs-table-bg: #1e4620 !important;
            --bs-table-color: #c3e6cb !important;
        }
        .dark-mode tr.table-warning-dark > * {
            --bs-table-bg: #493b00 !important;
            --bs-table-color: #ffecb5 !important;
        }
        .dark-mode tr.table-danger-dark > * {
            --bs-table-bg: #491217 !important;
            --bs-table-color: #f5c6cb !important;
        }
        
      
        
        .dark-mode .table tbody tr {
            border-bottom: 1px solid #3a3a3a;
        }
        
        
        /* Estilo do Botão Voltar (Estilo exato da última imagem) */
        .btn-voltar {
            background-color: #6c757d;
            color: #ffffff;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-size: 1rem;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }

        .btn-voltar:hover {
            background-color: #5a6268;
            color: #ffffff;
        }
        
        .btn-voltar .emoji-icon {
            margin-right: 0.5rem;
            font-size: 1.2rem;
            line-height: 1;
        }
        
        .dark-mode .btn-voltar {
            background-color: #6c757d;
            color: #ffffff;
        }

        .dark-mode .btn-voltar:hover {
            background-color: #5a6268;
            color: #ffffff;
        }

    </style>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">
                <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
                Minhas Advertências
            </h1>
            <div>
                <!-- O botão de tema já está no header.php -->
                <a href="aluno_dashboard.php" class="btn btn-voltar">
                    <span class="emoji-icon">⬅️</span> Voltar para o Dashboard
                </a>
            </div>
        </div>

        <!-- Card para Exibição de Advertências -->
        <div class="card shadow-sm mb-4">
            <!-- Contador de Advertências no Header do Card -->
            <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Histórico de Advertências</h5>
                <span class="badge bg-light text-danger fs-6">Total: <?= $total_advertencias; ?></span>
            </div>
            <div class="card-body">
                <?php if ($total_advertencias > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th style="width: 5%;">#</th>
                                    <th style="width: 15%;">Data</th>
                                    <th style="width: 60%;">Motivo</th>
                                    <th style="width: 20%;">Gravidade</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $contador = 1;
                                foreach ($advertencias as $row):
                                    // Determina a classe de cor do Bootstrap para o modo claro
                                    $classe_gravidade = match ($row['gravidade']) {
                                        'grave' => 'table-danger',
                                        'media' => 'table-warning',
                                        default => 'table-light', // 'leve'
                                    };
                                    
                                    // Determina a classe de cor para o modo escuro (customizada no CSS)
                                    $classe_gravidade_dark = match ($row['gravidade']) {
                                        'grave' => 'table-danger-dark',
                                        'media' => 'table-warning-dark',
                                        default => 'table-light-dark', // 'leve'
                                    };
                                    
                                    // Determina a cor do badge de gravidade
                                    $badge_color = match ($row['gravidade']) {
                                        'grave' => 'danger',
                                        'media' => 'warning',
                                        default => 'success', // 'leve'
                                    };
                                ?>
                                    <tr class="<?= $classe_gravidade; ?> <?= $classe_gravidade_dark; ?>">
                                        <td><?= $contador++; ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($row['data_advertencia'])); ?></td>
                                        <td><?= htmlspecialchars($row['motivo']); ?></td>
                                        <td>
                                            <span class="badge bg-<?= $badge_color; ?>">
                                                <?= ucfirst($row['gravidade']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted">Nenhuma advertência registrada. Continue assim!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>