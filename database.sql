-- Instalação nova APENAS. Se já criaste as sete tabelas, não executes este ficheiro.
CREATE DATABASE IF NOT EXISTS iscanews CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE iscanews;
CREATE TABLE perfil (
 id_perfil INT AUTO_INCREMENT PRIMARY KEY,
 nome_perfil VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE utilizador (
 id_utilizador INT AUTO_INCREMENT PRIMARY KEY,
 id_perfil INT NOT NULL,
 nome VARCHAR(100) NOT NULL,
 email VARCHAR(150) NOT NULL UNIQUE,
 palavra_passe_hash VARCHAR(255) NOT NULL,
 moderador BOOLEAN NOT NULL DEFAULT FALSE,
 administrador BOOLEAN NOT NULL DEFAULT FALSE,
 FOREIGN KEY (id_perfil) REFERENCES perfil(id_perfil)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE noticia (
 id_noticia INT AUTO_INCREMENT PRIMARY KEY,
 titulo VARCHAR(180) NOT NULL,
 resumo VARCHAR(300),
 texto TEXT NOT NULL,
 imagem VARCHAR(500),
 fonte_url VARCHAR(500),
 categoria VARCHAR(60),
 data_publicacao DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE noti_perf (
 id_noticia INT NOT NULL,
 id_perfil INT NOT NULL,
 PRIMARY KEY (id_noticia,id_perfil),
 FOREIGN KEY (id_noticia) REFERENCES noticia(id_noticia),
 FOREIGN KEY (id_perfil) REFERENCES perfil(id_perfil)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE edicao (
 id_edicao INT AUTO_INCREMENT PRIMARY KEY,
 titulo VARCHAR(180) NOT NULL,
 data_publicacao DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE galeria (
 id_galeria INT AUTO_INCREMENT PRIMARY KEY,
 id_edicao INT NOT NULL,
 titulo VARCHAR(180) NOT NULL,
 descricao TEXT,
 tipo ENUM('edicao','foto','video') NOT NULL,
 ficheiro VARCHAR(500) NOT NULL,
 FOREIGN KEY (id_edicao) REFERENCES edicao(id_edicao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE sugestao (
 id_sugestao INT AUTO_INCREMENT PRIMARY KEY,
 id_autor INT NOT NULL,
 id_moderator INT NULL,
 tipo ENUM('tema','noticia') NOT NULL,
 titulo VARCHAR(180) NOT NULL,
 descricao TEXT NOT NULL,
 anexo VARCHAR(500),
 estado ENUM('pendente','aceite','rejeitada') NOT NULL DEFAULT 'pendente',
 data_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 data_moderacao DATETIME NULL,
 FOREIGN KEY (id_autor) REFERENCES utilizador(id_utilizador),
 FOREIGN KEY (id_moderator) REFERENCES utilizador(id_utilizador)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO perfil (nome_perfil) VALUES ('Aluno'),('Professor');
