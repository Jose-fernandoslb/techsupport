CREATE DATABASE IF NOT EXISTS techsupport DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE techsupport;

-- Tabela de Usuários
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    type ENUM('user', 'tech', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Chamados (Tickets)
CREATE TABLE IF NOT EXISTS tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_code VARCHAR(20) NOT NULL UNIQUE,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(50) NOT NULL,
    priority ENUM('Baixa', 'Média', 'Alta') DEFAULT 'Média',
    status ENUM('Aberto', 'Em andamento', 'Aguardando resposta', 'Resolvido') DEFAULT 'Aberto',
    user_id INT NOT NULL,
    tech_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (tech_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Tabela de Histórico / Apontamentos do Chamado
CREATE TABLE IF NOT EXISTS ticket_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    status_change VARCHAR(50) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Usuários padrão para teste (Senha para todos: 123456)
INSERT INTO users (id, name, email, username, password, type) VALUES
(1, 'João Silva', 'usuario@techsupport.com', 'joao', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe11TdtR33D3sW5G4sX6v/oA4a02M83.e', 'user'),
(2, 'Carlos Eduardo', 'tecnico@techsupport.com', 'carlos', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe11TdtR33D3sW5G4sX6v/oA4a02M83.e', 'tech'),
(3, 'Administrador', 'admin@techsupport.com', 'admin', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe11TdtR33D3sW5G4sX6v/oA4a02M83.e', 'admin')
ON DUPLICATE KEY UPDATE 
    password=VALUES(password),
    type=VALUES(type);