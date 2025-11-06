<?php
// Arquivo: db/conn.php

// Configurações do Banco de Dados
// MELHORIA DE SEGURANÇA: Em um ambiente real, estas constantes viriam de variáveis de ambiente ou de um arquivo de configuração fora da raiz web.
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');     // Substitua pelo seu usuário
define('DB_PASSWORD', '');         // Substitua pela sua senha
define('DB_NAME', 'nsa_complementar');

// Tenta conectar ao banco de dados MySQL
// Uso de @ para suprimir o erro e tratá-lo explicitamente
$conn = @new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Checa a conexão
if ($conn->connect_error) {
    // MELHORIA DE SEGURANÇA: Não expor detalhes de erro de conexão em um ambiente de produção.
    // Em produção, use: die("Desculpe, o site está passando por manutenção.");
    die("ERRO DE CONEXÃO COM O BANCO DE DADOS: " . $conn->connect_error);
}

// MELHORIA DE PERFORMANCE/QUALIDADE: Define o charset para UTF8 e o modo de erro.
$conn->set_charset("utf8mb4");

// Opcional: Define o modo de relatório de erros do MySQLi para exceções (mais moderno)
// mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// A conexão $conn agora está disponível para ser usada nos arquivos que a incluírem.
?>