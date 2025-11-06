<?php
session_start();
require_once 'db_conn.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$mensagem = "";

// --- Funções de CRUD ---

// Função para obter a lista de matérias (necessário para o formulário de professor)
function get_materias($conn) {
    $materias = [];
    $sql = "SELECT id, nome FROM materia ORDER BY nome";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $materias[] = $row;
        }
    }
    return $materias;
}

// Função para gerar um RMP no padrão "P" + 3 dígitos único
function generate_unique_rmp($conn) {
    do {
        // Gera um número aleatório de 3 dígitos (entre 100 e 999)
        $num = str_pad(mt_rand(100, 999), 3, '0', STR_PAD_LEFT);
        $rmp = "P" . $num;
        $stmt = $conn->prepare("SELECT rmp FROM professor WHERE rmp = ?");
        $stmt->bind_param("s", $rmp);
        $stmt->execute();
        $stmt->store_result();
        $is_unique = $stmt->num_rows === 0;
        $stmt->close();
    } while (!$is_unique);
    return $rmp;
}

// Função para adicionar/editar professor
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $id = $_POST['id'] ?? null;
    $rmp = trim($_POST['rmp'] ?? '');
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $materia_id = $_POST['materia_id'] ?? null;
    $senha = $_POST['senha'] ?? '';

    if ($acao === 'adicionar' || $acao === 'editar') {
        
        // Validação básica
        if (empty($nome) || empty($email) || empty($materia_id)) {
            $mensagem = "⚠️ Todos os campos obrigatórios (Nome, Email, Matéria) devem ser preenchidos.";
        } elseif ($acao === 'adicionar' && empty($senha)) {
            $mensagem = "⚠️ A senha é obrigatória para um novo professor.";
        } elseif ($acao === 'editar' && empty($rmp)) {
            $mensagem = "⚠️ O RMP é obrigatório para edição.";
        }

        if (empty($mensagem)) {
            if ($acao === 'adicionar') {
                // Adicionar - Geração automática de RMP
                $rmp = generate_unique_rmp($conn);
                $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                
                $stmt = $conn->prepare("INSERT INTO professor (rmp, nome, email, materia_id, senha) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssis", $rmp, $nome, $email, $materia_id, $senha_hash);
                
                if ($stmt->execute()) {
                    $mensagem = "✅ Professor adicionado com sucesso! RMP gerado: " . $rmp;
                } else {
                    $mensagem = "❌ Erro ao adicionar professor: " . $stmt->error;
                }
                $stmt->close();
                
            } elseif ($acao === 'editar' && $id) {
                // Editar
                $sql = "UPDATE professor SET rmp = ?, nome = ?, email = ?, materia_id = ? WHERE id = ?";
                $params = "sssis";
                $values = [$rmp, $nome, $email, $materia_id, $id];

                if (!empty($senha)) {
                    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                    $sql = "UPDATE professor SET rmp = ?, nome = ?, email = ?, materia_id = ?, senha = ? WHERE id = ?";
                    $params = "ssissi";
                    $values = [$rmp, $nome, $email, $materia_id, $senha_hash, $id];
                }

                $stmt = $conn->prepare($sql);
                $stmt->bind_param($params, ...$values);
                
                if ($stmt->execute()) {
                    $mensagem = "✅ Professor editado com sucesso!";
                } else {
                    $mensagem = "❌ Erro ao editar professor: " . $stmt->error;
                }
                $stmt->close();
            }
        }
    } elseif ($acao === 'deletar' && $id) {
        // Deletar
        $stmt = $conn->prepare("DELETE FROM professor WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $mensagem = "✅ Professor deletado com sucesso!";
        } else {
            $mensagem = "❌ Erro ao deletar professor: " . $stmt->error;
        }
        $stmt->close();
    }
}

// --- Leitura (Read) ---
$sql_professores = "SELECT p.id, p.rmp, p.nome, p.email, m.nome AS materia_nome 
               FROM professor p
               LEFT JOIN materia m ON p.materia_id = m.id
               ORDER BY p.nome";
$result_professores = $conn->query($sql_professores);
$professores = $result_professores->fetch_all(MYSQLI_ASSOC);

$materias = get_materias($conn);

// --- HTML ---
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Gerenciar Professores - Admin</title>
    <style>
        /* Estilos reutilizados de gerenciar_alunos.php */
        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f6fa;
            margin: 0;
            padding: 0;
        }

        header {
            background: #007bff;
            color: white;
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 {
            font-size: 22px;
        }

        .logout-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 14px;
            border-radius: 8px;
            text-decoration: none;
            transition: 0.3s;
        }

        .logout-btn:hover {
            background: #c82333;
        }

        .container {
            max-width: 1200px;
            margin: 50px auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        h2 {
            color: #333;
            text-align: center;
            margin-bottom: 20px;
        }

        .mensagem {
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            border-radius: 5px;
            font-weight: bold;
        }

        .mensagem.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .mensagem.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        table, th, td {
            border: 1px solid #ddd;
        }

        th, td {
            padding: 12px;
            text-align: left;
        }

        th {
            background-color: #007bff;
            color: white;
        }

        tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        .actions {
            display: flex;
            gap: 5px;
        }

        .edit-btn, .delete-btn {
            padding: 5px 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            color: white;
            text-decoration: none;
        }

        .edit-btn {
            background-color: #ffc107;
        }

        .delete-btn {
            background-color: #dc3545;
        }

        .form-container {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            border: 1px solid #eee;
        }

        .form-container h3 {
            margin-top: 0;
            margin-bottom: 15px;
            color: #007bff;
        }

        .form-container form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .form-container label {
            font-weight: bold;
            display: block;
            margin-bottom: 5px;
        }

        .form-container input[type="text"],
        .form-container input[type="email"],
        .form-container input[type="password"],
        .form-container select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }

        .form-container button {
            grid-column: 1 / -1;
            padding: 10px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: 0.3s;
        }

        .form-container button:hover {
            background-color: #218838;
        }
    </style>
