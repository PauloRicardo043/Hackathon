-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 23/11/2025 às 10:49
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
-- Banco de dados: `iffar_eventos`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `certificados`
--

CREATE TABLE `certificados` (
  `id` int(11) NOT NULL,
  `codigo_certificado` varchar(255) DEFAULT NULL,
  `nome_participante` varchar(255) DEFAULT NULL,
  `nome_evento` varchar(255) DEFAULT NULL,
  `carga_horaria` int(11) DEFAULT NULL,
  `data_evento` date DEFAULT NULL,
  `participante_id` int(11) DEFAULT NULL,
  `evento_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `eventos`
--

CREATE TABLE `eventos` (
  `id` int(11) NOT NULL,
  `nome` varchar(255) NOT NULL,
  `tipo_evento` varchar(100) DEFAULT NULL,
  `descricao` text DEFAULT NULL,
  `area_conhecimento` varchar(150) DEFAULT NULL,
  `data_inicio` date NOT NULL,
  `data_fim` date DEFAULT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fim` time DEFAULT NULL,
  `local_evento` varchar(255) NOT NULL,
  `capacidade_max` int(11) DEFAULT 0,
  `publico_destinado` text DEFAULT NULL,
  `cursos_participantes` text DEFAULT NULL,
  `insc_inicio` date DEFAULT NULL,
  `insc_fim` date DEFAULT NULL,
  `valor` decimal(10,2) DEFAULT 0.00,
  `link_pagamento` varchar(255) DEFAULT NULL,
  `confirmacao_inscricao` varchar(50) DEFAULT 'auto',
  `modalidades` text DEFAULT NULL,
  `link_transmissao` varchar(255) DEFAULT NULL,
  `forma_presenca` varchar(50) DEFAULT NULL,
  `carga_total` int(11) DEFAULT NULL,
  `carga_certificado` int(11) DEFAULT NULL,
  `criterio_certificacao` text DEFAULT NULL,
  `assinatura` varchar(255) DEFAULT NULL,
  `texto_certificado` text DEFAULT NULL,
  `layout_certificado` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'AGUARDANDO APROVAÇÃO',
  `justificativa_admin` text DEFAULT NULL,
  `cancelado` tinyint(1) DEFAULT 0,
  `justificativa_cancelamento` text DEFAULT NULL,
  `banner` varchar(255) DEFAULT NULL,
  `organizador_id` int(11) DEFAULT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `inscricoes`
--

CREATE TABLE `inscricoes` (
  `id` int(11) NOT NULL,
  `evento_id` int(11) DEFAULT NULL,
  `participante_id` int(11) DEFAULT NULL,
  `status` enum('Inscrito','Confirmado','Cancelado') DEFAULT 'Inscrito',
  `status_certificado` enum('Em andamento','Concluído') DEFAULT 'Em andamento'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `participantes`
--

CREATE TABLE `participantes` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `curso` varchar(255) NOT NULL,
  `matricula` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nome` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `tipo_cadastro` enum('Administrador','Organizador','Participante') NOT NULL DEFAULT 'Participante',
  `matricula_funcionario` varchar(50) DEFAULT NULL COMMENT 'Usado para Organizador',
  `estudante` enum('Sim','Não') DEFAULT 'Não',
  `curso` varchar(255) DEFAULT NULL,
  `matricula_aluno` varchar(50) DEFAULT NULL,
  `categoria` varchar(255) DEFAULT NULL,
  `deficiencia` enum('Sim','Não') DEFAULT 'Não',
  `descricao_deficiencia` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Despejando dados para a tabela `usuarios`
--

INSERT INTO `usuarios` (`id`, `nome`, `email`, `senha`, `tipo_cadastro`, `matricula_funcionario`, `estudante`, `curso`, `matricula_aluno`, `categoria`, `deficiencia`, `descricao_deficiencia`) VALUES
(1, 'Administrador', 'admin@admin.com', 'admin', 'Administrador', NULL, 'Não', NULL, NULL, NULL, 'Não', NULL),
(5, 'Organizador', 'org@org.com', 'admin', 'Organizador', '2025002011', '', 'Tecnico em Agricultura', '', 'Professor de outra instituição', 'Não', ''),
(6, 'Participante', 'part@part.com', 'admin', 'Participante', '', 'Não', 'Tecnico em Agricultura', '', 'Comunidade em geral', 'Sim', 'Paraplégico ');

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `certificados`
--
ALTER TABLE `certificados`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo_certificado` (`codigo_certificado`),
  ADD KEY `participante_id` (`participante_id`),
  ADD KEY `evento_id` (`evento_id`);

--
-- Índices de tabela `eventos`
--
ALTER TABLE `eventos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `organizador_id` (`organizador_id`);

--
-- Índices de tabela `inscricoes`
--
ALTER TABLE `inscricoes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `evento_id` (`evento_id`),
  ADD KEY `participante_id` (`participante_id`);

--
-- Índices de tabela `participantes`
--
ALTER TABLE `participantes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Índices de tabela `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `certificados`
--
ALTER TABLE `certificados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `eventos`
--
ALTER TABLE `eventos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `inscricoes`
--
ALTER TABLE `inscricoes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `participantes`
--
ALTER TABLE `participantes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `certificados`
--
ALTER TABLE `certificados`
  ADD CONSTRAINT `certificados_ibfk_1` FOREIGN KEY (`participante_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `certificados_ibfk_2` FOREIGN KEY (`evento_id`) REFERENCES `eventos` (`id`);

--
-- Restrições para tabelas `eventos`
--
ALTER TABLE `eventos`
  ADD CONSTRAINT `eventos_ibfk_1` FOREIGN KEY (`organizador_id`) REFERENCES `usuarios` (`id`);

--
-- Restrições para tabelas `inscricoes`
--
ALTER TABLE `inscricoes`
  ADD CONSTRAINT `inscricoes_ibfk_1` FOREIGN KEY (`evento_id`) REFERENCES `eventos` (`id`),
  ADD CONSTRAINT `inscricoes_ibfk_2` FOREIGN KEY (`participante_id`) REFERENCES `usuarios` (`id`);

--
-- Restrições para tabelas `participantes`
--
ALTER TABLE `participantes`
  ADD CONSTRAINT `participantes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
