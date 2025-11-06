<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // carrega o PHPMailer instalado pelo composer

$mail = new PHPMailer(true);

try {
    // Configurações do servidor SMTP (Gmail)
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'viniciussxd123@gmail.com'; // Seu e-mail
    $mail->Password = 'lczh jflv oqdp ppgt';        // Senha de app do Gmail
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    // Destinatário (quem vai receber o código)
    $mail->setFrom('viniciussxd123@gmail.com', 'InfoTech');
    $mail->addAddress($email); // o e-mail que o usuário digitou

    // Código de verificação
    $codigo = rand(100000, 999999);

    // Corpo do e-mail
    $mail->isHTML(true);
    $mail->Subject = 'Código de verificação';
    $mail->Body = "Olá! Seu código de verificação é: <b>$codigo</b>";
    $mail->AltBody = "Seu código de verificação é: $codigo";

    $mail->send();

    echo 'E-mail enviado com sucesso!<br>';
    echo 'Código enviado para: ' . htmlspecialchars($email);
    echo '<br>Código: ' . $codigo; // apenas para teste local
} catch (Exception $e) {
    echo "Erro ao enviar e-mail: {$mail->ErrorInfo}";
}
?>


