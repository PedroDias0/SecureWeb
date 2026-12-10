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
  INDEX (username, ip, criado_em),
  INDEX (ip, criado_em)
);

USE secureweb_seguro;
CREATE TABLE utilizadores LIKE secureweb_vuln.utilizadores;
CREATE TABLE mensagens LIKE secureweb_vuln.mensagens;
CREATE TABLE historico_acessos LIKE secureweb_vuln.historico_acessos;
-- Integridade referencial (só na segura): apagar um utilizador apaga as suas mensagens.
-- (CREATE TABLE ... LIKE não copia chaves estrangeiras, por isso é acrescentada aqui.)
ALTER TABLE mensagens ADD CONSTRAINT fk_mensagens_utilizador
  FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE;

-- Privilégio mínimo: utilizador próprio da aplicação segura, só com SELECT/INSERT/UPDATE/DELETE
-- e só na sua base de dados. Numa instalação real, trocar a palavra-passe e defini-la em DB_PASS.
-- (criado para localhost, 127.0.0.1 e ::1: conforme o sistema, a ligação local chega por qualquer um)
DROP USER IF EXISTS 'secureweb_app'@'localhost';
CREATE USER 'secureweb_app'@'localhost' IDENTIFIED BY 'SecureWeb#App2024';
GRANT SELECT, INSERT, UPDATE, DELETE ON secureweb_seguro.* TO 'secureweb_app'@'localhost';
DROP USER IF EXISTS 'secureweb_app'@'127.0.0.1';
CREATE USER 'secureweb_app'@'127.0.0.1' IDENTIFIED BY 'SecureWeb#App2024';
GRANT SELECT, INSERT, UPDATE, DELETE ON secureweb_seguro.* TO 'secureweb_app'@'127.0.0.1';
DROP USER IF EXISTS 'secureweb_app'@'::1';
CREATE USER 'secureweb_app'@'::1' IDENTIFIED BY 'SecureWeb#App2024';
GRANT SELECT, INSERT, UPDATE, DELETE ON secureweb_seguro.* TO 'secureweb_app'@'::1';
FLUSH PRIVILEGES;
