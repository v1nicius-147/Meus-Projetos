<?php
    session_start();
    // Verifica se o usuário está logado e é aluno
    if (!isset($_SESSION['logged_in']) || $_SESSION['perfil'] !== 'aluno') {
        header('Location: ../index.php');
        exit;
    }
    
    include '../db/conn.php';
    
    $page_title = 'Cardápio da Semana';
    include '../includes/header.php';

    $aluno_id = $_SESSION['usuario_id'];
    $message = '';
    $alert_type = '';

    // Lógica de Votação e Alteração de Voto
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cardapio_id']) && isset($_POST['voto'])) {
        $cardapio_id = $_POST['cardapio_id'];
        $voto = $_POST['voto']; // 'bom' ou 'ruim'

        // 1. Verifica se o aluno já votou
        // ATENÇÃO: Usando o nome da tabela CORRETO: votos_cardapio
        $stmt = $conn->prepare("SELECT id, voto FROM votos_cardapio WHERE aluno_id = ? AND cardapio_id = ?");
        $stmt->bind_param("ii", $aluno_id, $cardapio_id);
        $stmt->execute();
        $check_vote = $stmt->get_result();

        if ($check_vote->num_rows > 0) {
            // Se já votou, ATUALIZA o voto
            $voto_data = $check_vote->fetch_assoc();
            $voto_id = $voto_data['id'];
            
            // Verifica se o voto é diferente para evitar UPDATE desnecessário
            if ($voto_data['voto'] !== $voto) {
                // ATENÇÃO: Usando o nome da tabela CORRETO: votos_cardapio
                $stmt = $conn->prepare("UPDATE votos_cardapio SET voto = ? WHERE id = ?");
                $stmt->bind_param("si", $voto, $voto_id);
                
                if ($stmt->execute()) {
                    $message = "Seu voto foi **alterado** com sucesso para '{$voto}'!";
                    $alert_type = 'info';
                } else {
                    $message = "Erro ao alterar seu voto. Tente novamente.";
                    $alert_type = 'danger';
                }
            } else {
                $message = "Seu voto já estava registrado como '{$voto}'. Nenhuma alteração foi feita.";
                $alert_type = 'warning';
            }
        } else {
            // Se não votou, INSERE o voto
            // ATENÇÃO: Usando o nome da tabela CORRETO: votos_cardapio
            $stmt = $conn->prepare("INSERT INTO votos_cardapio (aluno_id, cardapio_id, voto) VALUES (?, ?, ?)");
            $stmt->bind_param("iis", $aluno_id, $cardapio_id, $voto);
            
            if ($stmt->execute()) {
                $message = "Seu voto foi **registrado** com sucesso para '{$voto}'!";
                $alert_type = 'success';
            } else {
                $message = "Erro ao registrar seu voto. Tente novamente.";
                $alert_type = 'danger';
            }
        }
    }

    // Query para buscar os cardápios da semana e o voto do aluno
    $sql = "
        SELECT 
            c.*, 
            v.voto AS meu_voto,
            -- ATENÇÃO: Usando o nome da tabela CORRETO: votos_cardapio
            (SELECT COUNT(*) FROM votos_cardapio WHERE cardapio_id = c.id AND voto = 'bom') AS votos_bom,
            (SELECT COUNT(*) FROM votos_cardapio WHERE cardapio_id = c.id AND voto = 'ruim') AS votos_ruim
        FROM 
            cardapio c
        LEFT JOIN 
            -- ATENÇÃO: Usando o nome da tabela CORRETO: votos_cardapio
            votos_cardapio v ON c.id = v.cardapio_id AND v.aluno_id = ?
        ORDER BY 
            c.data DESC 
        LIMIT 7
    ";
    $stmt_cardapios = $conn->prepare($sql);
    $stmt_cardapios->bind_param("i", $aluno_id);
    $stmt_cardapios->execute();
    $cardapios = $stmt_cardapios->get_result();
    
    // Fecha a conexão
    if (isset($conn)) {
        $conn->close();
    }
