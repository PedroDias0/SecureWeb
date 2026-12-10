-- SecureWeb: esquema comum às duas versões.
-- Cria duas bases de dados independentes (vulnerável e segura).
-- Os utilizadores iniciais são criados por instalar.php de cada versão.
DROP DATABASE IF EXISTS secureweb_vuln;
DROP DATABASE IF EXISTS secureweb_seguro;
CREATE DATABASE secureweb_vuln  CHARACTER SET utf8mb4;
CREATE DATABASE secureweb_seguro CHARACTER SET utf8mb4;

-- Repetir o bloco abaixo em cada base de dados
USE secureweb_vuln;
CREATE TABLE utilizadores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL,
  password VARCHAR(255) NOT NULL,
  perfil ENUM('user','admin') NOT NULL DEFAULT 'user',
  bio VARCHAR(500) DEFAULT '',
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE mensagens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  utilizador_id INT NOT NULL,
  texto TEXT NOT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE historico_acessos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50),
  ip VARCHAR(45),
  sucesso TINYINT(1) NOT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (username, ip, criado_em)
);

USE secureweb_seguro;
CREATE TABLE utilizadores LIKE secureweb_vuln.utilizadores;
CREATE TABLE mensagens LIKE secureweb_vuln.mensagens;
CREATE TABLE historico_acessos LIKE secureweb_vuln.historico_acessos;
