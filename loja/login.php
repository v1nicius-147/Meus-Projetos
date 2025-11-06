<?php
session_start();
require './includes/conexao.php'; // caso precise do banco depois

// importa o PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    // Gera código de 6 dígitos e salva na sessão
    $codigo = rand(100000, 999999);
    $_SESSION['codigo_verificacao'] = $codigo;
    $_SESSION['email_verificacao'] = $email;

    // Envia o código por e-mail usando PHPMailer
    $mail = new PHPMailer(true);

    try {
        // Configurações do servidor Gmail SMTP
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'SEUEMAIL@gmail.com'; // seu e-mail do Gmail
        $mail->Password = 'SENHA_DE_APP_AQUI'; // senha de app gerada no Google
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // Remetente e destinatário
        $mail->setFrom('SEUEMAIL@gmail.com', 'InfoTech');
        $mail->addAddress($email);

        // Conteúdo do e-mail
        $mail->isHTML(true);
        $mail->Subject = 'Seu código de verificação - InfoTech';
        $mail->Body    = "Olá! Seu código de verificação é: <b>$codigo</b>";
        $mail->AltBody = "Olá! Seu código de verificação é: $codigo";

        // Envia o e-mail
        $mail->send();

        // Redireciona para página de verificação
        header('Location: verificar_codigo.php');
        exit;

    } catch (Exception $e) {
        $erro = "Erro ao enviar e-mail: {$mail->ErrorInfo}";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Login - InfoTech</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
<section class="bg-white shadow-lg rounded-2xl p-10 w-full max-w-md text-center">
    <h1 class="text-2xl font-bold mb-2">InfoTech</h1>
    <h2 class="text-xl mb-2">Fazer login</h2>
    <p class="text-gray-600 mb-6">Insira seu e-mail para receber um código de verificação</p>

    <?php if($erro): ?>
        <p class="text-red-600 mb-3"><?= htmlspecialchars($erro) ?></p>
    <?php endif; ?>

    <form method="post" class="flex flex-col gap-4 text-left">
        <label class="font-semibold">E-mail</label>
        <input name="email" type="email" required class="border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 outline-none">

        <button type="submit" class="mt-4 bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition">
            Continuar
        </button>
    </form>

    <div class="mt-6 text-sm text-gray-500 flex justify-center gap-4">
        <a href="#">Política de privacidade</a>
        <a href="#">Termos de serviço</a>
    </div>
</section>
</body>
</html>
