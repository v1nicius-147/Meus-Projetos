<?php
// Arquivo: Admin/db_conn.php

// Configurações do Banco de Dados
// Reutilizando as configurações do TCC
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');     // Substitua pelo seu usuário
define('DB_PASSWORD', '');         // Substitua pela sua senha
define('DB_NAME', 'nsa_complementar');

// Tenta conectar ao banco de dados MySQL
$conn = @new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Checa a conexão
if ($conn->connect_error) {
    die("ERRO DE CONEXÃO COM O BANCO DE DADOS: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// A conexão $conn agora está disponível para ser usada nos arquivos que a incluírem.
?>
