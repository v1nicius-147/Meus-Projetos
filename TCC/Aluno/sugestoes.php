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
    $page_title = 'Enviar Sugestão';
    include '../includes/header.php';

    // ID do aluno logado
    $aluno_id = $_SESSION['usuario_id'];

    $message = '';
    $message_type = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $sugestao = $_POST['sugestao'];
      
      if (!empty($sugestao)) {
          // Prepara e executa a consulta ao banco de dados
          $stmt = $conn->prepare("INSERT INTO sugestoes (aluno_id, conteudo) VALUES (?, ?)");
          $stmt->bind_param("is", $aluno_id, $sugestao);
          
          if ($stmt->execute()) {
              $message = 'Sua sugestão foi enviada com sucesso! Agradecemos seu feedback.';
              $message_type = 'success';
          } else {
              $message = 'Erro ao enviar a sugestão. Tente novamente.';
              $message_type = 'danger';
          }
          $stmt->close();
      } else {
          $message = 'O campo de sugestão não pode estar vazio.';
          $message_type = 'warning';
      }
    }
    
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
        
        /* Cabeçalho do Card (Estilo Sugestões - AZUL) */
        .card-header {
            background-color: #0d6efd; /* Azul Primário do Bootstrap */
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
        
        .dark-mode .form-control {
            background-color: #2c2c2c;
            color: #ffffff;
            border-color: #444;
        }
        
        .dark-mode .form-control:focus {
            background-color: #2c2c2c;
            color: #ffffff;
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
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
        
        /* Melhoria de Design do Formulário */
        .sugestao-form-container {
            max-width: 800px;
            margin: 0 auto;
        }

    </style>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">
                <i class="bi bi-chat-dots-fill me-2 text-primary"></i>
                Enviar Sugestão
            </h1>
            <div>
                <!-- O botão de tema já está no header.php -->
                <a href="aluno_dashboard.php" class="btn btn-voltar">
                    <span class="emoji-icon">⬅️</span> Voltar para o Dashboard
                </a>
            </div>
        </div>
        
        <div class="sugestao-form-container">
            <!-- Mensagens de Feedback -->
            <?php if ($message): ?>
                <div class="alert alert-<?= $message_type; ?> alert-dismissible fade show" role="alert">
                    <?= $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Card para o Formulário de Sugestão -->
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Sua Opinião é Importante</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted">Use o formulário abaixo para enviar sugestões, ideias ou feedback sobre a escola e o sistema.</p>
                    <form method="POST">
                        <div class="mb-3">
                            <label for="sugestao" class="form-label">Sua Sugestão:</label>
                            <textarea name="sugestao" id="sugestao" class="form-control" rows="6" placeholder="Escreva sua sugestão aqui..." required></textarea>
                        </div>
                        <button class="btn btn-primary w-100">
                            <i class="bi bi-send-fill me-2"></i> Enviar Sugestão
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>