</head>
<body>
    <header>
        <h1>Gerenciar Professores</h1>
        <a href="dashboard.php" class="logout-btn" style="background-color: #6c757d;">Voltar ao Painel</a>
        <a href="logout.php" class="logout-btn">Sair</a>
    </header>

    <div class="container">
        <h2>Gerenciamento de Professores</h2>

        <?php if (!empty($mensagem)): ?>
            <p class="mensagem <?php echo strpos($mensagem, '✅') !== false ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($mensagem); ?>
            </p>
        <?php endif; ?>

        <!-- Formulário de Adição/Edição -->
        <div class="form-container">
            <h3><?php echo isset($_GET['edit']) ? 'Editar Professor' : 'Adicionar Novo Professor'; ?></h3>
            <?php
            $professor_edit = null;
            if (isset($_GET['edit'])) {
                $id_edit = (int)$_GET['edit'];
                $stmt = $conn->prepare("SELECT * FROM professor WHERE id = ?");
                $stmt->bind_param("i", $id_edit);
                $stmt->execute();
                $result_edit = $stmt->get_result();
                if ($result_edit->num_rows === 1) {
                    $professor_edit = $result_edit->fetch_assoc();
                }
                $stmt->close();
            }
            ?>
            <form method="POST">
                <input type="hidden" name="acao" value="<?php echo $professor_edit ? 'editar' : 'adicionar'; ?>">
                <?php if ($professor_edit): ?>
                    <input type="hidden" name="id" value="<?php echo $professor_edit['id']; ?>">
                <?php endif; ?>

                <div>
                    <label for="rmp">RMP (Registro de Matrícula do Professor):</label>
                    <input type="text" id="rmp" name="rmp" value="<?php echo $professor_edit['rmp'] ?? 'Será gerado automaticamente'; ?>" <?php echo $professor_edit ? 'required' : 'readonly'; ?>>
                    <?php if (!$professor_edit): ?>
                        <small style="display: block; color: #6c757d;">P + 3 dígitos aleatórios (Ex: P123).</small>
                    <?php endif; ?>
                </div>
                
                <div>
                    <label for="nome">Nome:</label>
                    <input type="text" id="nome" name="nome" value="<?php echo $professor_edit['nome'] ?? ''; ?>" required>
                </div>

                <div>
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?php echo $professor_edit['email'] ?? ''; ?>" required>
                </div>

                <div>
                    <label for="materia_id">Matéria Principal:</label>
                    <select id="materia_id" name="materia_id" required>
                        <option value="">Selecione a Matéria</option>
                        <?php foreach ($materias as $materia): ?>
                            <option value="<?php echo $materia['id']; ?>" 
                                <?php echo ($professor_edit && $professor_edit['materia_id'] == $materia['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($materia['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="senha">Senha <?php echo $professor_edit ? '(Deixe em branco para não alterar)' : ''; ?>:</label>
                    <input type="password" id="senha" name="senha" <?php echo $professor_edit ? '' : 'required'; ?>>
                </div>
                
                <!-- Espaço em branco para alinhar o botão -->
                <div></div>

                <button type="submit"><?php echo $professor_edit ? 'Salvar Edição' : 'Adicionar Professor'; ?></button>
                <?php if ($professor_edit): ?>
                    <a href="gerenciar_professores.php" style="grid-column: 1 / -1; text-align: center; margin-top: 10px;">Cancelar Edição</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Tabela de Professores -->
        <h3>Lista de Professores Cadastrados (Total: <?php echo count($professores); ?>)</h3>
        <?php if (empty($professores)): ?>
            <p style="text-align: center; color: gray;">Nenhum professor cadastrado.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>RMP</th>
                        <th>Nome</th>
                        <th>Email</th>
                        <th>Matéria</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($professores as $professor): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($professor['id']); ?></td>
                            <td><?php echo htmlspecialchars($professor['rmp']); ?></td>
                            <td><?php echo htmlspecialchars($professor['nome']); ?></td>
                            <td><?php echo htmlspecialchars($professor['email']); ?></td>
                            <td><?php echo htmlspecialchars($professor['materia_nome'] ?? 'N/A'); ?></td>
                            <td class="actions">
                                <a href="?edit=<?php echo $professor['id']; ?>" class="edit-btn">Editar</a>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Tem certeza que deseja deletar o professor <?php echo htmlspecialchars($professor['nome']); ?>?');">
                                    <input type="hidden" name="acao" value="deletar">
                                    <input type="hidden" name="id" value="<?php echo $professor['id']; ?>">
                                    <button type="submit" class="delete-btn">Deletar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
