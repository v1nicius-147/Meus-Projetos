<?php 
// CORREÇÃO: Removendo tags HTML duplicadas e usando o header.php
include '../includes/header.php';
include '../db/conn.php';

// Buscar todas as matérias diretamente do banco de dados
$sql = "SELECT id, nome FROM materia ORDER BY nome";
$result = $conn->query($sql);
$materias = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $materias[] = $row;
    }
}
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">📚 Gerenciamento de Matérias e Alunos</h1>
        <a href="professor_dashboard.php" class="btn btn-secondary">
            ⬅️ Voltar para o Dashboard
        </a>
    </div>

    <!-- Card para Seleção de Matéria -->
    <div class="card shadow-sm mb-4" id="formulario">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Escolha uma Matéria</h5>
        </div>
        <div class="card-body text-center">
            <div class="mb-3">
                <label for="materia" class="form-label">Matéria:</label>
                <select id="materia" class="form-select">
                    <option value="">Selecione...</option>
                    <?php
                    if (!empty($materias)) {
                        foreach ($materias as $materia) {
                            echo '<option value="' . htmlspecialchars($materia['id']) . '">' . htmlspecialchars($materia['nome']) . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>
            <button id="verAlunos" class="btn btn-primary w-100">Ver Alunos</button>
        </div>
    </div>

    <!-- Card para Exibição de Alunos (Oculto por padrão) -->
    <div class="card shadow-lg fade" id="alunosContainer" style="display:none;">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0" id="alunosTitulo">📋 Alunos da Matéria</h5>
        </div>
        <div class="card-body">
            <!-- Conteúdo da tabela de alunos será inserido aqui -->
            <div id="alunosContent">
                <p class="text-center text-muted">Selecione uma matéria e clique em "Ver Alunos".</p>
            </div>
            <button class="btn btn-secondary mt-3" id="voltar">← Voltar</button>
        </div>
    </div>
</div>

<style>
    /* Estilos para o modo escuro */
    .dark-mode .card {
        background-color: #1e1e1e !important;
        color: #ffffff !important;
    }
    .dark-mode .card-header {
        color: #ffffff !important;
    }
    .dark-mode .form-select {
        background-color: #2c2c2c;
        color: #ffffff;
        border-color: #444;
    }
    .dark-mode .form-select option {
        background-color: #2c2c2c;
        color: #ffffff;
    }
    .dark-mode .text-muted {
        color: #aaa !important;
    }
    .fade {
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    .fade.show {
        opacity: 1;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const selectMateria = document.getElementById('materia');
        const btnVerAlunos = document.getElementById('verAlunos');
        const btnVoltar = document.getElementById('voltar');
        const formulario = document.getElementById('formulario');
        const alunosContainer = document.getElementById('alunosContainer');
        const alunosContent = document.getElementById('alunosContent');
        const alunosTitulo = document.getElementById('alunosTitulo');

        btnVerAlunos.addEventListener('click', function() {
            const materiaId = selectMateria.value;
            const materiaNome = selectMateria.options[selectMateria.selectedIndex].text;
            
            if (materiaId === "") {
                alert("Por favor, selecione uma matéria.");
                return;
            }

            // Esconde o formulário e mostra o container de alunos
            formulario.classList.remove('show');
            formulario.classList.add('fade');
            setTimeout(() => {
                formulario.style.display = 'none';
                alunosContainer.style.display = 'block';
                setTimeout(() => {
                    alunosContainer.classList.add('show');
                }, 10);
            }, 300);

            alunosTitulo.textContent = `📋 Alunos da Matéria: ${materiaNome}`;
            alunosContent.innerHTML = '<p class="text-center text-info">Carregando dados...</p>';

            // Requisição AJAX para buscar os dados dos alunos
            fetch('get_alunos.php?materia_id=' + materiaId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // O HTML da tabela de alunos deve vir do get_alunos.php
                        alunosContent.innerHTML = data.html;
                    } else {
                        alunosContent.innerHTML = `<div class="alert alert-danger">Erro ao carregar dados: ${data.error}</div>`;
                    }
                })
                .catch(error => {
                    console.error('Erro na requisição:', error);
                    alunosContent.innerHTML = '<div class="alert alert-danger">Erro de comunicação com o servidor.</div>';
                });
        });

        btnVoltar.addEventListener('click', function() {
            // Esconde o container de alunos e mostra o formulário
            alunosContainer.classList.remove('show');
            alunosContainer.classList.add('fade');
            setTimeout(() => {
                alunosContainer.style.display = 'none';
                formulario.style.display = 'block';
                setTimeout(() => {
                    formulario.classList.add('show');
                }, 10);
            }, 300);

            alunosTitulo.textContent = "📋 Alunos da Matéria";
            selectMateria.value = "";
        });
    });
</script>

<?php
if (isset($conn)) {
    $conn->close();
}
?>