<?php
session_start();

// Inclui o arquivo de conexão (ajuste o caminho se necessário)
// Se o seu auth.php estiver em 'includes/', o caminho deve ser '../db/conn.php'
// Se o seu auth.php estiver na raiz, o caminho deve ser 'db/conn.php'
// Vamos usar o caminho que parece correto baseado na sua estrutura:
require_once __DIR__ . '/../db/conn.php';

// --- FUNÇÕES DE SEGURANÇA ---

/**
 * Redireciona para uma página e encerra o script.
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Valida e limpa os dados de entrada do POST.
 */
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// --- LÓGICA PRINCIPAL ---

// Verifica se o formulário foi submetido
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirect('../index.php');
}

// Coleta e limpa os dados do formulário
$rm = clean_input($_POST['rm'] ?? '');
$senha = clean_input($_POST['senha'] ?? '');
$perfil = clean_input($_POST['perfil'] ?? '');

// Validações básicas
if (empty($rm) || empty($senha) || empty($perfil)) {
    $_SESSION['erro'] = "Todos os campos são obrigatórios.";
    redirect('../index.php');
}

// Determina a tabela e o campo de busca com base no perfil
if ($perfil === "aluno") {
    $tabela = "alunos";
    $campo_rm = "rm";
    $dashboard_url = "../Aluno/aluno_dashboard.php";
} elseif ($perfil === "professor") {
    $tabela = "professor";
    $campo_rm = "rmp";
    $dashboard_url = "../Professor/professor_dashboard.php";
} else {
    $_SESSION['erro'] = "Perfil inválido selecionado.";
    redirect('../index.php');
}

// =========================================================================
// PONTO DE DEBUG 1: VERIFICAR CONEXÃO COM O BANCO DE DADOS
// =========================================================================
if ($conn->connect_error) {
    die("DEBUG 1 - ERRO FATAL NA CONEXÃO COM O BANCO DE DADOS: " . $conn->connect_error);
} else {
    // Se a conexão for bem sucedida, esta mensagem será exibida
    // Se você NÃO vir esta mensagem, o erro está no 'require_once' ou na conexão.
    // die("DEBUG 1 - Conexão com o banco de dados OK. Tentando executar a query...");
}


// --- CONSULTA AO BANCO DE DADOS ---

// Prepara a consulta para buscar o usuário pelo RM/RMP
$sql = "SELECT id, nome, email, senha, {$campo_rm} AS identificador FROM {$tabela} WHERE {$campo_rm} = ? LIMIT 1";
$stmt = $conn->prepare($sql);

// =========================================================================
// PONTO DE DEBUG 2: VERIFICAR PREPARAÇÃO DA QUERY
// =========================================================================
if ($stmt === false) {
    die("DEBUG 2 - ERRO NA PREPARAÇÃO DA QUERY. Tabela: {$tabela}, Campo RM: {$campo_rm}, SQL: {$sql}. Erro: " . $conn->error);
}

$stmt->bind_param("s", $rm);
$stmt->execute();
$result = $stmt->get_result();

// =========================================================================
// PONTO DE DEBUG 3: VERIFICAR RESULTADO DA QUERY
// =========================================================================
if ($result->num_rows === 1) {
    $usuario = $result->fetch_assoc();
    
    // Se o usuário for encontrado, esta mensagem será exibida
    // die("DEBUG 3 - Usuário encontrado. RM/RMP: " . $usuario['identificador'] . ". Tentando verificar a senha...");

    // Verifica a senha usando password_verify
    if (password_verify($senha, $usuario['senha'])) {
        // die("DEBUG 4 - Senha OK. Login bem-sucedido. Redirecionando para: " . $dashboard_url);
        
        // Regenera o ID da sessão para evitar fixation attacks
        session_regenerate_id(true);

        // Armazena os dados do usuário na sessão
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nome'] = $usuario['nome'];
        $_SESSION['perfil'] = $perfil;
        $_SESSION['logged_in'] = true;
        $_SESSION['identificador'] = $usuario['identificador'];

        // --- ADIÇÃO CRUCIAL PARA O GINCANA.PHP ---
        if ($perfil === 'aluno') {
            // O gincana.php usa este ID para buscar o curso do aluno no banco
            $_SESSION['aluno_id'] = $usuario['id']; 
        } elseif ($perfil === 'professor') {
            // Adicionado para consistência, caso outras páginas precisem
            $_SESSION['professor_id'] = $usuario['id'];
        }
        // ------------------------------------------

        // Redireciona para o dashboard apropriado
        redirect($dashboard_url);

    } else {
        // Se a senha falhar, esta mensagem será exibida
        // die("DEBUG 4 - Senha INCORRETA. Hash do Banco: " . $usuario['senha'] . ". Senha digitada (não hasheada): " . $senha);
        // Senha incorreta
        $_SESSION['erro'] = "RM/RMP ou senha inválidos.";
        redirect('../index.php');
    }
} else {
    // Se o usuário não for encontrado, esta mensagem será exibida
    // die("DEBUG 3 - Usuário NÃO encontrado. RM/RMP digitado: " . $rm . ". Tabela: " . $tabela);
    // Usuário não encontrado
    $_SESSION['erro'] = "RM/RMP ou senha inválidos.";
    redirect('../index.php');
}

$stmt->close();
$conn->close();

?>