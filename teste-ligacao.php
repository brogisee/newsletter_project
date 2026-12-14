<?php
declare(strict_types=1);

require __DIR__ . '/database.php';

header('Content-Type: text/html; charset=utf-8');

header('Cache-Control: no-store');

// Verifica se a base de dados está acessível e se os perfis existem.
$ok = false;

try {

    $pdo = db();

    // Check the actual registration/login columns as well as connectivity.
    $pdo->query('SELECT id_utilizador,id_perfil,nome,email,palavra_passe_hash,moderador,administrador FROM utilizador LIMIT 0');

    $profiles = $pdo->query('SELECT nome_perfil FROM perfil')->fetchAll(PDO::FETCH_COLUMN);

    $ok = in_array('Aluno', $profiles, true) && in_array('Professor', $profiles, true);

    $message = $ok ? 'Ligação estabelecida! As tabelas de utilizadores e perfis estão prontas.' : 'A ligação funciona, mas faltam os perfis Aluno e Professor na tabela perfil.';

} catch (PDOException $ex) {

    http_response_code(503);

    $message = 'Não foi possível verificar a base de dados. Confirma que o MySQL do XAMPP está ativo, que a base iscanews existe com as tabelas em português e que os dados em config.local.php estão corretos.';

}
?>
<!doctype html>
<html lang="pt-PT">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Teste da ligação · IscaNews</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <main class="article">
            <p class="eyebrow">ISCANEWS / CONFIGURAÇÃO</p>
            <h1><?= $ok ? 'Tudo pronto.' : 'Verificar ligação' ?></h1>
            <p class="<?= $ok ? 'notice' : 'error' ?>"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            <?php if ($ok): ?>
            <a class="button" href="index.php?page=register">Criar a primeira conta ↗</a>
            <?php endif; ?>
        </main>
    </body>
</html>
