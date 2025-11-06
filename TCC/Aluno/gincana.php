<?php
    session_start();
    // Verifica se o usuário está logado e é aluno
    if (!isset($_SESSION['logged_in']) || $_SESSION['perfil'] !== 'aluno') {
        header('Location: ../index.php'); // Redireciona para a raiz do TCC
        exit;
    }
    
    // Previne que a página seja armazenada em cache pelo navegador
    header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
    header("Pragma: no-cache"); // HTTP 1.0.
    header("Expires: 0"); // Proxies.
    
    // Inclui a conexão com o banco
    include '../db/conn.php';
    
// Inclui o header.php que contém o início do HTML, CSS e a lógica do tema
// A inclusão foi movida para depois do bloco AJAX para evitar que o HTML seja retornado
// em requisições que esperam JSON.
$page_title = 'Gincana Escolar';
    
    // ====== NOVAS FUNCIONALIDADES ======
    
    // 1. Filtro por curso (se fornecido)
    $filtro_curso = isset($_GET['curso']) ? $_GET['curso'] : '';
    
    // 2. Busca de provas (se fornecido)
    $busca_prova = isset($_GET['busca']) ? $_GET['busca'] : '';
    
    // 3. Paginação para provas
    $provas_por_pagina = 5;
    $pagina_atual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
    $offset = ($pagina_atual - 1) * $provas_por_pagina;
    
    // Query para placar (assumindo que a coluna 'turma' na verdade representa o curso)
    $sql_placar = "SELECT turma AS curso, SUM(pontos) AS total FROM gincana_placar GROUP BY turma ORDER BY total DESC";
    $placar = $conn->query($sql_placar);

    // Query para obter todos os cursos (para o filtro)
    $sql_cursos = "SELECT DISTINCT turma AS curso FROM gincana_placar ORDER BY turma";
    $cursos_result = $conn->query($sql_cursos);
    
    // Query para provas com filtros e paginação
    $sql_provas = "SELECT * FROM gincana_provas WHERE 1=1";
    $params = [];
    $types = "";
    
    // Aplicar filtro de curso
    if (!empty($filtro_curso)) {
        $sql_provas .= " AND turma = ?";
        $params[] = $filtro_curso;
        $types .= "s";
    }
    
    // Aplicar busca de prova
    if (!empty($busca_prova)) {
        $sql_provas .= " AND prova LIKE ?";
        $params[] = "%$busca_prova%";
        $types .= "s";
    }
    
    // Contar total de provas para paginação
    $sql_count = str_replace("*", "COUNT(*) as total", $sql_provas);
    if (!empty($params)) {
        $stmt_count = $conn->prepare($sql_count);
        $stmt_count->bind_param($types, ...$params);
        $stmt_count->execute();
        $count_result = $stmt_count->get_result();
        $total_provas = $count_result->fetch_assoc()['total'];
        $stmt_count->close();
    } else {
        $count_result = $conn->query($sql_count);
        $total_provas = $count_result->fetch_assoc()['total'];
    }
    
    $total_paginas = ceil($total_provas / $provas_por_pagina);
    
    // Adicionar ordenação e paginação
    $sql_provas .= " ORDER BY data DESC LIMIT ? OFFSET ?";
    $params[] = $provas_por_pagina;
    $params[] = $offset;
    $types .= "ii";
    
    // Executar query de provas
    if (!empty($params)) {
        $stmt_provas = $conn->prepare($sql_provas);
        $stmt_provas->bind_param($types, ...$params);
        $stmt_provas->execute();
        $provas = $stmt_provas->get_result();
    } else {
        $provas = $conn->query($sql_provas);
    }
    
    // ====== NOVA LÓGICA: RETORNO AJAX PARA DETALHES DA PROVA ======
    if (isset($_GET['action']) && $_GET['action'] === 'get_resultado_prova' && isset($_GET['prova_id'])) {
        header('Content-Type: application/json');
        
        $prova_id = (int)$_GET['prova_id'];
        
        // Verifica se a conexão com o banco falhou
        if ($conn->connect_error) {
            http_response_code(500);
            echo json_encode(['error' => 'Falha na conexão com o banco de dados.']);
            exit;
        }

        $sql_resultado = "SELECT curso, colocacao, pontos_ganhos FROM gincana_resultado_prova WHERE prova_id = ? ORDER BY colocacao ASC";
        $stmt_resultado = $conn->prepare($sql_resultado);
        
        // Verifica se a query falhou (ex: tabela não existe)
        if ($stmt_resultado === false) {
            http_response_code(500);
            echo json_encode(['error' => 'Erro na preparação da query SQL. Verifique se a tabela gincana_resultado_prova foi criada corretamente. Detalhes: ' . $conn->error]);
            exit;
        }

        $stmt_resultado->bind_param("i", $prova_id);
        $stmt_resultado->execute();
        $resultado = $stmt_resultado->get_result()->fetch_all(MYSQLI_ASSOC);
        
        echo json_encode($resultado);
        exit;
    }
    // =============================================================
    
    // Inclui o header.php que contém o início do HTML, CSS e a lógica do tema
    include '../includes/header.php';
    
    // ====== ESTATÍSTICAS ADICIONAIS ======
    
    // Total de pontos distribuídos
    $sql_total_pontos = "SELECT SUM(pontos) as total FROM gincana_placar";
    $total_pontos_result = $conn->query($sql_total_pontos);
    $total_pontos = $total_pontos_result->fetch_assoc()['total'] ?? 0;
    
    // Número de cursos participantes
    $sql_num_cursos = "SELECT COUNT(DISTINCT turma) as total FROM gincana_placar";
    $num_cursos_result = $conn->query($sql_num_cursos);
    $num_cursos = $num_cursos_result->fetch_assoc()['total'] ?? 0;
    
    // Número de provas realizadas
    $sql_num_provas = "SELECT COUNT(*) as total FROM gincana_provas";
    $num_provas_result = $conn->query($sql_num_provas);
    $num_provas = $num_provas_result->fetch_assoc()['total'] ?? 0;
    
    // ID do aluno logado (Assumindo que está na sessão)
    $aluno_id = isset($_SESSION['aluno_id']) ? (int)$_SESSION['aluno_id'] : null;
    $curso_aluno = null;
    $posicao_curso = null;
    $pontos_curso = 0;
    
    // 1. Buscar o curso do aluno no banco de dados (tabela 'alunos')
    if ($aluno_id) {
        $stmt_curso = $conn->prepare("SELECT curso FROM alunos WHERE id = ?");
        $stmt_curso->bind_param("i", $aluno_id);
        $stmt_curso->execute();
        $result_curso = $stmt_curso->get_result();
        
        if ($result_curso->num_rows > 0) {
            $curso_aluno = $result_curso->fetch_assoc()['curso'];
        }
        $stmt_curso->close();
    }
    
    // 2. Calcular a posição do curso do aluno (se o curso foi encontrado)
    if ($curso_aluno) {
        // Buscar posição e pontos do curso do aluno
        $sql_posicao = "SELECT turma AS curso, SUM(pontos) AS total FROM gincana_placar GROUP BY turma ORDER BY total DESC";
        $posicao_result = $conn->query($sql_posicao);
        $pos = 1;
        while ($row = $posicao_result->fetch_assoc()) {
            if ($row['curso'] === $curso_aluno) {
                $posicao_curso = $pos;
                $pontos_curso = $row['total'];
                break;
            }
            $pos++;
        }
    }
    
    // Função para obter emoji do curso
    function getCursoEmoji($curso) {
        $curso_lower = strtolower($curso);
        if (strpos($curso_lower, 'desenvolvimento') !== false || strpos($curso_lower, 'sistemas') !== false || strpos($curso_lower, 'ds') !== false) {
            return '💻';
        } elseif (strpos($curso_lower, 'nutrição') !== false || strpos($curso_lower, 'nutricao') !== false) {
            return '🍎';
        } elseif (strpos($curso_lower, 'química') !== false || strpos($curso_lower, 'quimica') !== false) {
            return '⚗️';
        } elseif (strpos($curso_lower, 'meio ambiente') !== false || strpos($curso_lower, 'ambiental') !== false) {
            return '🌱';
        } elseif (strpos($curso_lower, 'administração') !== false || strpos($curso_lower, 'administracao') !== false || strpos($curso_lower, 'adm') !== false) {
            return '📊';
        }
        return '📚';
    }
    
    // Função para obter cor do curso (NOVO ESQUEMA DE CORES)
    function getCursoCor($curso) {
        $curso_lower = strtolower($curso);
        if (strpos($curso_lower, 'desenvolvimento') !== false || strpos($curso_lower, 'sistemas') !== false || strpos($curso_lower, 'ds') !== false) {
            return 'primary'; // Azul
        } elseif (strpos($curso_lower, 'nutrição') !== false || strpos($curso_lower, 'nutricao') !== false) {
            return 'danger'; // Vermelho
        } elseif (strpos($curso_lower, 'química') !== false || strpos($curso_lower, 'quimica') !== false) {
            return 'purple'; // Roxo (Customizado)
        } elseif (strpos($curso_lower, 'meio ambiente') !== false || strpos($curso_lower, 'ambiental') !== false) {
            return 'success'; // Verde
        } elseif (strpos($curso_lower, 'administração') !== false || strpos($curso_lower, 'administracao') !== false || strpos($curso_lower, 'adm') !== false) {
            return 'pink'; // Rosa (Customizado)
        }
        return 'secondary'; // Cinza
    }
