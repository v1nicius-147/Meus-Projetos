<?php
require 'includes/conexao.php';
require 'includes/header.php';


$erro = '';
if($_SERVER['REQUEST_METHOD'] === 'POST'){
$nome = trim($_POST['nome']);
$email = trim($_POST['email']);
$senha = $_POST['senha'];
if(!$nome || !$email || !$senha) $erro = 'Preencha todos os campos.';
else{
// checar se já existe
$stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email");
$stmt->execute([':email'=>$email]);
if($stmt->fetch()) $erro = 'E-mail já cadastrado.';
else{
$hash = password_hash($senha, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha) VALUES (:n, :e, :s)");
$stmt->execute([':n'=>$nome, ':e'=>$email, ':s'=>$hash]);
echo '<p>Cadastro realizado! <a href="login.php">Faça login</a></p>';
require 'includes/footer.php'; exit;
}
}
}
?>
<h1>Cadastro</h1>
<?php if($erro) echo '<p style="color:red">'.htmlspecialchars($erro).'</p>'; ?>
<form method="post">
<label>Nome</label><input name="nome" required>
<label>Email</label><input name="email" type="email" required>
<label>Senha</label><input name="senha" type="password" required>
<button type="submit">Cadastrar</button>
</form>
<?php require 'includes/footer.php'; ?>