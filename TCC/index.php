<?php session_start(); ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Área do Usuário</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Ícones do Bootstrap (opcional, mas melhora o visual) -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    /* Fundo gradiente sutil para a página de login */
    body {
      background: linear-gradient(135deg, #f0f4f8 0%, #d9e2ec 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    /* Estilos para o Card de Login */
    .login-card {
      border-radius: 1rem;
      border: none;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
      transition: all 0.3s ease;
    }
    .login-card:hover {
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
    }

    /* Estilos para o modo escuro */
    body.dark-mode {
      background: #121212 !important;
      color: #ffffff !important;
    }

    .dark-mode .login-card {
      background-color: #1e1e1e;
      color: #fff;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
    }

    .dark-mode .form-control {
      background-color: #2c2c2c;
      color: #fff;
      border-color: #444;
    }

    .dark-mode .form-control::placeholder {
      color: #aaa;
    }

    .dark-mode .btn-primary {
      background-color: #3f51b5;
      border-color: #3f51b5;
    }
    
    /* Texto muted (cinza) fica branco no modo escuro */
    .dark-mode .text-muted {
      color: #ffffff !important;
    }
    
    /* Labels e textos pretos ficam brancos no modo escuro */
    .dark-mode .form-label {
      color: #ffffff !important;
    }
    
    .theme-toggle {
      position: absolute;
      top: 1.5rem;
      right: 1.5rem;
      z-index: 1000;
    }
  </style>
</head>
<body>

<button class="btn btn-sm btn-outline-secondary theme-toggle" onclick="toggleTheme()">
    <i class="bi bi-moon-fill"></i>
</button>

<div class="container">
  <div class="row justify-content-center">
    <div class="col-10 col-sm-8 col-md-6 col-lg-4">
      <div class="card login-card p-4 shadow-sm">
        <h3 class="text-center mb-4 text-primary">Sistema de Gestão Escolar</h3>
        <h5 class="text-center mb-4 text-muted">Acesso ao Painel</h5>
        
        <?php if (isset($_SESSION['erro'])): ?>
          <div class="alert alert-danger text-center"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= $_SESSION['erro']; unset($_SESSION['erro']); ?></div>
        <?php endif; ?>

        <form action="includes/auth.php" method="POST">
          
          <!-- Escolha do perfil -->
          <div class="mb-4 text-center">
            <label class="form-label d-block mb-2">Entrar como:</label>
            <div class="btn-group w-100" role="group">
              <input type="radio" class="btn-check" name="perfil" id="aluno" value="aluno" checked>
              <label class="btn btn-outline-primary" for="aluno"><i class="bi bi-person-fill"></i> Aluno</label>

              <input type="radio" class="btn-check" name="perfil" id="professor" value="professor">
              <label class="btn btn-outline-success" for="professor"><i class="bi bi-person-workspace"></i> Professor</label>
            </div>
          </div>

          <div class="mb-3">
            <label for="rm_input" class="form-label"><i class="bi bi-person-badge-fill me-2"></i>RM</label>
            <input type="text" class="form-control" name="rm" id="rm_input" placeholder="Seu número de registro" required>
          </div>

          <div class="mb-4">
            <label for="senha_input" class="form-label"><i class="bi bi-lock-fill me-2"></i>Senha</label>
            <input type="password" class="form-control" name="senha" id="senha_input" placeholder="Sua senha secreta" required>
          </div>

          <button type="submit" class="btn btn-primary w-100 py-2">
            <i class="bi bi-box-arrow-in-right me-2"></i> Entrar
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
  // Ativar tema salvo
  document.addEventListener('DOMContentLoaded', () => {
    if (localStorage.getItem('theme') === 'dark') {
      document.body.classList.add('dark-mode');
    }
  });

    // Lógica para mudar o label do campo de registro (RM/RMP)
  const perfilRadios = document.querySelectorAll('input[name="perfil"]');
  const rmLabel = document.querySelector('label[for="rm_input"]');
  const rmInput = document.getElementById('rm_input');
  
  perfilRadios.forEach(radio => {
    radio.addEventListener('change', function() {
      if (this.value === 'professor') {
        rmLabel.innerHTML = '<i class="bi bi-person-badge-fill me-2"></i>RMP';
        rmInput.placeholder = 'Seu número de registro de professor';
      } else {
        rmLabel.innerHTML = '<i class="bi bi-person-badge-fill me-2"></i>RM';
        rmInput.placeholder = 'Seu número de registro de aluno';
      }
    });
  });

  // Alternar tema
  function toggleTheme() {
    document.body.classList.toggle('dark-mode');
    localStorage.setItem('theme',
      document.body.classList.contains('dark-mode') ? 'dark' : 'light');
  }
</script>

</body>
</html>