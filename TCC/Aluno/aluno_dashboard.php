<?php
    // Inicia a sessão imediatamente
    session_start();
    
    // Verifica se o usuário está logado e se o perfil é 'aluno'
    if (!isset($_SESSION['logged_in']) || $_SESSION['perfil'] !== 'aluno') {
        // Se não estiver logado como aluno, redireciona para a página de login
        header('Location: ../index.php');
        exit;
    }
    
    // Inclui o cabeçalho.
    include '../includes/header.php';

    // Define um nome padrão para evitar o erro, caso a chave 'usuario_nome' não exista
    $nome_usuario = $_SESSION['usuario_nome'] ?? 'Aluno';
?>

<div class="container mt-5">
  <h1 class="mb-2 text-primary">Bem-vindo(a), <?= htmlspecialchars($nome_usuario); ?>!</h1>
  <p class="lead mb-5 text-muted">Seu painel de acesso rápido à Área Complementar.</p>
<style>
    /* Correção do modo escuro para garantir que o texto seja legível */
    body.dark-mode {
        color: #ffffff !important;
    }
    .dark-mode .text-muted {
        color: #aaaaaa !important; /* Texto secundário em cinza claro */
    }

    .dark-mode .text-dark {
        color: #ffffff !important; /* O card Sair usa text-dark, que precisa ser branco no modo escuro */
    }
</style>
  
  <!-- Layout de Grid para os Cards -->
  <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
      
      <!-- Minhas Advertências -->
      <div class="col">
          <div class="card h-100 shadow-lg border-danger">
              <div class="card-body text-center d-flex flex-column justify-content-between">
                  <div>
                      <h5 class="card-title text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i> Minhas Advertências</h5>
                      <p class="card-text text-muted">Consulte seu histórico de advertências.</p>
                  </div>
                  <a href="advertencias.php" class="btn btn-outline-danger mt-3">Acessar</a>
              </div>
          </div>
      </div>

	      <!-- Cardápio e Votação -->
	      <div class="col">
	          <div class="card h-100 shadow-lg border-success">
	              <div class="card-body text-center d-flex flex-column justify-content-between">
	                  <div>
	                      <h5 class="card-title text-success"><i class="bi bi-egg-fried me-2"></i> Cardápio e Votação</h5>
	                      <p class="card-text text-muted">Vote no cardápio da próxima semana.</p>
	                  </div>
	                  <a href="cardapio.php" class="btn btn-outline-success mt-3">Acessar</a>
	              </div>
	          </div>
	      </div>
	      
	      <!-- Minhas Tarefas -->
	      <div class="col">
	          <div class="card h-100 shadow-lg border-primary">
	              <div class="card-body text-center d-flex flex-column justify-content-between">
	                  <div>
	                      <h5 class="card-title text-primary"><i class="bi bi-clipboard-check-fill me-2"></i> Minhas Tarefas</h5>
	                      <p class="card-text text-muted">Visualize tarefas pendentes e envie suas entregas.</p>
	                  </div>
	                  <a href="tarefas.php" class="btn btn-outline-primary mt-3">Acessar</a>
	              </div>
	          </div>
	      </div>

      <!-- Enviar Sugestões -->
      <div class="col">
          <div class="card h-100 shadow-lg border-info">
              <div class="card-body text-center d-flex flex-column justify-content-between">
                  <div>
                      <h5 class="card-title text-info"><i class="bi bi-chat-dots-fill me-2"></i> Enviar Sugestões</h5>
                      <p class="card-text text-muted">Envie suas ideias e feedback para a escola.</p>
                  </div>
                  <a href="sugestoes.php" class="btn btn-outline-info mt-3">Acessar</a>
              </div>
          </div>
      </div>

      <!-- Gincana -->
      <div class="col">
          <div class="card h-100 shadow-lg border-warning">
              <div class="card-body text-center d-flex flex-column justify-content-between">
                  <div>
                      <h5 class="card-title text-warning"><i class="bi bi-trophy-fill me-2"></i> Gincana</h5>
                      <p class="card-text text-muted">Acompanhe a pontuação e provas da gincana.</p>
                  </div>
                  <a href="gincana.php" class="btn btn-outline-warning mt-3">Acessar</a>
              </div>
          </div>
      </div>
      
      <!-- Biblioteca -->
      <div class="col">
          <div class="card h-100 shadow-lg border-secondary">
              <div class="card-body text-center d-flex flex-column justify-content-between">
                  <div>
                      <h5 class="card-title text-secondary"><i class="bi bi-book-fill me-2"></i> Biblioteca</h5>
                      <p class="card-text text-muted">Consulte o acervo e seus empréstimos.</p>
                  </div>
                  <a href="biblioteca.php" class="btn btn-outline-secondary mt-3">Acessar</a>
              </div>
          </div>
      </div>

      <!-- Sair -->
      <div class="col">
          <div class="card h-100 shadow-lg border-dark">
              <div class="card-body text-center d-flex flex-column justify-content-between">
                  <div>
                      <h5 class="card-title text-dark"><i class="bi bi-box-arrow-right me-2"></i> Sair</h5>
                      <p class="card-text text-muted">Desconecte-se do sistema de forma segura.</p>
                  </div>
                  <a href="../logout.php" class="btn btn-danger mt-3">Sair</a>
              </div>
          </div>
      </div>
  </div>
</div>

