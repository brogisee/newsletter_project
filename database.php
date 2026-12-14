<?php
declare(strict_types=1);

// As definições de ligação ficam em config.local.php.
// Abre a ligação à base de dados e reutiliza-a durante o mesmo pedido.
function db(): PDO {

    static $pdo;

    if (!$pdo) {

        $file = is_file(__DIR__ . '/config.local.php') ? '/config.local.php' : '/config.example.php';

        $config = require __DIR__ . $file;

        $pdo = new PDO(
        "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4",
        $config['username'],
        $config['password'],
        [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
        ]
        );

    }

    return $pdo;

}

// Os nomes alternativos dos campos correspondem aos usados nas páginas.
// Indica os campos de notícia usados na apresentação das páginas.
function newsColumns(): string {

    return 'n.id_noticia AS id,n.titulo AS title,n.resumo AS summary,n.texto AS body,n.categoria AS category,n.data_publicacao AS published_at,n.imagem AS image,n.fonte_url AS source_url';

}

// Indica os campos de sugestão usados pela galeria e pela moderação.
function suggestionColumns(): string {

    return 's.id_sugestao AS id,s.id_autor AS user_id,s.tipo AS kind,s.titulo AS title,s.descricao AS description,s.anexo AS attachment_path,s.data_envio AS created_at,s.data_moderacao AS moderated_at,s.estado AS status';

}
