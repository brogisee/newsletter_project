-- Executar uma única vez numa base iscanews já existente.
USE iscanews;

ALTER TABLE noticia
 ADD COLUMN imagem VARCHAR(500) NULL AFTER texto,
 ADD COLUMN fonte_url VARCHAR(500) NULL AFTER imagem;