?>

    <style>
        /* Estilos do Materias.php e Advertencias.php */
        .card {
            border-radius: 0.75rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border: none;
        }
        
        /* Cabeçalho do Card (Estilo Gincana - AMARELO/LARANJA) */
        .card-header {
            background-color: #ffc107; /* Amarelo/Laranja - bg-warning */
            color: #212529; /* Texto escuro no fundo claro */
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
        
        /* CORREÇÃO: Remove a regra que forçava cor branca em todos os cabeçalhos, 
           mantendo a cor preta nos cabeçalhos dos cards amarelos. */
        .dark-mode .container h1 {
            color: #ffffff !important; /* Mantém o título principal branco */
        }
        
        .dark-mode .card-header {
            color: #212529 !important; /* Mantém o texto escuro no amarelo */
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
        
        /* Estilos da Tabela de Placar */
        .table {
            color: #212529; /* Padrão claro */
        }
        
        .dark-mode .table {
            color: #ffffff;
        }
        
        .dark-mode .table thead {
            background-color: #ffc107;
            /* CORREÇÃO APLICADA AQUI: Força o texto branco no cabeçalho da tabela no modo escuro */
            color: #ffffff !important; 
        }

        .dark-mode .table thead th {
            color: #ffffff !important; /* Força o texto branco em todas as células do thead */
        }
        
        /* Garante que o fundo base da linha seja escuro */
        .dark-mode .table > :not(caption) > * > * {
            background-color: #1e1e1e; /* Fundo do card */
            color: #ffffff; /* Garante que o texto da tabela seja branco */
        }
        
        /* Garante que as linhas alternadas sejam mais escuras */
        .dark-mode .table-striped > tbody > tr:nth-of-type(odd) > * {
            background-color: #252525;
        }
        
        /* Garante que as linhas ao passar o mouse sejam mais escuras */
        .dark-mode .table-hover > tbody > tr:hover > * {
            background-color: #3a3a3a;
        }
        
        .dark-mode .table tbody tr {
            border-bottom: 1px solid #3a3a3a;
        }
        
        .dark-mode .table tbody td {
            color: #e0e0e0;
        }
        
        /* Estilo dos Cards de Prova */
        .prova-card-header {
            background-color: #ffc107;
            color: #212529;
            padding: 0.5rem 1rem;
            border-top-left-radius: 0.75rem;
            border-top-right-radius: 0.75rem;
            font-weight: 600;
        }
        
        .dark-mode .prova-card-header {
            background-color: #ffc107;
            color: #212529;
        }
        
        .prova-card-body {
            padding: 1rem;
        }
        
        .dark-mode .prova-card-body {
            background-color: #252525;
        }
        
        .prova-card-body strong {
            color: #0d6efd;
        }
        
        .dark-mode .prova-card-body strong {
            color: #8ab4f8;
        }
        
        /* ====== NOVOS ESTILOS ====== */
        
        /* Cards de Estatísticas */
        .stats-card {
            border-radius: 0.75rem;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s ease;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
        }
        
        .stats-card .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .stats-card .stats-label {
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .dark-mode .stats-card {
            background-color: #252525 !important;
        }
        
        /* CORREÇÃO: Garante que o texto do card de Pontos Distribuídos (bg-warning text-dark) 
           e dos badges bg-warning text-dark fique branco no modo escuro. */
        .dark-mode .stats-card.bg-warning,
        .dark-mode .badge.bg-warning {
            color: #ffffff !important;
        }
        
        /* Garante que o fundo do card de estatísticas bg-warning seja escuro */
        .dark-mode .stats-card.bg-warning {
            background-color: #ffc107 !important; /* Mantém a cor de destaque */
            color: #212529 !important; /* Texto escuro no fundo amarelo */
        }
        
        /* Força o texto branco nos badges bg-warning no modo escuro */
        .dark-mode .badge.bg-warning {
            color: #ffffff !important;
        }
        
        /* Filtros e Busca */
        .filter-section {
            background-color: #f8f9fa;
            padding: 1.5rem;
            border-radius: 0.75rem;
            margin-bottom: 1.5rem;
        }
        
        .dark-mode .filter-section {
            background-color: #252525;
        }
        
        .dark-mode .form-control,
        .dark-mode .form-select {
            background-color: #1e1e1e;
            color: #ffffff;
            border-color: #3a3a3a;
        }
        
        .dark-mode .form-control:focus,
        .dark-mode .form-select:focus {
            background-color: #1e1e1e;
            color: #ffffff;
            border-color: #ffc107;
        }
        
        /* Paginação */
        .pagination {
            margin-top: 1.5rem;
        }
        
        .dark-mode .page-link {
            background-color: #252525;
            border-color: #3a3a3a;
            color: #ffffff;
        }
        
        .dark-mode .page-link:hover {
            background-color: #3a3a3a;
            border-color: #ffc107;
            color: #ffc107;
        }
        
        .dark-mode .page-item.active .page-link {
            background-color: #ffc107;
            border-color: #ffc107;
            color: #212529;
        }
        
        .dark-mode .page-item.disabled .page-link {
            background-color: #1e1e1e;
            border-color: #3a3a3a;
            color: #6c757d;
        }
        
        /* Badge de destaque do curso do aluno */
        .my-course-badge {
            background-color: #0d6efd;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.8rem;
            margin-left: 0.5rem;
        }
        
        .dark-mode .my-course-badge {
            background-color: #8ab4f8;
            color: #212529;
        }
        
        /* Destaque da linha do curso do aluno */
        .my-course-row {
            background-color: rgba(13, 110, 253, 0.1) !important;
        }
        
        .dark-mode .my-course-row {
            background-color: rgba(138, 180, 248, 0.15) !important;
        }
        
        /* ====== CORES CUSTOMIZADAS PARA CURSOS (ROXO e ROSA) ====== */
        
        /* Roxo para Química */
        .bg-purple {
            background-color: #6f42c1 !important; /* Bootstrap purple */
            color: #ffffff !important;
        }
        
        .bg-purple.text-dark {
            color: #ffffff !important; /* Garante texto branco em badges */
        }
        
        /* Rosa para Administração */
        .bg-pink {
            background-color: #d63384 !important; /* Bootstrap pink */
            color: #ffffff !important;
        }
        
        .bg-pink.text-dark {
            color: #ffffff !important; /* Garante texto branco em badges */
        }
        
        /* Modo Escuro para Cores Customizadas */
        .dark-mode .bg-purple {
            background-color: #8a58d6 !important;
        }
        
        .dark-mode .bg-pink {
            background-color: #e6559a !important;
        }

    </style>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">
                <i class="bi bi-trophy-fill me-2 text-warning"></i>
                Gincana Escolar
            </h1>
            <div>
                <!-- O botão de tema já está no header.php -->
                <a href="aluno_dashboard.php" class="btn btn-voltar">
                    <span class="emoji-icon">⬅️</span> Voltar para o Dashboard
                </a>
            </div>
        </div>

        <!-- ====== NOVA SEÇÃO: ESTATÍSTICAS GERAIS ====== -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card bg-primary text-white">
                    <div class="stats-number"><?= $num_cursos; ?></div>
                    <div class="stats-label">Cursos Participantes</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card bg-success text-white">
                    <div class="stats-number"><?= $num_provas; ?></div>
                    <div class="stats-label">Provas Realizadas</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card bg-warning text-dark">
                    <div class="stats-number"><?= number_format($total_pontos, 0, ',', '.'); ?></div>
                    <div class="stats-label">Pontos Distribuídos</div>
                </div>
            </div>
            <?php if ($curso_aluno && $posicao_curso): ?>
            <div class="col-md-3">
                <div class="stats-card bg-info text-white">
                    <div class="stats-number"><?= $posicao_curso; ?>º</div>
                    <div class="stats-label">Posição do Meu Curso</div>
                </div>
            </div>
            <?php else: ?>
            <div class="col-md-3">
                <div class="stats-card bg-secondary text-white">
                    <div class="stats-number">--</div>
                    <div class="stats-label">Minha Posição</div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Placar da Gincana -->
        <div class="card shadow-sm mb-5">
            <div class="card-header">
                <h5 class="mb-0">🏆 Placar Geral por Curso</h5>
            </div>
            <div class="card-body">
                <?php if ($placar && $placar->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead class="table-warning">
                                <tr>
                                    <th>Posição</th>
                                    <th>Curso</th>
                                    <th>Pontos</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $posicao = 1;
                                // Resetar o ponteiro do resultado
                                $placar->data_seek(0);
                                while ($row = $placar->fetch_assoc()): 
                                    $is_my_course = ($curso_aluno && $row['curso'] === $curso_aluno);
                                ?>
                                    <tr class="<?= $is_my_course ? 'my-course-row' : ''; ?>">
                                        <td>
                                            <?php if ($posicao === 1): ?>
                                                <span class="me-2">🥇</span>
                                            <?php elseif ($posicao === 2): ?>
                                                <span class="me-2">🥈</span>
                                            <?php elseif ($posicao === 3): ?>
                                                <span class="me-2">🥉</span>
                                            <?php else: ?>
                                                <span class="me-2"><?= $posicao; ?>º</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="me-2"><?= getCursoEmoji($row['curso']); ?></span>
                                            <?= htmlspecialchars($row['curso']); ?>
                                            <?php if ($is_my_course): ?>
                                                <span class="my-course-badge">Meu Curso</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-warning text-dark"><?= number_format($row['total'], 0, ',', '.'); ?> pts</span></td>
                                    </tr>
                                <?php 
                                $posicao++;
                                endwhile; 
                                ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted">Ainda não há pontuações registradas na gincana.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- ====== NOVA SEÇÃO: FILTROS E BUSCA ====== -->
        <div class="filter-section">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-4">
                    <label for="curso" class="form-label">Filtrar por Curso</label>
                    <select name="curso" id="curso" class="form-select">
                        <option value="">Todos os Cursos</option>
                        <?php 
                        if ($cursos_result && $cursos_result->num_rows > 0):
                            while ($c = $cursos_result->fetch_assoc()): 
                        ?>
                            <option value="<?= htmlspecialchars($c['curso']); ?>" 
                                <?= ($filtro_curso === $c['curso']) ? 'selected' : ''; ?>>
                                <?= getCursoEmoji($c['curso']); ?> <?= htmlspecialchars($c['curso']); ?>
                            </option>
                        <?php 
                            endwhile;
                        endif;
                        ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="busca" class="form-label">Buscar Prova</label>
                    <input type="text" name="busca" id="busca" class="form-control" 
                           placeholder="Digite o nome da prova..." 
                           value="<?= htmlspecialchars($busca_prova); ?>">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-warning w-100">
                        <i class="bi bi-search me-1"></i> Buscar
                    </button>
                </div>
            </form>
            <?php if (!empty($filtro_curso) || !empty($busca_prova)): ?>
                <div class="mt-3">
                    <a href="gincana.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-x-circle me-1"></i> Limpar Filtros
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Provas Realizadas -->
        <div class="card shadow-sm mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">📅 Provas Realizadas</h5>
                <span class="badge bg-dark"><?= $total_provas; ?> prova(s) encontrada(s)</span>
            </div>
            <div class="card-body">
                <?php if ($provas && $provas->num_rows > 0): ?>
                    <?php while ($p = $provas->fetch_assoc()): 
                        $is_my_course = ($curso_aluno && $p['turma'] === $curso_aluno);
                        $curso_cor = getCursoCor($p['turma']);
                    ?>
                        <div class="card mb-3 <?= $is_my_course ? 'border-primary' : ''; ?>">
                            <div class="card-body">
                                <h6 class="mb-1">
                                    <span class="badge bg-<?= $curso_cor; ?>">
                                        <?= getCursoEmoji($p['turma']); ?> <?= htmlspecialchars($p['turma']); ?>
                                    </span>
                                    <?php if ($is_my_course): ?>
                                        <span class="my-course-badge">Meu Curso</span>
                                    <?php endif; ?>
                                    <small class="text-muted ms-2">
                                        <i class="bi bi-calendar-event me-1"></i>
                                        <?= date('d/m/Y', strtotime($p['data'])); ?>
                                    </small>
                                </h6>
                                <p class="mb-0">
                                    <?= htmlspecialchars($p['prova']); ?> 
                                    <span class="badge bg-success text-dark float-end me-2">
                                        <i class="bi bi-trophy-fill me-1"></i>
                                        +<?= htmlspecialchars($p['pontos']); ?> pts
                                    </span>
                                    <!-- Botão para abrir o modal de detalhes -->
                                    <button type="button" class="btn btn-sm btn-outline-info float-end" data-bs-toggle="modal" data-bs-target="#resultadoModal" onclick="carregarResultado(<?= $p['id']; ?>, '<?= htmlspecialchars($p['prova']); ?>')">
                                        <i class="bi bi-list-ol"></i> Colocação
                                    </button>
                                </p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                    
                    <!-- ====== NOVA SEÇÃO: PAGINAÇÃO ====== -->
                    <?php if ($total_paginas > 1): ?>
                        <nav aria-label="Navegação de páginas">
                            <ul class="pagination justify-content-center">
                                <!-- Botão Anterior -->
                                <li class="page-item <?= ($pagina_atual <= 1) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?pagina=<?= $pagina_atual - 1; ?><?= !empty($filtro_curso) ? '&curso=' . urlencode($filtro_curso) : ''; ?><?= !empty($busca_prova) ? '&busca=' . urlencode($busca_prova) : ''; ?>">
                                        Anterior
                                    </a>
                                </li>
                                
                                <!-- Números de Página -->
                                <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                                    <li class="page-item <?= ($i === $pagina_atual) ? 'active' : ''; ?>">
                                        <a class="page-link" href="?pagina=<?= $i; ?><?= !empty($filtro_curso) ? '&curso=' . urlencode($filtro_curso) : ''; ?><?= !empty($busca_prova) ? '&busca=' . urlencode($busca_prova) : ''; ?>">
                                            <?= $i; ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                
                                <!-- Botão Próximo -->
                                <li class="page-item <?= ($pagina_atual >= $total_paginas) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?pagina=<?= $pagina_atual + 1; ?><?= !empty($filtro_curso) ? '&curso=' . urlencode($filtro_curso) : ''; ?><?= !empty($busca_prova) ? '&busca=' . urlencode($busca_prova) : ''; ?>">
                                        Próxima
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                        <p class="text-muted mt-3">
                            <?php if (!empty($filtro_curso) || !empty($busca_prova)): ?>
                                Nenhuma prova encontrada com os filtros aplicados.
                            <?php else: ?>
                                Nenhuma prova registrada até o momento.
                            <?php endif; ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- ====== NOVA SEÇÃO: BOTÃO DE EXPORTAÇÃO (OPCIONAL) ====== -->
        <div class="text-center mb-4">
            <a href="?exportar=pdf" class="btn btn-outline-danger me-2">
                <i class="bi bi-file-pdf me-1"></i> Exportar Placar (PDF)
            </a>
            <a href="?exportar=excel" class="btn btn-outline-success">
                <i class="bi bi-file-excel me-1"></i> Exportar Provas (Ex        </div>
    </main>

    <!-- Modal para Exibir o Resultado Detalhado da Prova -->
    <div class="modal fade" id="resultadoModal" tabindex="-1" aria-labelledby="resultadoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="resultadoModalLabel">Resultado da Prova: <span id="provaTitulo"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="resultadoCorpo">
                        <!-- Conteúdo do resultado será carregado aqui -->
                        <p class="text-center text-muted">Carregando resultados...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Scripts JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    
        // Animação suave ao carregar os cards de estatísticas
        document.addEventListener('DOMContentLoaded', function() {
            const statsCards = document.querySelectorAll('.stats-card');
            statsCards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = '0';
                    card.style.transform = 'translateY(20px)';
                    card.style.transition = 'all 0.5s ease';
                    
                    setTimeout(() => {
                        card.style.opacity = '1';
                        card.style.transform = 'translateY(0)';
                    }, 50);
                }, index * 100);
            });
        });
        
        // Bloco de confirmação de exportação removido, pois estava causando um pedido inesperado.
        // Se a funcionalidade de exportação for implementada, o código deve ser mais específico.
        
        // Manipulação do Histórico do Navegador para impedir o "Voltar" para a página de login
        if (window.history && window.history.pushState) {
            // Substitui a entrada atual do histórico (que seria a página de login)
            // pela própria gincana.php.
            window.history.replaceState(null, null, window.location.href);
        }
        
        // Função para carregar o resultado detalhado da prova via AJAX
        function carregarResultado(provaId, provaTitulo) {
            document.getElementById('provaTitulo').innerText = provaTitulo;
            const resultadoCorpo = document.getElementById('resultadoCorpo');
            resultadoCorpo.innerHTML = '<p class="text-center text-muted"><i class="bi bi-arrow-clockwise me-2"></i>Carregando resultados...</p>';

            // Chamada AJAX para o próprio gincana.php com a ação de buscar o resultado
            fetch('gincana.php?action=get_resultado_prova&prova_id=' + provaId)
                .then(response => response.json())
                .then(data => {
                    let html = '<div class="table-responsive"><table class="table table-striped table-sm">';
                    html += '<thead><tr><th>Posição</th><th>Curso</th><th>Pontos</th></tr></thead><tbody>';
                    
                    if (data.length === 0) {
                        html = '<p class="text-center text-danger">Nenhum resultado detalhado encontrado para esta prova.</p>';
                    } else {
                        data.forEach(item => {
                            let badgeClass = '';
                            if (item.colocacao === 1) {
                                badgeClass = 'bg-warning text-dark';
                            } else if (item.colocacao === 2) {
                                badgeClass = 'bg-secondary';
                            } else if (item.colocacao === 3) {
                                badgeClass = 'bg-info';
                            }
                            
                            html += \`
                                <tr class="\${item.curso === '<?= $curso_aluno; ?>' ? 'my-course-row' : ''}">
                                    <td><span class="badge \${badgeClass}">\${item.colocacao}º</span></td>
                                    <td>
                                        <span class="badge bg-\${getCursoCor(item.curso)}">
                                            \${getCursoEmoji(item.curso)} \${item.curso}
                                        </span>
                                        \${item.curso === '<?= $curso_aluno; ?>' ? '<span class="my-course-badge">Meu Curso</span>' : ''}
                                    </td>
                                    <td><span class="badge bg-success">\${item.pontos_ganhos} pts</span></td>
                                </tr>
                            \`;
                        });
                        html += '</tbody></table></div>';
                    }
                    resultadoCorpo.innerHTML = html;
                })
                .catch(error => {
                    resultadoCorpo.innerHTML = '<p class="text-center text-danger">Erro ao carregar os resultados: ' + error + '</p>';
                });
        }
        
        // Funções auxiliares para o JS (para colorir o modal)
        function getCursoEmoji(curso) {
            const cursoLower = curso.toLowerCase();
            if (cursoLower.includes('desenvolvimento') || cursoLower.includes('sistemas') || cursoLower.includes('ds')) return '💻';
            if (cursoLower.includes('nutrição') || cursoLower.includes('nutricao')) return '🍎';
            if (cursoLower.includes('química') || cursoLower.includes('quimica')) return '⚗️';
            if (cursoLower.includes('meio ambiente') || cursoLower.includes('ambiental')) return '🌱';
            if (cursoLower.includes('administração') || cursoLower.includes('administracao') || cursoLower.includes('adm')) return '📊';
            return '📚';
        }

        function getCursoCor(curso) {
            const cursoLower = curso.toLowerCase();
            if (cursoLower.includes('desenvolvimento') || cursoLower.includes('sistemas') || cursoLower.includes('ds')) return 'primary'; // Azul
            if (cursoLower.includes('nutrição') || cursoLower.includes('nutricao')) return 'danger'; // Vermelho
            if (cursoLower.includes('química') || cursoLower.includes('quimica')) return 'purple'; // Roxo
            if (cursoLower.includes('meio ambiente') || cursoLower.includes('ambiental')) return 'success'; // Verde
            if (cursoLower.includes('administração') || cursoLower.includes('administracao') || cursoLower.includes('adm')) return 'pink'; // Rosa
            return 'secondary'; // Cinza
        }
    </script>
</body>
</html>
<?php
    // Fecha a conexão
    if (isset($conn)) {
        $conn->close();
    }
?>