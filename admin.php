<?php
declare(strict_types=1);

// Confirma o acesso de administrador diretamente na base de dados.
function isAdministrator(int $userId): bool {
    try {
        $q = db()->prepare('SELECT administrador FROM utilizador WHERE id_utilizador=?');
        $q->execute([$userId]);
        return (bool)$q->fetchColumn();
    } catch (PDOException $ex) {
        return false;
    }
}

// Valida uma data no formato usado pelos campos HTML date.
function adminDate(string $value): string {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException('Escolhe uma data válida.');
    }
    return $value;
}

// Guarda uma imagem de notícia validando o conteúdo do ficheiro.
function saveNewsImage(?array $upload): ?string {
    if (!$upload || !isset($upload['error']) || (int)$upload['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ((int)$upload['error'] !== UPLOAD_ERR_OK) throw new InvalidArgumentException('Não foi possível receber a imagem. Tenta uma imagem até 5 MB.');

    $temporaryFile = (string)($upload['tmp_name'] ?? '');
    if ($temporaryFile === '' || !is_uploaded_file($temporaryFile)) throw new InvalidArgumentException('O ficheiro enviado não é uma imagem válida.');
    $size = filesize($temporaryFile);
    if ($size === false || $size > 5 * 1024 * 1024) throw new InvalidArgumentException('A imagem deve ter no máximo 5 MB.');

    $imageTypes = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryFile);
    $details = @getimagesize($temporaryFile);
    if (!isset($imageTypes[$mime]) || !$details || ($details['mime'] ?? '') !== $mime) {
        throw new InvalidArgumentException('Usa uma imagem JPG, PNG ou WebP.');
    }

    $directory = __DIR__ . '/uploads/news';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Não foi possível preparar a pasta das imagens.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $imageTypes[$mime];
    if (!move_uploaded_file($temporaryFile, $directory . '/' . $filename)) {
        throw new RuntimeException('Não foi possível guardar a imagem no servidor.');
    }
    return 'uploads/news/' . $filename;
}

// Só remove imagens com o formato aleatório criado pelo sistema.
function deleteNewsImage(?string $imagePath): void {
    if (!$imagePath || !preg_match('~^uploads/news/[a-f0-9]{32}\.(?:jpg|png|webp)$~', $imagePath)) return;
    $file = __DIR__ . '/' . $imagePath;
    if (is_file($file)) @unlink($file);
}

function saveGalleryUpload(?array $upload, string $kind): ?string {
    if (!$upload || !isset($upload['error']) || (int)$upload['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ((int)$upload['error'] !== UPLOAD_ERR_OK) throw new InvalidArgumentException('Não foi possível receber o ficheiro. Tenta um ficheiro até 5 MB.');
    $temporaryFile = (string)($upload['tmp_name'] ?? '');
    if ($temporaryFile === '' || !is_uploaded_file($temporaryFile)) throw new InvalidArgumentException('O ficheiro enviado não é válido.');
    $size = filesize($temporaryFile);
    if ($size === false || $size > 5 * 1024 * 1024) throw new InvalidArgumentException('O ficheiro deve ter no máximo 5 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryFile);
    $allowed = [];
    if ($kind === 'foto') $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if ($kind === 'video') $allowed = ['video/mp4'=>'mp4','video/webm'=>'webm'];
    if ($kind === 'edicao') $allowed = ['application/pdf'=>'pdf'];
    if (!isset($allowed[$mime])) throw new InvalidArgumentException('Tipo de ficheiro inválido. Usa JPG, PNG ou WebP para fotografias, MP4 ou WebM para vídeos e PDF para edições.');
    if ($kind === 'foto') {
        $details = @getimagesize($temporaryFile);
        if (!$details || ($details['mime'] ?? '') !== $mime) throw new InvalidArgumentException('O ficheiro de fotografia não é uma imagem válida.');
    }
    if ($kind === 'edicao' && @file_get_contents($temporaryFile, false, null, 0, 5) !== '%PDF-') {
        throw new InvalidArgumentException('O ficheiro da edição não é um PDF válido.');
    }
    $directory = __DIR__ . '/uploads/gallery';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) throw new RuntimeException('Não foi possível preparar a pasta uploads/gallery.');
    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($temporaryFile, $directory . '/' . $filename)) throw new RuntimeException('Não foi possível guardar o ficheiro na pasta uploads/gallery.');
    return 'uploads/gallery/' . $filename;
}

function deleteGalleryFile(?string $filePath): void {
    if (!$filePath || !preg_match('~^uploads/gallery/[a-f0-9]{32}\.(?:jpg|png|webp|mp4|webm|pdf)$~', $filePath)) return;
    $file = __DIR__ . '/' . $filePath;
    if (is_file($file)) @unlink($file);
}
// Guarda uma operação do painel depois de confirmar a permissão.
function handleAdminAction(PDO $pdo, int $adminId, string $action, array $data, array $files = []): string {
    $permission = $pdo->prepare('SELECT administrador FROM utilizador WHERE id_utilizador=?');
    $permission->execute([$adminId]);
    if (!$permission->fetchColumn()) {
        throw new InvalidArgumentException('Apenas um administrador pode fazer esta alteração.');
    }

    if ($action === 'admin_save_news') {
        $id = (int)($data['id'] ?? 0);
        $title = trim((string)($data['title'] ?? ''));
        $summary = trim((string)($data['summary'] ?? ''));
        $body = trim((string)($data['body'] ?? ''));
        $category = trim((string)($data['category'] ?? ''));
        $sourceUrl = trim((string)($data['source_url'] ?? ''));
        $sourceParts = $sourceUrl !== '' && filter_var($sourceUrl, FILTER_VALIDATE_URL) ? parse_url($sourceUrl) : false;
        $published = adminDate((string)($data['published_at'] ?? ''));
        $profiles = array_values(array_unique(array_filter(array_map('intval', (array)($data['profile_ids'] ?? [])))));

        if (mb_strlen($title) < 3 || mb_strlen($title) > 180 || mb_strlen($summary) > 300 || $body === '' || strlen($body) > 60000 || mb_strlen($category) > 60) {
            throw new InvalidArgumentException('Confirma o título, o resumo, o texto e a categoria da notícia.');
        }
        if ($sourceUrl !== '' && (strlen($sourceUrl) > 500 || !$sourceParts || !in_array(strtolower((string)($sourceParts['scheme'] ?? '')), ['http','https'], true))) {
            throw new InvalidArgumentException('A ligação da fonte deve ser um endereço HTTP ou HTTPS válido.');
        }
        if (!$profiles) {
            throw new InvalidArgumentException('Seleciona pelo menos um perfil para esta notícia.');
        }
        $marks = implode(',', array_fill(0, count($profiles), '?'));
        $check = $pdo->prepare("SELECT COUNT(*) FROM perfil WHERE id_perfil IN ($marks)");
        $check->execute($profiles);
        if ((int)$check->fetchColumn() !== count($profiles)) {
            throw new InvalidArgumentException('Um dos perfis selecionados não existe.');
        }

        $oldImage = null;
        if ($id > 0) {
            $current = $pdo->prepare('SELECT imagem FROM noticia WHERE id_noticia=?');
            $current->execute([$id]);
            $currentRow = $current->fetch();
            if (!$currentRow) throw new InvalidArgumentException('A notícia selecionada já não existe.');
            $oldImage = $currentRow['imagem'] ?: null;
        }
        $newImage = saveNewsImage($files['image'] ?? null);
        $imagePath = $newImage ?? $oldImage;

        $pdo->beginTransaction();
        try {
            if ($id > 0) {
                $q = $pdo->prepare('UPDATE noticia SET titulo=?,resumo=?,texto=?,categoria=?,data_publicacao=?,imagem=?,fonte_url=? WHERE id_noticia=?');
                $q->execute([$title,$summary ?: null,$body,$category ?: null,$published,$imagePath,$sourceUrl ?: null,$id]);
                if ($q->rowCount() === 0) {
                    $exists = $pdo->prepare('SELECT 1 FROM noticia WHERE id_noticia=?');
                    $exists->execute([$id]);
                    if (!$exists->fetchColumn()) throw new InvalidArgumentException('A notícia selecionada já não existe.');
                }
                $newsId = $id;
                $pdo->prepare('DELETE FROM noti_perf WHERE id_noticia=?')->execute([$newsId]);
            } else {
                $q = $pdo->prepare('INSERT INTO noticia (titulo,resumo,texto,categoria,data_publicacao,imagem,fonte_url) VALUES (?,?,?,?,?,?,?)');
                $q->execute([$title,$summary ?: null,$body,$category ?: null,$published,$imagePath,$sourceUrl ?: null]);
                $newsId = (int)$pdo->lastInsertId();
            }
            $link = $pdo->prepare('INSERT INTO noti_perf (id_noticia,id_perfil) VALUES (?,?)');
            foreach ($profiles as $profileId) $link->execute([$newsId,$profileId]);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            deleteNewsImage($newImage);
            throw $ex;
        }
        if ($newImage && $oldImage) deleteNewsImage($oldImage);
        return 'Notícia guardada.';
    }

    if ($action === 'admin_delete_news') {
        $id = (int)($data['id'] ?? 0);
        if ($id < 1) throw new InvalidArgumentException('A notícia selecionada é inválida.');
        $imageQuery = $pdo->prepare('SELECT imagem FROM noticia WHERE id_noticia=?');
        $imageQuery->execute([$id]);
        $newsImage = $imageQuery->fetchColumn();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM noti_perf WHERE id_noticia=?')->execute([$id]);
            $pdo->prepare('DELETE FROM noticia WHERE id_noticia=?')->execute([$id]);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $ex;
        }
        deleteNewsImage($newsImage ?: null);
        return 'Notícia eliminada.';
    }

    if ($action === 'admin_save_edition') {
        $id = (int)($data['id'] ?? 0);
        $title = trim((string)($data['title'] ?? ''));
        $published = adminDate((string)($data['published_at'] ?? ''));
        if (mb_strlen($title) < 2 || mb_strlen($title) > 180) throw new InvalidArgumentException('O título da edição deve ter entre 2 e 180 caracteres.');
        if ($id > 0) {
            $q = $pdo->prepare('UPDATE edicao SET titulo=?,data_publicacao=? WHERE id_edicao=?');
            $q->execute([$title,$published,$id]);
            $check = $pdo->prepare('SELECT 1 FROM edicao WHERE id_edicao=?');
            $check->execute([$id]);
            if (!$check->fetchColumn()) throw new InvalidArgumentException('A edição selecionada já não existe.');
        } else {
            $q = $pdo->prepare('INSERT INTO edicao (titulo,data_publicacao) VALUES (?,?)');
            $q->execute([$title,$published]);
        }
        return 'Edição guardada.';
    }

    if ($action === 'admin_delete_edition') {
        $id = (int)($data['id'] ?? 0);
        if ($id < 1) throw new InvalidArgumentException('A edição selecionada é inválida.');
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM galeria WHERE id_edicao=?')->execute([$id]);
            $pdo->prepare('DELETE FROM edicao WHERE id_edicao=?')->execute([$id]);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $ex;
        }
        return 'Edição e conteúdos associados eliminados.';
    }

    if ($action === 'admin_save_gallery') {
        $id = (int)($data['id'] ?? 0);
        $editionId = (int)($data['edition_id'] ?? 0);
        $title = trim((string)($data['title'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $kind = (string)($data['kind'] ?? '');
        $url = trim((string)($data['file'] ?? ''));
        $parsed = $url !== '' && filter_var($url, FILTER_VALIDATE_URL) ? parse_url($url) : false;

        if ($editionId < 1 || mb_strlen($title) < 2 || mb_strlen($title) > 180 || mb_strlen($description) > 5000 || !in_array($kind, ['edicao','foto','video'], true)) {
            throw new InvalidArgumentException('Confirma a edição, o título, a descrição e o tipo de conteúdo.');
        }
        if ($url !== '' && (strlen($url) > 500 || !$parsed || !in_array(strtolower((string)($parsed['scheme'] ?? '')), ['http','https'], true))) {
            throw new InvalidArgumentException('A ligação deve ser um endereço HTTP ou HTTPS válido.');
        }
        $edition = $pdo->prepare('SELECT 1 FROM edicao WHERE id_edicao=?');
        $edition->execute([$editionId]);
        if (!$edition->fetchColumn()) throw new InvalidArgumentException('Seleciona uma edição existente.');

        $currentFile = '';
        if ($id > 0) {
            $current = $pdo->prepare('SELECT ficheiro FROM galeria WHERE id_galeria=?');
            $current->execute([$id]);
            $currentFile = $current->fetchColumn();
            if ($currentFile === false) throw new InvalidArgumentException('O conteúdo selecionado já não existe.');
            $currentFile = (string)$currentFile;
        }
        $uploadedFile = saveGalleryUpload($files['media_upload'] ?? null, $kind);
        $file = $uploadedFile ?? ($url !== '' ? $url : $currentFile);
        if ($file === '') throw new InvalidArgumentException('Escolhe um ficheiro para carregar ou indica um endereço HTTP ou HTTPS.');

        try {
            if ($id > 0) {
                $q = $pdo->prepare('UPDATE galeria SET id_edicao=?,titulo=?,descricao=?,tipo=?,ficheiro=? WHERE id_galeria=?');
                $q->execute([$editionId,$title,$description ?: null,$kind,$file,$id]);
            } else {
                $q = $pdo->prepare('INSERT INTO galeria (id_edicao,titulo,descricao,tipo,ficheiro) VALUES (?,?,?,?,?)');
                $q->execute([$editionId,$title,$description ?: null,$kind,$file]);
            }
        } catch (Throwable $ex) {
            if ($uploadedFile) deleteGalleryFile($uploadedFile);
            throw $ex;
        }
        if ($uploadedFile && $currentFile !== '') deleteGalleryFile($currentFile);
        if (!$uploadedFile && $url !== '' && $url !== $currentFile) deleteGalleryFile($currentFile);
        return 'Conteúdo da galeria guardado.';
    }

    if ($action === 'admin_delete_gallery') {
        $id = (int)($data['id'] ?? 0);
        if ($id < 1) throw new InvalidArgumentException('O conteúdo selecionado é inválido.');
        $q = $pdo->prepare('SELECT ficheiro FROM galeria WHERE id_galeria=?');
        $q->execute([$id]);
        $file = $q->fetchColumn();
        if ($file === false) throw new InvalidArgumentException('O conteúdo selecionado já não existe.');
        $pdo->prepare('DELETE FROM galeria WHERE id_galeria=?')->execute([$id]);
        deleteGalleryFile((string)$file);
        return 'Conteúdo eliminado da galeria.';
    }
    if ($action === 'admin_update_user') {
        $targetId = (int)($data['user_id'] ?? 0);
        if ($targetId < 1) throw new InvalidArgumentException('A conta selecionada é inválida.');
        $isModerator = isset($data['moderador']) && (string)$data['moderador'] === '1';
        $isAdmin = isset($data['administrador']) && (string)$data['administrador'] === '1';
        $q = $pdo->prepare('SELECT administrador FROM utilizador WHERE id_utilizador=?');
        $q->execute([$targetId]);
        $wasAdmin = $q->fetchColumn();
        if ($wasAdmin === false) throw new InvalidArgumentException('A conta selecionada já não existe.');
        if ($targetId === $adminId && !$isAdmin) throw new InvalidArgumentException('Não podes retirar a permissão de administrador à tua própria conta.');
        if ((bool)$wasAdmin && !$isAdmin) {
            $count = (int)$pdo->query('SELECT COUNT(*) FROM utilizador WHERE administrador=TRUE')->fetchColumn();
            if ($count <= 1) throw new InvalidArgumentException('O site tem de manter pelo menos um administrador.');
        }
        $q = $pdo->prepare('UPDATE utilizador SET moderador=?,administrador=? WHERE id_utilizador=?');
        $q->execute([$isModerator ? 1 : 0,$isAdmin ? 1 : 0,$targetId]);
        return 'Permissões da conta atualizadas.';
    }

    throw new InvalidArgumentException('A operação de administração não é válida.');
}
