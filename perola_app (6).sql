defaultdbdefaultdb-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 24/11/2026 às 02:54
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
-- Banco de dados: `perola_app`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `agendamentos`
--

CREATE TABLE `agendamentos` (
  `ID_Agendamento` int(11) NOT NULL,
  `ID_Cliente` int(11) NOT NULL,
  `ID_Profissional` int(11) NOT NULL,
  `Data` date NOT NULL,
  `Horario` time NOT NULL,
  `Status` varchar(10) NOT NULL DEFAULT 'agendado',
  `Forma_Pagamento` varchar(10) DEFAULT NULL,
  `Taxa_Cartao` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `agendamentos`
--

INSERT INTO `agendamentos` (`ID_Agendamento`, `ID_Cliente`, `ID_Profissional`, `Data`, `Horario`, `Status`, `Forma_Pagamento`, `Taxa_Cartao`) VALUES
(1, 1, 3, '2026-11-02', '08:30:00', 'remarcado', NULL, 0.00),
(2, 2, 2, '2026-11-01', '08:00:00', 'pago', 'pix', 0.00),
(3, 3, 1, '2026-11-01', '10:00:00', 'pago', 'debito', 1.20),
(4, 4, 1, '2026-11-01', '11:30:00', 'pago', 'credito', 4.00),
(5, 5, 2, '2026-11-01', '06:00:00', 'pago', 'dinheiro', 0.00),
(6, 5, 3, '2026-11-23', '08:00:00', 'remarcado', NULL, 0.00);

-- --------------------------------------------------------

--
-- Estrutura para tabela `agendamento_servicos`
--

CREATE TABLE `agendamento_servicos` (
  `ID_Agendamento` int(11) NOT NULL,
  `ID_Servico` int(11) NOT NULL,
  `Preco` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `agendamento_servicos`
--

INSERT INTO `agendamento_servicos` (`ID_Agendamento`, `ID_Servico`, `Preco`) VALUES
(1, 1, 100.00),
(1, 4, 85.00),
(2, 8, 75.00),
(3, 3, 120.00),
(4, 1, 100.00),
(5, 5, 60.00),
(6, 7, 40.00);

-- --------------------------------------------------------

--
-- Estrutura para tabela `clientes`
--

CREATE TABLE `clientes` (
  `ID_Cliente` int(11) NOT NULL,
  `Nome` varchar(100) NOT NULL,
  `Telefone` char(11) DEFAULT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `Data_Nascimento` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `clientes`
--

INSERT INTO `clientes` (`ID_Cliente`, `Nome`, `Telefone`, `Email`, `Data_Nascimento`) VALUES
(1, 'Cliente 01', '67890123456', 'cliente01@gmail.com', '2003-02-01'),
(2, 'Cliente 02', '78901234567', 'cliente02@gmail.com', '1998-09-10'),
(3, 'Cliente 03', '89012345678', NULL, '1995-06-07'),
(4, 'Cliente 04', NULL, 'cliente04@gmail.com', '2006-05-04'),
(5, 'Cliente 05', '90123456789', 'cliente05@gmail.com', NULL);

-- --------------------------------------------------------

--
-- Estrutura para tabela `comissoes`
--

CREATE TABLE `comissoes` (
  `ID_Comissao` int(11) NOT NULL,
  `ID_Agendamento` int(11) NOT NULL,
  `ID_Profissional` int(11) NOT NULL,
  `Data` date NOT NULL,
  `Valor_Base` decimal(10,2) NOT NULL,
  `Percentual` decimal(5,2) NOT NULL,
  `Valor` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `comissoes`
--

INSERT INTO `comissoes` (`ID_Comissao`, `ID_Agendamento`, `ID_Profissional`, `Data`, `Valor_Base`, `Percentual`, `Valor`) VALUES
(1, 5, 2, '2026-11-01', 60.00, 30.00, 18.00),
(2, 2, 2, '2026-11-01', 75.00, 30.00, 22.50),
(3, 3, 1, '2026-11-01', 120.00, 35.00, 42.00),
(4, 4, 1, '2026-11-01', 100.00, 35.00, 35.00);

-- --------------------------------------------------------

--
-- Estrutura para tabela `configuracoes`
--

CREATE TABLE `configuracoes` (
  `chave` varchar(30) NOT NULL,
  `valor` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `configuracoes`
--

INSERT INTO `configuracoes` (`chave`, `valor`) VALUES
('taxa_credito', 4.00),
('taxa_debito', 1.00);

-- --------------------------------------------------------

--
-- Estrutura para tabela `contas`
--

CREATE TABLE `contas` (
  `Id` int(11) NOT NULL,
  `tipo` varchar(10) NOT NULL,
  `descricao` varchar(100) NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `vencimento` date NOT NULL,
  `status` varchar(10) NOT NULL DEFAULT 'aberta',
  `data_pagamento` date DEFAULT NULL,
  `ID_Profissional` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `contas`
--

INSERT INTO `contas` (`Id`, `tipo`, `descricao`, `valor`, `vencimento`, `status`, `data_pagamento`, `ID_Profissional`) VALUES
(1, 'pagar', 'Aluguel', 3000.00, '2026-11-30', 'aberta', NULL, NULL),
(2, 'pagar', 'Cpfl', 800.00, '2026-11-10', 'aberta', NULL, NULL),
(3, 'pagar', 'Ourinhos Saneamento', 200.00, '2026-11-20', 'aberta', NULL, NULL),
(4, 'receber', 'Locação diária evento 02/11/26 Hoka', 350.00, '2026-11-02', 'aberta', NULL, NULL),
(5, 'receber', 'Atendimento #5', 60.00, '2026-11-12', 'aberta', NULL, NULL),
(6, 'receber', 'Atendimento #2', 75.00, '2026-11-12', 'aberta', NULL, NULL),
(7, 'receber', 'Atendimento #3', 120.00, '2026-11-12', 'paga', '2026-11-12', NULL),
(8, 'pagar', 'Taxa de cartão - atendimento #3', 1.20, '2026-11-12', 'paga', '2026-11-12', NULL),
(9, 'receber', 'Atendimento #4', 100.00, '2026-11-12', 'paga', '2026-11-12', NULL),
(10, 'pagar', 'Taxa de cartão - atendimento #4', 4.00, '2026-11-12', 'paga', '2026-11-12', NULL);

-- --------------------------------------------------------

--
-- Estrutura para tabela `profissionais`
--

CREATE TABLE `profissionais` (
  `ID_Profissional` int(11) NOT NULL,
  `Nome` varchar(100) NOT NULL,
  `Cargo` varchar(30) NOT NULL,
  `Especialidade` varchar(30) NOT NULL,
  `Percentual_Comissao` decimal(5,2) NOT NULL,
  `Telefone` char(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `profissionais`
--

INSERT INTO `profissionais` (`ID_Profissional`, `Nome`, `Cargo`, `Especialidade`, `Percentual_Comissao`, `Telefone`) VALUES
(1, 'Profissional 01 Cabeleireiro', 'Cabeleireiro', 'Colorista', 35.00, '34567890123'),
(2, 'Profissional 02 Manicure', 'Manicure', 'Unhas', 30.00, '45678901234'),
(3, 'Profissional 03 Cabeleireiro', 'Cabeleireiro', 'Escovista', 25.00, '56789012345');

-- --------------------------------------------------------

--
-- Estrutura para tabela `repasses`
--

CREATE TABLE `repasses` (
  `Id` int(11) NOT NULL,
  `ID_Profissional` int(11) NOT NULL,
  `data_inicio` date NOT NULL,
  `data_fim` date NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `data_repasse` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `servicos`
--

CREATE TABLE `servicos` (
  `ID_Servico` int(11) NOT NULL,
  `Nome_Servico` varchar(100) NOT NULL,
  `Preco` decimal(10,2) NOT NULL,
  `Duracao_Estimada` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `servicos`
--

INSERT INTO `servicos` (`ID_Servico`, `Nome_Servico`, `Preco`, `Duracao_Estimada`) VALUES
(1, 'Corte curto', 100.00, 60),
(2, 'Escova Lisa', 75.00, 45),
(3, 'Corte Longo', 120.00, 80),
(4, 'Escova Modelada', 85.00, 50),
(5, 'Mão - em gel', 60.00, 90),
(6, 'Pé', 40.00, 60),
(7, 'Mão', 40.00, 60),
(8, 'Combo pé e mão', 75.00, 120);

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuarios`
--

CREATE TABLE `usuarios` (
  `ID_Usuario` int(11) NOT NULL,
  `Nome` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Telefone` char(11) NOT NULL,
  `Senha` varchar(255) NOT NULL,
  `perfil` varchar(15) NOT NULL DEFAULT 'atendente',
  `ID_Profissional` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `usuarios`
--

INSERT INTO `usuarios` (`ID_Usuario`, `Nome`, `Email`, `Telefone`, `Senha`, `perfil`, `ID_Profissional`) VALUES
(1, 'Administrador 01', 'admin@perola.com', '12345678901', '$2y$10$Wshl/nktfwsoPEfnNVf/9eq690DS/s6JEZkE4ksqcaEcznKFYypOu', 'admin', NULL),
(2, 'Recepcionista 01', 'recepcao01@perola.com', '23456789012', '$2y$10$iA9vWj/KnuH9LwdEar1F3O7xUH2HC6PEwS/EUpcCQ5ni5z76c.9hO', 'atendente', NULL),
(3, 'Cabeleireiro 01', 'cabeleireiro01@gmail.com', '34567890123', '$2y$10$h570pfPIkmnrOIC71Lu2HuJFP28LFi6Vc1slw4ARe/Y0zCXWbJPvG', 'profissional', 1),
(4, 'Manicure 01', 'manicure01@gmail.com', '45678901234', '$2y$10$sRZ1FsK/OHYpkhtsrdx1ceVa6IUZqRXg9zOLrQe23qYSzG7sR72zy', 'profissional', 2),
(5, 'Cabeleireiro 02', 'cabeleireiro02@gmail.com', '56789012345', '$2y$10$2VHoqkYrWXbtZIdBE9GL/.a6gankI0.SbUclf4elDrlYbVFPZXjaC', 'profissional', 3);

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `agendamentos`
--
ALTER TABLE `agendamentos`
  ADD PRIMARY KEY (`ID_Agendamento`),
  ADD KEY `ID_Cliente` (`ID_Cliente`),
  ADD KEY `ID_Profissional` (`ID_Profissional`);

--
-- Índices de tabela `agendamento_servicos`
--
ALTER TABLE `agendamento_servicos`
  ADD PRIMARY KEY (`ID_Agendamento`,`ID_Servico`),
  ADD KEY `ID_Servico` (`ID_Servico`);

--
-- Índices de tabela `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`ID_Cliente`);

--
-- Índices de tabela `comissoes`
--
ALTER TABLE `comissoes`
  ADD PRIMARY KEY (`ID_Comissao`),
  ADD UNIQUE KEY `ID_Agendamento` (`ID_Agendamento`),
  ADD KEY `ID_Profissional` (`ID_Profissional`);

--
-- Índices de tabela `configuracoes`
--
ALTER TABLE `configuracoes`
  ADD PRIMARY KEY (`chave`);

--
-- Índices de tabela `contas`
--
ALTER TABLE `contas`
  ADD PRIMARY KEY (`Id`),
  ADD KEY `ID_Profissional` (`ID_Profissional`);

--
-- Índices de tabela `profissionais`
--
ALTER TABLE `profissionais`
  ADD PRIMARY KEY (`ID_Profissional`);

--
-- Índices de tabela `repasses`
--
ALTER TABLE `repasses`
  ADD PRIMARY KEY (`Id`),
  ADD KEY `ID_Profissional` (`ID_Profissional`);

--
-- Índices de tabela `servicos`
--
ALTER TABLE `servicos`
  ADD PRIMARY KEY (`ID_Servico`);

--
-- Índices de tabela `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`ID_Usuario`),
  ADD UNIQUE KEY `Email` (`Email`),
  ADD KEY `ID_Profissional` (`ID_Profissional`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `agendamentos`
--
ALTER TABLE `agendamentos`
  MODIFY `ID_Agendamento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `clientes`
--
ALTER TABLE `clientes`
  MODIFY `ID_Cliente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `comissoes`
--
ALTER TABLE `comissoes`
  MODIFY `ID_Comissao` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de tabela `contas`
--
ALTER TABLE `contas`
  MODIFY `Id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de tabela `profissionais`
--
ALTER TABLE `profissionais`
  MODIFY `ID_Profissional` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `repasses`
--
ALTER TABLE `repasses`
  MODIFY `Id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `servicos`
--
ALTER TABLE `servicos`
  MODIFY `ID_Servico` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `ID_Usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `agendamentos`
--
ALTER TABLE `agendamentos`
  ADD CONSTRAINT `agendamentos_ibfk_1` FOREIGN KEY (`ID_Cliente`) REFERENCES `clientes` (`ID_Cliente`),
  ADD CONSTRAINT `agendamentos_ibfk_2` FOREIGN KEY (`ID_Profissional`) REFERENCES `profissionais` (`ID_Profissional`);

--
-- Restrições para tabelas `agendamento_servicos`
--
ALTER TABLE `agendamento_servicos`
  ADD CONSTRAINT `agendamento_servicos_ibfk_1` FOREIGN KEY (`ID_Agendamento`) REFERENCES `agendamentos` (`ID_Agendamento`),
  ADD CONSTRAINT `agendamento_servicos_ibfk_2` FOREIGN KEY (`ID_Servico`) REFERENCES `servicos` (`ID_Servico`);

--
-- Restrições para tabelas `comissoes`
--
ALTER TABLE `comissoes`
  ADD CONSTRAINT `comissoes_ibfk_1` FOREIGN KEY (`ID_Agendamento`) REFERENCES `agendamentos` (`ID_Agendamento`),
  ADD CONSTRAINT `comissoes_ibfk_2` FOREIGN KEY (`ID_Profissional`) REFERENCES `profissionais` (`ID_Profissional`);

--
-- Restrições para tabelas `contas`
--
ALTER TABLE `contas`
  ADD CONSTRAINT `contas_ibfk_1` FOREIGN KEY (`ID_Profissional`) REFERENCES `profissionais` (`ID_Profissional`);

--
-- Restrições para tabelas `repasses`
--
ALTER TABLE `repasses`
  ADD CONSTRAINT `repasses_ibfk_1` FOREIGN KEY (`ID_Profissional`) REFERENCES `profissionais` (`ID_Profissional`);

--
-- Restrições para tabelas `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`ID_Profissional`) REFERENCES `profissionais` (`ID_Profissional`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