?>

    <style>
        /* Estilos do Materias.php e Advertencias.php */
        .card {
            border-radius: 0.75rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border: none;
            transition: transform 0.2s;
        }
        
        .card:hover {
            transform: translateY(-3px);
        }

        /* CORREÇÃO: Cabeçalho do Card (Estilo Cardapio - VERDE) */
        .card-header {
            background-color: #198754; /* Verde Sucesso do Bootstrap */
            color: #ffffff;
            font-size: 1.1rem;
            font-weight: 600;
            border-top-left-radius: 0.75rem !important;
            border-top-right-radius: 0.75rem !important;
            border-bottom: none;
        }
        
        /* Estilos do Materias.php para Modo Escuro */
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
        
        /* Melhorias no Layout do Cardápio */
        .card-body h5.prato-principal {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: #dc3545; /* Vermelho para destaque */
        }
        
        .dark-mode .card-body h5.prato-principal {
            color: #ffc107; /* Amarelo para destaque no escuro */
        }
        
        .card-body p {
            margin-bottom: 0.5rem;
            font-size: 1rem;
        }
        
        .card-body strong {
            color: #198754; /* Verde para as categorias */
        }
        
        .dark-mode .card-body strong {
            color: #90ee90; /* Verde claro para as categorias */
        }
        
        .voto-container {
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .dark-mode .voto-container {
            border-top: 1px solid #444;
        }
        
        /* Estilo para o voto já registrado */
        .voto-registrado {
            font-weight: 600;
            padding: 0.5rem 1rem;
            border-radius: 0.3rem;
        }
        
        .voto-registrado.bom {
            color: #155724;
            background-color: #d4edda;
        }
        
        .voto-registrado.ruim {
            color: #721c24;
            background-color: #f8d7da;
        }
        
        .dark-mode .voto-registrado.bom {
            color: #c3e6cb;
            background-color: #1e4620;
        }
        
        .dark-mode .voto-registrado.ruim {
            color: #f5c6cb;
            background-color: #491217;
        }

    </style>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">
                <i class="bi bi-egg-fried me-2 text-success"></i>
                Cardápio da Semana
            </h1>
            <div>
                <!-- O botão de tema já está no header.php -->
                <a href="aluno_dashboard.php" class="btn btn-voltar">
                    <span class="emoji-icon">⬅️</span> Voltar para o Dashboard
                </a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $alert_type; ?> alert-dismissible fade show" role="alert">
                <?= $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($cardapios->num_rows > 0): ?>
            <?php while ($c = $cardapios->fetch_assoc()): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">📅 Cardápio de <?= date('d/m/Y', strtotime($c['data'])); ?></h5>
                    </div>
                    <div class="card-body">
                        <h5 class="prato-principal">
                            <?= htmlspecialchars($c['prato_principal']); ?>
                        </h5>
                        
                        <?php 
                            // ATENÇÃO: Usando a coluna CORRETA: prato_vegetariano
                            if (isset($c['prato_vegetariano']) && !empty($c['prato_vegetariano'])): 
                        ?>
                            <p><strong>Prato Vegetariano:</strong> <?= htmlspecialchars($c['prato_vegetariano']); ?></p>
                        <?php endif; ?>
                        
                        <!-- Colunas salada e sobremesa removidas conforme a estrutura do banco de dados -->
                        
                        <div class="voto-container">
                            <?php if (isset($c['meu_voto'])): ?>
                                <div class="d-flex flex-column flex-md-row align-items-center">
                                    <span class="voto-registrado <?= htmlspecialchars($c['meu_voto']); ?> me-md-3 mb-2 mb-md-0">
                                        Você votou: <?= $c['meu_voto'] === 'bom' ? '👍 Bom' : '👎 Ruim'; ?>
                                    </span>
                                    
                                    <!-- Botões de Alterar Voto -->
                                    <div class="btn-group" role="group">
                                        <form method="POST" class="d-inline-block">
                                            <input type="hidden" name="cardapio_id" value="<?= $c['id']; ?>">
                                            <input type="hidden" name="voto" value="bom">
                                            <button type="submit" class="btn btn-sm btn-outline-success">Alterar para 👍 Bom</button>
                                        </form>
                                        <form method="POST" class="d-inline-block">
                                            <input type="hidden" name="cardapio_id" value="<?= $c['id']; ?>">
                                            <input type="hidden" name="voto" value="ruim">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Alterar para 👎 Ruim</button>
                                        </form>
                                    </div>
                                </div>
                            <?php else: ?>
                                <!-- Botões de Votação Inicial -->
                                <div class="d-flex align-items-center">
                                    <small class="text-muted me-3">Vote na refeição de hoje:</small>
                                    <form method="POST" class="d-flex gap-2">
                                        <input type="hidden" name="cardapio_id" value="<?= $c['id']; ?>">
                                        <button name="voto" value="bom" class="btn btn-sm btn-success">👍 Bom</button>
                                        <button name="voto" value="ruim" class="btn btn-sm btn-danger">👎 Ruim</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Contagem de Votos (Adicionado para mais funcionalidade) -->
                            <small class="text-muted">
                                Votos: 
                                <span class="text-success"><?= $c['votos_bom']; ?> 👍</span> / 
                                <span class="text-danger"><?= $c['votos_ruim']; ?> 👎</span>
                            </small>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="alert alert-warning text-center" role="alert">
                Nenhum cardápio disponível para esta semana.
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>