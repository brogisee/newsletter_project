<?php
declare(strict_types=1);

// Confirma o perfil e cria a conta com um hash da palavra-passe.
function registerUser(PDO $pdo, int $profile, string $name, string $email, string $password): void {

    $q = $pdo->prepare('SELECT id_perfil FROM perfil WHERE id_perfil=?');

    $q->execute([$profile]);

    if (!$q->fetchColumn()) throw new InvalidArgumentException('Escolhe um perfil válido.');

    $q = $pdo->prepare('INSERT INTO utilizador (id_perfil,nome,email,palavra_passe_hash) VALUES (?,?,?,?)');

    $q->execute([$profile,$name,$email,password_hash($password, PASSWORD_DEFAULT)]);

}

// Procura a conta pelo email, verifica a palavra-passe e devolve o perfil.
function authenticateUser(PDO $pdo, string $email, string $password): ?array {

    $q = $pdo->prepare('SELECT u.id_utilizador AS id,u.id_perfil AS role_id,u.nome AS full_name,u.email,u.palavra_passe_hash AS password_hash,p.nome_perfil AS role_name FROM utilizador u JOIN perfil p ON p.id_perfil=u.id_perfil WHERE u.email=?');

    $q->execute([$email]);

    $user = $q->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) return null;

    unset($user['password_hash']);

    return $user;

}
