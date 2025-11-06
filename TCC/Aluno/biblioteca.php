<?php
    session_start();
    // Verifica se o usuário está logado e é aluno
    if (!isset($_SESSION['logged_in']) || $_SESSION['perfil'] !== 'aluno') {
        header('Location: ../index.php'); // Redireciona para a raiz do TCC
        exit;
    }
    
    // Inclui a conexão com o banco
    include '../db/conn.php';
    
    // Inclui o header.php que contém o início do HTML, CSS e a lógica do tema
    $page_title = 'Biblioteca Escolar';
    include '../includes/header.php';

    // ID do aluno logado
    $aluno_id = $_SESSION['usuario_id'];
    $message = ''; // Variável para mensagens de feedback
    $alert_type = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['livro_id'])) {
            // Lógica de Solicitação de Empréstimo
            $livro_id = $_POST['livro_id'];
            
            // Verifica se o livro está disponível antes de tentar emprestar
            $check_livro = $conn->query("SELECT titulo, quantidade FROM biblioteca WHERE id = {$livro_id}");
            $livro_info = $check_livro->fetch_assoc();

            if ($livro_info['quantidade'] > 0) {
                // Prepara e executa a consulta ao banco de dados para empréstimo
                if ($conn->query("INSERT INTO emprestimos (aluno_id, livro_id, data_emprestimo) VALUES ({$aluno_id}, {$livro_id}, CURDATE())")) {
                    // Atualiza a quantidade
                    $conn->query("UPDATE biblioteca SET quantidade = quantidade - 1 WHERE id = {$livro_id}");
                    $message = "Sucesso! Livro '{$livro_info['titulo']}' solicitado com sucesso. Retire-o na biblioteca.";
                    $alert_type = 'success';
                } else {
                    $message = "Erro ao solicitar o livro. Tente novamente.";
                    $alert_type = 'danger';
                }
            } else {
                $message = "O livro '{$livro_info['titulo']}' não está mais disponível para empréstimo.";
                $alert_type = 'warning';
            }
        } elseif (isset($_POST['devolver_id'])) {
            // Lógica de Devolução de Livro
            $emprestimo_id = $_POST['devolver_id'];
            
            // 1. Atualiza a data de devolução do empréstimo
            if ($conn->query("UPDATE emprestimos SET data_devolucao = CURDATE() WHERE id = {$emprestimo_id} AND aluno_id = {$aluno_id}")) {
                // 2. Busca o ID do livro para atualizar o estoque
                $livro_result = $conn->query("SELECT livro_id FROM emprestimos WHERE id = {$emprestimo_id}");
                $livro_id = $livro_result->fetch_assoc()['livro_id'];
                
                // 3. Atualiza a quantidade (devolve ao estoque)
                $conn->query("UPDATE biblioteca SET quantidade = quantidade + 1 WHERE id = {$livro_id}");
                
                $message = "Devolução registrada com sucesso! Obrigado por devolver o livro.";
                $alert_type = 'success';
            } else {
                $message = "Erro ao registrar a devolução. Tente novamente.";
                $alert_type = 'danger';
            }
        }
    }
    
    // Query para buscar todos os livros
    $livros = $conn->query("SELECT * FROM biblioteca ORDER BY titulo ASC");
    
    // Query para buscar os empréstimos do aluno
    $emprestimos = $conn->query("
        SELECT 
            e.*, 
            b.titulo 
        FROM 
            emprestimos e
        JOIN 
            biblioteca b ON e.livro_id = b.id
        WHERE 
            e.aluno_id = {$aluno_id}
        ORDER BY 
            e.data_emprestimo DESC
    ");
    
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
        }
        
        /* Cabeçalho do Card (Estilo Biblioteca - CINZA/SECUNDÁRIO) */
        .card-header {
            background-color: #6c757d; /* Cinza Secundário do Bootstrap */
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
        
        /* Estilos da Tabela de Livros e Empréstimos */
        .table {
            color: #212529; /* Padrão claro */
        }
        
        .dark-mode .table {
            color: #ffffff;
        }
        
        .dark-mode .table thead {
            background-color: #6c757d;
            color: #ffffff;
        }

        .dark-mode .table thead th {
            color: #ffffff;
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
        
        /* Estilo para Status de Empréstimo */
        .status-badge {
            font-weight: 600;
            padding: 0.3rem 0.6rem;
            border-radius: 0.3rem;
        }
        
        .disponivel {
            color: #155724;
            background-color: #d4edda;
        }
        
        .indisponivel {
            color: #721c24;
            background-color: #f8d7da;
        }
        
        .emprestado {
            color: #0c5460;
            background-color: #d1ecf1;
        }
        
        .dark-mode .disponivel {
            color: #c3e6cb;
            background-color: #1e4620;
        }
        
        .dark-mode .indisponivel {
            color: #f5c6cb;
            background-color: #491217;
        }
        
        .dark-mode .emprestado {
            color: #bee5eb;
            background-color: #114a52;
        }

    </style>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">
                <i class="bi bi-book-half me-2 text-secondary"></i>
                Biblioteca Escolar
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

        <!-- Empréstimos Ativos do Aluno -->
        <div class="card shadow-sm mb-5">
            <div class="card-header">
                <h5 class="mb-0">📖 Meus Empréstimos Ativos</h5>
            </div>
            <div class="card-body">
                <?php if ($emprestimos && $emprestimos->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead class="table-secondary">
                                <tr>
                                    <th>Livro</th>
                                    <th>Data Empréstimo</th>
                                    <th>Devolução Prevista</th>
                                    <th>Ações</th> <!-- Coluna de Ações adicionada -->
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($e = $emprestimos->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($e['titulo']); ?></td>
                                        <td><?= date('d/m/Y', strtotime($e['data_emprestimo'])); ?></td>
                                        <td>
                                            <?php 
                                                $data_prevista = date('d/m/Y', strtotime($e['data_emprestimo'] . ' + 15 days'));
                                                echo $data_prevista;
                                            ?>
                                        </td>
                                        <td>
                                            <?php if (empty($e['data_devolucao'])): ?>
                                                <form method="POST">
                                                    <input type="hidden" name="devolver_id" value="<?= htmlspecialchars($e['id']); ?>">
                                                    <button class="btn btn-sm btn-danger">Devolver</button> <!-- Botão Devolver -->
                                                </form>
                                            <?php else: ?>
                                                <span class="status-badge disponivel">Devolvido em <?= date('d/m/Y', strtotime($e['data_devolucao'])); ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted">Você não possui livros emprestados no momento.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Catálogo de Livros Disponíveis -->
        <div class="card shadow-sm mb-4">
            <div class="card-header">
                <h5 class="mb-0">📚 Catálogo de Livros</h5>
            </div>
            <div class="card-body">
                <!-- CAMPO DE BUSCA -->
                <div class="mb-3">
                    <input type="text" id="searchInput" class="form-control" placeholder="Buscar por Título ou Autor...">
                </div>
                <!-- FIM CAMPO DE BUSCA -->

                <?php if ($livros && $livros->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle" id="livrosTable">
                            <thead class="table-secondary">
                                <tr>
                                    <th>Título</th>
                                    <th>Autor</th>
                                    <th>Status</th>
                                    <th>Ações</th> <!-- Coluna de Ações adicionada -->
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($l = $livros->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($l['titulo']); ?></td>
                                        <td><?= htmlspecialchars($l['autor']); ?></td>
                                        <td>
                                            <?php if ($l['quantidade'] > 0): ?>
                                                <span class="status-badge disponivel">Disponível (<?= $l['quantidade']; ?>)</span>
                                            <?php else: ?>
                                                <span class="status-badge indisponivel">Indisponível</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($l['quantidade'] > 0): ?>
                                                <form method="POST">
                                                    <input type="hidden" name="livro_id" value="<?= htmlspecialchars($l['id']); ?>">
                                                    <button class="btn btn-sm btn-primary">Solicitar</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted">Nenhum livro cadastrado no catálogo.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // LÓGICA DE FILTRO RÁPIDO
        document.getElementById('searchInput').addEventListener('keyup', function() {
            var input, filter, table, tr, td, i, txtValue;
            input = document.getElementById('searchInput');
            filter = input.value.toUpperCase();
            table = document.getElementById('livrosTable');
            tr = table.getElementsByTagName('tr');

            for (i = 1; i < tr.length; i++) { // Começa em 1 para pular o cabeçalho (thead)
                // Colunas 0 (Título) e 1 (Autor)
                var titulo = tr[i].getElementsByTagName('td')[0];
                var autor = tr[i].getElementsByTagName('td')[1];
                
                if (titulo || autor) {
                    var tituloValue = titulo ? titulo.textContent || titulo.innerText : '';
                    var autorValue = autor ? autor.textContent || autor.innerText : '';
                    
                    if (tituloValue.toUpperCase().indexOf(filter) > -1 || autorValue.toUpperCase().indexOf(filter) > -1) {
                        tr[i].style.display = "";
                    } else {
                        tr[i].style.display = "none";
                    }
                }       
            }
        });
    </script>
</body>
</html>