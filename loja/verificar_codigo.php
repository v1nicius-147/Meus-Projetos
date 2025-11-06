<?php
session_start();
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

// Se o e-mail não existir na sessão, volta pro login
if (!isset($_SESSION['email_verificacao'])) {
    header('Location: login.php');
    exit;
}

$email = $_SESSION['email_verificacao'];
$erro = '';
$sucesso = '';

// Se o usuário clicar em "Reenviar código"
if (isset($_POST['reenviar'])) {
    $codigo = rand(100000, 999999);
    $_SESSION['codigo_verificacao'] = $codigo;

    // Envia o código por e-mail (PHPMailer)
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'viniciussxd123@gmail.com'; // seu e-mail do Gmail
        $mail->Password = 'fdquvhnpgjsggmnu';  // senha de app do Gmail
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('viniciussxd123@gmail.com', 'InfoTech');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'Seu novo código de verificação - InfoTech';
        $mail->Body    = "Olá! Seu novo código de verificação é: <b>$codigo</b>";
        $mail->AltBody = "Seu novo código de verificação é: $codigo";
        $mail->SMTPDebug = 2;
        $mail->Debugoutput = 'html';
        $mail->send();
        $sucesso = "Um novo código foi enviado para seu e-mail.";
    } catch (Exception $e) {
        $erro = "Erro ao reenviar o código: {$mail->ErrorInfo}";
    }
}

// Se o usuário enviar o código digitado
if (isset($_POST['codigo'])) {
    $codigo_digitado = trim($_POST['codigo']);

    if ($codigo_digitado == $_SESSION['codigo_verificacao']) {
        $_SESSION['usuario_logado'] = $email;

        unset($_SESSION['codigo_verificacao']);
        unset($_SESSION['email_verificacao']);

        header('Location: index.php');
        exit;
    } else {
        $erro = "Código incorreto. Tente novamente.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Verificação - InfoTech</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
<section class="bg-white shadow-lg rounded-2xl p-10 w-full max-w-md text-center">
    <h1 class="text-2xl font-bold mb-4">InfoTech</h1>

    <h2 class="text-lg font-semibold mb-2">Insira seu código</h2>
    <p class="text-gray-600 mb-6">
        Enviamos um código para <span class="font-medium"><?= htmlspecialchars($email) ?></span>
    </p>

    <?php if ($erro): ?>
        <p class="text-red-600 mb-4"><?= htmlspecialchars($erro) ?></p>
    <?php elseif ($sucesso): ?>
        <p class="text-green-600 mb-4"><?= htmlspecialchars($sucesso) ?></p>
    <?php endif; ?>

    <form method="post" class="flex flex-col gap-4">
        <input 
            name="codigo" 
            type="text" 
            maxlength="6" 
            placeholder="Código de seis dígitos"
            required 
            class="border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 outline-none text-center text-lg tracking-widest">

        <button 
            type="submit" 
            class="bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition font-semibold">
            Confirmar código
        </button>
    </form>

    <form method="post" class="mt-4">
        <button 
            type="submit" 
            name="reenviar" 
            value="1" 
            class="text-sm text-blue-600 hover:underline">
            Reenviar código
        </button>
    </form>

    <div class="mt-6 text-sm text-gray-500 flex flex-col gap-2">
        <a href="login.php" class="hover:underline text-blue-600">Usar outro e-mail</a>
        <div class="flex justify-center gap-4">
            <a href="#">Política de privacidade</a>
            <a href="#">Termos de serviço</a>
        </div>
    </div>
</section>
</body>
</html>
