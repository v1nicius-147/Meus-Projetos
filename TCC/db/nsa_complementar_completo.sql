-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 31/10/2025 às 22:04
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `nsa_complementar`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `admin`
--
CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `nome` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `admin`
--
-- Senha padrão: '1234' (hash: $2y$10$ihcMc2.fIMW8dXnqzgSrI.rgVNPl8El7fpC7TLTCz2rVR4YOSFwfS)
INSERT INTO `admin` (`id`, `usuario`, `senha`, `nome`) VALUES
(1, 'admin', '$2y$10$ihcMc2.fIMW8dXnqzgSrI.rgVNPl8El7fpC7TLTCz2rVR4YOSFwfS', 'Administrador Principal');

-- --------------------------------------------------------

--
-- Estrutura para tabela `advertencias`
--

CREATE TABLE `advertencias` (
  `id` int(11) NOT NULL,
  `aluno_id` int(11) DEFAULT NULL,
  `motivo` text NOT NULL,
  `data_advertencia` datetime DEFAULT current_timestamp(),
  `professor_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `advertencias`
--

INSERT INTO `advertencias` (`id`, `aluno_id`, `motivo`, `data_advertencia`, `professor_id`) VALUES
(1, 1, 'Atraso recorrente na primeira aula.', '2025-10-29 21:06:50', 1),
(2, 1, 'Uso indevido de celular durante a aula de Matemática.', '2025-10-29 21:06:50', 2),
(3, 1, 'Ausência de material didático solicitado.', '2025-10-29 21:06:50', 1),
(4, 1, 'asd', '2025-10-31 18:03:25', 1);

-- --------------------------------------------------------

--
-- Estrutura para tabela `alunos`
--

CREATE TABLE `alunos` (
  `id` int(11) NOT NULL,
  `rm` varchar(20) NOT NULL,
  `curso` varchar(100) DEFAULT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `materia_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `alunos`
--

INSERT INTO `alunos` (`id`, `rm`, `curso`, `nome`, `email`, `senha`, `materia_id`) VALUES
(1, '12345', 'Desenvolvimento de Sistemas', 'João Silva', 'joao@escola.com', '$2y$10$ihcMc2.fIMW8dXnqzgSrI.rgVNPl8El7fpC7TLTCz2rVR4YOSFwfS', 1),
(2, '54321', 'Nutrição', 'Maria Souza', 'maria@escola.com', '$2y$10$ihcMc2.fIMW8dXnqzgSrI.rgVNPl8El7fpC7TLTCz2rVR4YOSFwfS', 2),
(3, '98765', 'Química', 'Pedro Santos', 'pedro@escola.com', '$2y$10$ihcMc2.fIMW8dXnqzgSrI.rgVNPl8El7fpC7TLTCz2rVR4YOSFwfS', 1);

-- --------------------------------------------------------

--
-- Estrutura para tabela `biblioteca`
--

CREATE TABLE `biblioteca` (
  `id` int(11) NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `autor` varchar(100) DEFAULT NULL,
  `quantidade` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `biblioteca`
--

INSERT INTO `biblioteca` (`id`, `titulo`, `autor`, `quantidade`) VALUES
(1, 'Livro 1', 'Autor A', 5),
(2, 'Livro 2', 'Autor B', 2);

-- --------------------------------------------------------

--
-- Estrutura para tabela `cardapio`
--

CREATE TABLE `cardapio` (
  `id` int(11) NOT NULL,
  `data` date NOT NULL,
  `prato_principal` varchar(255) NOT NULL,
  `prato_vegetariano` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `cardapio`
--

INSERT INTO `cardapio` (`id`, `data`, `prato_principal`, `prato_vegetariano`) VALUES
(1, '2025-11-03', 'Feijoada', 'Feijoada Vegana'),
(2, '2025-11-04', 'Frango Assado com Batatas', 'Lasanha de Berinjela'),
(3, '2025-11-05', 'Bife à Parmegiana', 'Escondidinho de Mandioca'),
(4, '2025-11-06', 'Strogonoff de Carne', 'Strogonoff de Palmito'),
(5, '2025-11-07', 'Peixe Grelhado com Purê', 'Salada Completa com Grãos');

-- --------------------------------------------------------

--
-- Estrutura para tabela `emprestimos`
--

CREATE TABLE `emprestimos` (
  `id` int(11) NOT NULL,
  `aluno_id` int(11) DEFAULT NULL,
  `livro_id` int(11) DEFAULT NULL,
  `data_emprestimo` date NOT NULL,
  `data_devolucao` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `emprestimos`
--

INSERT INTO `emprestimos` (`id`, `aluno_id`, `livro_id`, `data_emprestimo`, `data_devolucao`) VALUES
(1, 1, 1, '2025-10-29', '2025-10-30'),
(2, 1, 1, '2025-10-30', '2025-10-30'),
(3, 1, 1, '2025-10-30', '2025-10-30'),
(4, 1, 1, '2025-10-30', '2025-10-30'),
(5, 1, 1, '2025-10-30', '2025-10-30'),
(6, 1, 2, '2025-10-30', '2025-10-30'),
(7, 1, 2, '2025-10-30', '2025-10-30'),
(8, 1, 1, '2025-10-31', '2025-10-31');

-- --------------------------------------------------------

--
-- Estrutura para tabela `entregas`
--

CREATE TABLE `entregas` (
  `id` int(11) NOT NULL,
  `tarefa_id` int(11) DEFAULT NULL,
  `aluno_id` int(11) DEFAULT NULL,
  `data_entrega` datetime DEFAULT current_timestamp(),
  `arquivo_path` varchar(255) DEFAULT NULL,
  `nota` decimal(5,2) DEFAULT NULL,
  `status` enum('nao_entregue','entregue_no_prazo','entregue_atrasado') DEFAULT 'nao_entregue'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `gincana`
--

CREATE TABLE `gincana` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `data_evento` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `gincana_placar`
--

CREATE TABLE `gincana_placar` (
  `id` int(11) NOT NULL,
  `turma` varchar(50) NOT NULL,
  `pontos` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `gincana_placar`
--

INSERT INTO `gincana_placar` (`id`, `turma`, `pontos`) VALUES
(1, 'Desenvolvimento de Sistemas', 100),
(2, 'Desenvolvimento de Sistemas', 50),
(3, 'Desenvolvimento de Sistemas', 20),
(4, 'Nutrição', 80),
(5, 'Nutrição', 40),
(6, 'Nutrição', 10),
(7, 'Química', 120),
(8, 'Química', 60),
(9, 'Química', 30),
(10, 'Meio Ambiente', 70),
(11, 'Meio Ambiente', 35),
(12, 'Meio Ambiente', 15),
(13, 'Administração', 90),
(14, 'Administração', 45),
(15, 'Administração', 25),
(16, 'Desenvolvimento de Sistemas', 170),
(17, 'Nutrição', 130),
(18, 'Química', 210),
(19, 'Meio Ambiente', 120),
(20, 'Administração', 160);

-- --------------------------------------------------------

--
-- Estrutura para tabela `gincana_provas`
--

CREATE TABLE `gincana_provas` (
  `id` int(11) NOT NULL,
  `data` date NOT NULL,
  `turma` varchar(50) NOT NULL,
  `prova` varchar(255) NOT NULL,
  `pontos` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `gincana_provas`
--

INSERT INTO `gincana_provas` (`id`, `data`, `turma`, `prova`, `pontos`) VALUES
(1, '2025-10-30', 'Desenvolvimento de Sistemas', 'Hackathon de Programação', 50),
(2, '2025-10-28', 'Desenvolvimento de Sistemas', 'Quiz de Lógica', 20),
(3, '2025-10-25', 'Desenvolvimento de Sistemas', 'Desafio de Hardware', 30),
(4, '2025-10-30', 'Química', 'Experimento de Titulação', 40),
(5, '2025-10-29', 'Química', 'Gincana de Tabela Periódica', 20),
(6, '2025-10-27', 'Química', 'Desafio de Reações', 60),
(7, '2025-10-26', 'Nutrição', 'Feira de Alimentos Saudáveis', 40),
(8, '2025-10-24', 'Nutrição', 'Quiz de Dietas', 10),
(9, '2025-10-23', 'Administração', 'Simulação de Mercado', 45),
(10, '2025-10-22', 'Administração', 'Apresentação de Projetos', 25),
(11, '2025-10-21', 'Meio Ambiente', 'Coleta Seletiva Pontuada', 35),
(12, '2025-10-20', 'Meio Ambiente', 'Plantio de Mudas', 15),
(13, '2025-10-19', 'Nutrição', 'Culinária Funcional', 30),
(14, '2025-10-18', 'Química', 'Desafio de Laboratório', 10),
(15, '2025-10-30', 'Desenvolvimento de Sistemas', 'Hackathon de Programação', 50),
(16, '2025-10-30', 'Química', 'Experimento de Titulação', 40),
(17, '2025-10-26', 'Nutrição', 'Feira de Alimentos Saudáveis', 40),
(18, '2025-10-23', 'Administração', 'Simulação de Mercado', 45),
(19, '2025-10-21', 'Meio Ambiente', 'Coleta Seletiva Pontuada', 35);

-- --------------------------------------------------------

--
-- Estrutura para tabela `gincana_resultado_prova`
--

CREATE TABLE `gincana_resultado_prova` (
  `id` int(11) NOT NULL,
  `prova_id` int(11) NOT NULL,
  `curso` varchar(100) NOT NULL,
  `colocacao` int(11) NOT NULL,
  `pontos_ganhos` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `gincana_resultado_prova`
--

INSERT INTO `gincana_resultado_prova` (`id`, `prova_id`, `curso`, `colocacao`, `pontos_ganhos`) VALUES
(1, 15, 'Desenvolvimento de Sistemas', 1, 50),
(2, 15, 'Química', 2, 30),
(3, 15, 'Administração', 3, 20),
(4, 16, 'Química', 1, 40),
(5, 16, 'Nutrição', 2, 20),
(6, 16, 'Meio Ambiente', 3, 10),
(7, 17, 'Nutrição', 1, 40),
(8, 17, 'Desenvolvimento de Sistemas', 2, 15),
(9, 17, 'Administração', 3, 5),
(10, 18, 'Administração', 1, 45),
(11, 18, 'Química', 2, 10),
(12, 18, 'Nutrição', 3, 5),
(13, 19, 'Meio Ambiente', 1, 35),
(14, 19, 'Desenvolvimento de Sistemas', 2, 10),
(15, 19, 'Química', 3, 5);

-- --------------------------------------------------------

--
-- Estrutura para tabela `materia`
--

CREATE TABLE `materia` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `materia`
--

INSERT INTO `materia` (`id`, `nome`) VALUES
(1, 'Língua Portuguesa'),
(2, 'Matemática'),
(3, 'Língua Portuguesa'),
(4, 'Matemática');

-- --------------------------------------------------------

--
-- Estrutura para tabela `professor`
--

CREATE TABLE `professor` (
  `id` int(11) NOT NULL,
  `rmp` varchar(20) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `materia_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `professor`
--

INSERT INTO `professor` (`id`, `rmp`, `nome`, `email`, `senha`, `materia_id`) VALUES
(1, 'P123', 'Professor Carlos', 'carlos@escola.com', '$2y$10$ihcMc2.fIMW8dXnqzgSrI.rgVNPl8El7fpC7TLTCz2rVR4YOSFwfS', 1),
(2, 'P456', 'Professora Ana', 'ana@escola.com', '$2y$10$ihcMc2.fIMW8dXnqzgSrI.rgVNPl8El7fpC7TLTCz2rVR4YOSFwfS', 2);

-- --------------------------------------------------------

--
-- Estrutura para tabela `sugestoes`
--

CREATE TABLE `sugestoes` (
  `id` int(11) NOT NULL,
  `aluno_id` int(11) DEFAULT NULL,
  `sugestao` text NOT NULL,
  `data_sugestao` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `tarefas_provas`
--

CREATE TABLE `tarefas_provas` (
  `id` int(11) NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `descricao` text DEFAULT NULL,
  `data_entrega` date NOT NULL,
  `materia_id` int(11) DEFAULT NULL,
  `professor_id` int(11) DEFAULT NULL,
  `tipo` enum('tarefa','prova') DEFAULT 'tarefa'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `votos_cardapio`
--

CREATE TABLE `votos_cardapio` (
  `id` int(11) NOT NULL,
  `aluno_id` int(11) DEFAULT NULL,
  `cardapio_id` int(11) DEFAULT NULL,
  `voto` enum('principal','vegetariano') NOT NULL,
  `data_voto` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `votos_cardapio`
--

INSERT INTO `votos_cardapio` (`id`, `aluno_id`, `cardapio_id`, `voto`, `data_voto`) VALUES
(1, 1, 1, 'principal', '2025-10-31 18:03:25'),
(2, 1, 2, 'vegetariano', '2025-10-31 18:03:25'),
(3, 1, 3, 'principal', '2025-10-31 18:03:25'),
(4, 1, 4, 'vegetariano', '2025-10-31 18:03:25'),
(5, 1, 5, 'principal', '2025-10-31 18:03:25'),
(6, 2, 1, 'vegetariano', '2025-10-31 18:03:25');

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuario` (`usuario`);

--
-- Índices de tabela `advertencias`
--
ALTER TABLE `advertencias`
  ADD PRIMARY KEY (`id`),
  ADD KEY `aluno_id` (`aluno_id`),
  ADD KEY `professor_id` (`professor_id`);

--
-- Índices de tabela `alunos`
--
ALTER TABLE `alunos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `rm` (`rm`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `materia_id` (`materia_id`);

--
-- Índices de tabela `biblioteca`
--
ALTER TABLE `biblioteca`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `cardapio`
--
ALTER TABLE `cardapio`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `data` (`data`);

--
-- Índices de tabela `emprestimos`
--
ALTER TABLE `emprestimos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `aluno_id` (`aluno_id`),
  ADD KEY `livro_id` (`livro_id`);

--
-- Índices de tabela `entregas`
--
ALTER TABLE `entregas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tarefa_id` (`tarefa_id`),
  ADD KEY `aluno_id` (`aluno_id`);

--
-- Índices de tabela `gincana`
--
ALTER TABLE `gincana`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `gincana_placar`
--
ALTER TABLE `gincana_placar`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `gincana_provas`
--
ALTER TABLE `gincana_provas`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `gincana_resultado_prova`
--
ALTER TABLE `gincana_resultado_prova`
  ADD PRIMARY KEY (`id`),
  ADD KEY `prova_id` (`prova_id`);

--
-- Índices de tabela `materia`
--
ALTER TABLE `materia`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `professor`
--
ALTER TABLE `professor`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `rmp` (`rmp`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `materia_id` (`materia_id`);

--
-- Índices de tabela `sugestoes`
--
ALTER TABLE `sugestoes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `aluno_id` (`aluno_id`);

--
-- Índices de tabela `tarefas_provas`
--
ALTER TABLE `tarefas_provas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `materia_id` (`materia_id`),
  ADD KEY `professor_id` (`professor_id`);

--
-- Índices de tabela `votos_cardapio`
--
ALTER TABLE `votos_cardapio`
  ADD PRIMARY KEY (`id`),
  ADD KEY `aluno_id` (`aluno_id`),
  ADD KEY `cardapio_id` (`cardapio_id`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `advertencias`
--
ALTER TABLE `advertencias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de tabela `alunos`
--
ALTER TABLE `alunos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `biblioteca`
--
ALTER TABLE `biblioteca`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `cardapio`
--
ALTER TABLE `cardapio`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `emprestimos`
--
ALTER TABLE `emprestimos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `entregas`
--
ALTER TABLE `entregas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `gincana`
--
ALTER TABLE `gincana`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `gincana_placar`
--
ALTER TABLE `gincana_placar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT de tabela `gincana_provas`
--
ALTER TABLE `gincana_provas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT de tabela `gincana_resultado_prova`
--
ALTER TABLE `gincana_resultado_prova`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de tabela `materia`
--
ALTER TABLE `materia`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de tabela `professor`
--
ALTER TABLE `professor`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `sugestoes`
--
ALTER TABLE `sugestoes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `tarefas_provas`
--
ALTER TABLE `tarefas_provas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `votos_cardapio`
--
ALTER TABLE `votos_cardapio`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `advertencias`
--
ALTER TABLE `advertencias`
  ADD CONSTRAINT `advertencias_ibfk_1` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`),
  ADD CONSTRAINT `advertencias_ibfk_2` FOREIGN KEY (`professor_id`) REFERENCES `professor` (`id`);

--
-- Restrições para tabelas `alunos`
--
ALTER TABLE `alunos`
  ADD CONSTRAINT `alunos_ibfk_1` FOREIGN KEY (`materia_id`) REFERENCES `materia` (`id`);

--
-- Restrições para tabelas `emprestimos`
--
ALTER TABLE `emprestimos`
  ADD CONSTRAINT `emprestimos_ibfk_1` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`),
  ADD CONSTRAINT `emprestimos_ibfk_2` FOREIGN KEY (`livro_id`) REFERENCES `biblioteca` (`id`);

--
-- Restrições para tabelas `entregas`
--
ALTER TABLE `entregas`
  ADD CONSTRAINT `entregas_ibfk_1` FOREIGN KEY (`tarefa_id`) REFERENCES `tarefas_provas` (`id`),
  ADD CONSTRAINT `entregas_ibfk_2` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`);

--
-- Restrições para tabelas `gincana_resultado_prova`
--
ALTER TABLE `gincana_resultado_prova`
  ADD CONSTRAINT `gincana_resultado_prova_ibfk_1` FOREIGN KEY (`prova_id`) REFERENCES `gincana_provas` (`id`);

--
-- Restrições para tabelas `professor`
--
ALTER TABLE `professor`
  ADD CONSTRAINT `professor_ibfk_1` FOREIGN KEY (`materia_id`) REFERENCES `materia` (`id`);

--
-- Restrições para tabelas `sugestoes`
--
ALTER TABLE `sugestoes`
  ADD CONSTRAINT `sugestoes_ibfk_1` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`);

--
-- Restrições para tabelas `tarefas_provas`
--
ALTER TABLE `tarefas_provas`
  ADD CONSTRAINT `tarefas_provas_ibfk_1` FOREIGN KEY (`materia_id`) REFERENCES `materia` (`id`),
  ADD CONSTRAINT `tarefas_provas_ibfk_2` FOREIGN KEY (`professor_id`) REFERENCES `professor` (`id`);

--
-- Restrições para tabelas `votos_cardapio`
--
ALTER TABLE `votos_cardapio`
  ADD CONSTRAINT `votos_cardapio_ibfk_1` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`),
  ADD CONSTRAINT `votos_cardapio_ibfk_2` FOREIGN KEY (`cardapio_id`) REFERENCES `cardapio` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
