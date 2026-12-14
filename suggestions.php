<?php
declare(strict_types=1);

// Consulta a permissão de moderação da conta.
function isModerator(int $userId): bool {

    try {

        $q = db()->prepare('SELECT (moderador OR administrador) FROM utilizador WHERE id_utilizador=?');

        $q->execute([$userId]);

        return (bool)$q->fetchColumn();

    } catch (PDOException $ex) {
        return false;
    }

}

// Valida a proposta e o anexo opcional e guarda a sugestão como pendente.
function submitSuggestion(PDO $pdo, int $userId, array $data, ?array $file): void {

    $kind = (string)($data['kind'] ?? '');

    $title = trim((string)($data['title'] ?? ''));

    $description = trim((string)($data['description'] ?? ''));

    if (!in_array($kind, ['tema','noticia'], true) || mb_strlen($title) < 3 || mb_strlen($title) > 180 || mb_strlen($description) < 10 || mb_strlen($description) > 5000) {

        throw new InvalidArgumentException('Escolhe o tipo, escreve um título entre 3 e 180 caracteres e uma descrição entre 10 e 5000 caracteres.');

    }

    $stored = null;
    $original = null;
    $mime = null;

    if ($file && (int)$file['error'] !== UPLOAD_ERR_NO_FILE) {

        if ((int)$file['error'] !== UPLOAD_ERR_OK || (int)$file['size'] > 5 * 1024 * 1024) throw new InvalidArgumentException('O anexo não foi recebido ou ultrapassa o limite de 5 MB.');

        if (!is_uploaded_file($file['tmp_name'])) throw new InvalidArgumentException('O anexo é inválido.');

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

        $types = ['image/jpeg'=>'jpg','image/png'=>'png','application/pdf'=>'pdf'];

        if (!isset($types[$mime])) throw new InvalidArgumentException('Envia apenas um ficheiro JPG, PNG ou PDF.');

        $original = mb_substr(basename(str_replace('\\', '/', (string)$file['name'])), 0, 180);

        $stored = bin2hex(random_bytes(24)) . '.' . $types[$mime];

        $directory = __DIR__ . '/storage/attachments';

        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) throw new RuntimeException('Storage unavailable');

        if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $stored)) throw new RuntimeException('Upload failed');

    }

    try {

        $q = $pdo->prepare('INSERT INTO sugestao (id_autor,tipo,titulo,descricao,anexo) VALUES (?,?,?,?,?)');

        $q->execute([$userId,$kind,$title,$description,$stored]);

    } catch (Throwable $ex) {

        if ($stored) unlink(__DIR__ . '/storage/attachments/' . $stored);

        throw $ex;

    }

}

// Confirma a permissão e regista a decisão sobre uma sugestão pendente.
function moderateSuggestion(PDO $pdo, int $moderatorId, int $id, string $decision): void {

    if (!in_array($decision, ['accepted','rejected'], true)) throw new InvalidArgumentException('Escolhe uma decisão válida.');

    // Confirma a permissão antes de guardar uma decisão.
    $q = $pdo->prepare('SELECT (moderador OR administrador) FROM utilizador WHERE id_utilizador=?');

    $q->execute([$moderatorId]);

    if (!$q->fetchColumn()) throw new InvalidArgumentException('Não tens permissão para moderar sugestões.');

    $q = $pdo->prepare("UPDATE sugestao SET estado=?,id_moderator=?,data_moderacao=CURRENT_TIMESTAMP WHERE id_sugestao=? AND estado='pendente'");

    $q->execute([$decision === 'accepted' ? 'aceite' : 'rejeitada',$moderatorId,$id]);

    if ($q->rowCount() !== 1) throw new InvalidArgumentException('Esta sugestão já foi analisada ou não existe. Atualiza a lista.');

}

// Verifica a autorização antes de enviar o ficheiro ao navegador.
function serveAttachment(PDO $pdo, int $id, int $userId, bool $moderator): never {

    $q = $pdo->prepare('SELECT '.suggestionColumns().' FROM sugestao s WHERE s.id_sugestao=?');
    $q->execute([$id]);
    $s=$q->fetch();

    if (!$s || !$s['attachment_path'] || (!$moderator && (int)$s['user_id'] !== $userId && $s['status'] !== 'aceite')) {

        http_response_code(404);
        exit('Anexo indisponível.');

    }

    $path = __DIR__ . '/storage/attachments/' . basename($s['attachment_path']);

    if (!is_file($path)) {
        http_response_code(404);
        exit('Anexo indisponível.');
    }

    header('Content-Type: application/octet-stream');

    header('Content-Disposition: attachment; filename="anexo-'.(int)$s['id'].'.'.pathinfo($path, PATHINFO_EXTENSION).'"');

    header('Content-Length: '.filesize($path));

    readfile($path);
    exit;

}
