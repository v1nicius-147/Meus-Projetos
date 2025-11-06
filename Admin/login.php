<?php
session_start();
require_once 'db_conn.php'; // Inclui o arquivo de conexão com o banco de dados

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario']);
    $senha = trim($_POST['senha']);

    if (!empty($usuario) && !empty($senha)) {
        // Prepara a consulta SQL para buscar o administrador pelo usuário
        $stmt = $conn->prepare("SELECT id, usuario, senha, nome FROM admin WHERE usuario = ?");
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            
            // Verifica a senha usando password_verify (para senhas hash)
            // A senha no SQL é: $2y$10$ihcMc2.fIMW8dXnqzgSrI.rgVNPl8El7fpC7TLTCz2rVR4YOSFwfS (hash de '1234')
            if (password_verify($senha, $admin['senha'])) {
                // Autenticação bem-sucedida
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['usuario'] = $admin['usuario'];
                $_SESSION['nome'] = $admin['nome'];
                header("Location: dashboard.php");
                exit();
            } else {
                $erro = "Usuário ou senha incorretos!";
            }
        } else {
            $erro = "Usuário ou senha incorretos!";
        }
        $stmt->close();
    } else {
        $erro = "Preencha todos os campos!";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Login - Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #007bff, #6610f2);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-container {
            background: #fff;
            padding: 40px 30px;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.2);
            text-align: center;
            width: 320px;
        }

        h2 {
            margin-bottom: 20px;
            color: #333;
        }

        input {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 14px;
        }

        button {
            width: 100%;
            background: #007bff;
            border: none;
            color: #fff;
            padding: 12px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: 0.3s;
        }

        button:hover {
            background: #0056b3;
        }

        p {
            color: red;
            margin-top: 10px;
        }

        @media (max-width: 400px) {
            .login-container {
                width: 90%;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Área do Administrador</h2>
        <form method="POST">
            <input type="text" name="usuario" placeholder="Usuário" required>
            <input type="password" name="senha" placeholder="Senha" required>
            <button type="submit">Entrar</button>
        </form>
        <?php if (isset($erro)) echo "<p>$erro</p>"; ?>
    </div>
</body>
</html>
