<?php
// Carrega os dados do painel e prepara os formulários de edição.
$adminNotice = $_SESSION['admin_notice'] ?? '';
unset($_SESSION['admin_notice']);

$newsForm = ['id'=>0,'title'=>'','summary'=>'','body'=>'','category'=>'','source_url'=>'','image'=>null,'published_at'=>date('Y-m-d'),'profile_ids'=>[]];
$editionForm = ['id'=>0,'title'=>'','published_at'=>date('Y-m-d')];
$galleryForm = ['id'=>0,'edition_id'=>0,'title'=>'','description'=>'','kind'=>'foto','file'=>''];

$editingNewsId = (int)($_GET['edit_news'] ?? 0);
$editingEditionId = (int)($_GET['edit_edition'] ?? 0);
$editingGalleryId = (int)($_GET['edit_gallery'] ?? 0);

if (($_POST['action'] ?? '') === 'admin_save_news') $editingNewsId = (int)($_POST['id'] ?? 0);
if (($_POST['action'] ?? '') === 'admin_save_edition') $editingEditionId = (int)($_POST['id'] ?? 0);
if (($_POST['action'] ?? '') === 'admin_save_gallery') $editingGalleryId = (int)($_POST['id'] ?? 0);

try {
    $adminNews = db()->query('SELECT id_noticia,titulo,data_publicacao FROM noticia ORDER BY data_publicacao DESC,id_noticia DESC')->fetchAll();
    $adminEditions = db()->query('SELECT id_edicao,titulo,data_publicacao FROM edicao ORDER BY data_publicacao DESC,id_edicao DESC')->fetchAll();
    $adminGallery = db()->query('SELECT g.id_galeria,g.titulo,g.tipo,e.titulo AS edition_title FROM galeria g JOIN edicao e ON e.id_edicao=g.id_edicao ORDER BY e.data_publicacao DESC,g.id_galeria DESC')->fetchAll();
    $adminProfiles = db()->query('SELECT id_perfil,nome_perfil FROM perfil ORDER BY id_perfil')->fetchAll();
    $adminUsers = db()->query('SELECT u.id_utilizador,u.nome,u.email,u.moderador,u.administrador,p.nome_perfil FROM utilizador u JOIN perfil p ON p.id_perfil=u.id_perfil ORDER BY u.nome')->fetchAll();
    $pendingCount = (int)db()->query("SELECT COUNT(*) FROM sugestao WHERE estado='pendente'")->fetchColumn();
    $pendingRequests = db()->query("SELECT s.id_sugestao,s.tipo,s.titulo,s.data_envio,u.nome FROM sugestao s JOIN utilizador u ON u.id_utilizador=s.id_autor WHERE s.estado='pendente' ORDER BY s.data_envio,s.id_sugestao LIMIT 5")->fetchAll();

    if ($editingNewsId > 0) {
        $q = db()->prepare('SELECT id_noticia,titulo,resumo,texto,categoria,data_publicacao,imagem,fonte_url FROM noticia WHERE id_noticia=?');
        $q->execute([$editingNewsId]);
        if ($row = $q->fetch()) {
            $newsForm = ['id'=>(int)$row['id_noticia'],'title'=>$row['titulo'],'summary'=>$row['resumo'] ?? '', 'body'=>$row['texto'],'category'=>$row['categoria'] ?? '', 'source_url'=>$row['fonte_url'] ?? '', 'image'=>$row['imagem'] ?? null, 'published_at'=>$row['data_publicacao'],'profile_ids'=>[]];
            $links = db()->prepare('SELECT id_perfil FROM noti_perf WHERE id_noticia=?');
            $links->execute([$editingNewsId]);
            $newsForm['profile_ids'] = array_map('intval', array_column($links->fetchAll(), 'id_perfil'));
        }
    }
    if ($editingEditionId > 0) {
        $q = db()->prepare('SELECT id_edicao,titulo,data_publicacao FROM edicao WHERE id_edicao=?');
        $q->execute([$editingEditionId]);
        if ($row = $q->fetch()) $editionForm = ['id'=>(int)$row['id_edicao'],'title'=>$row['titulo'],'published_at'=>$row['data_publicacao']];
    }
    if ($editingGalleryId > 0) {
        $q = db()->prepare('SELECT id_galeria,id_edicao,titulo,descricao,tipo,ficheiro FROM galeria WHERE id_galeria=?');
        $q->execute([$editingGalleryId]);
        if ($row = $q->fetch()) $galleryForm = ['id'=>(int)$row['id_galeria'],'edition_id'=>(int)$row['id_edicao'],'title'=>$row['titulo'],'description'=>$row['descricao'] ?? '', 'kind'=>$row['tipo'],'file'=>$row['ficheiro']];
    }
} catch (PDOException $ex) {
    $adminLoadError = 'Não foi possível carregar os dados do painel. Confirma se as tabelas estão disponíveis.';
    $adminNews = $adminEditions = $adminGallery = $adminProfiles = $adminUsers = $pendingRequests = [];
    $pendingCount = 0;
}

// Em caso de validação, conserva o que foi escrito nos campos da notícia.
if (($_POST['action'] ?? '') === 'admin_save_news') {
    $newsForm = array_merge($newsForm, [
        'id'=>(int)($_POST['id'] ?? 0),
        'title'=>(string)($_POST['title'] ?? ''),
        'summary'=>(string)($_POST['summary'] ?? ''),
        'body'=>(string)($_POST['body'] ?? ''),
        'category'=>(string)($_POST['category'] ?? ''),
        'source_url'=>(string)($_POST['source_url'] ?? ''),
        'published_at'=>(string)($_POST['published_at'] ?? ''),
        'profile_ids'=>array_map('intval',(array)($_POST['profile_ids'] ?? [])),
    ]);
}
if (($_POST['action'] ?? '') === 'admin_save_edition') {
    $editionForm = array_merge($editionForm, ['id'=>(int)($_POST['id'] ?? 0),'title'=>(string)($_POST['title'] ?? ''),'published_at'=>(string)($_POST['published_at'] ?? '')]);
}
if (($_POST['action'] ?? '') === 'admin_save_gallery') {
    $galleryForm = array_merge($galleryForm, ['id'=>(int)($_POST['id'] ?? 0),'edition_id'=>(int)($_POST['edition_id'] ?? 0),'title'=>(string)($_POST['title'] ?? ''),'description'=>(string)($_POST['description'] ?? ''),'kind'=>(string)($_POST['kind'] ?? 'foto'),'file'=>(string)($_POST['file'] ?? '')]);
}
?>
<section class="page-content admin-panel">
    <p class="eyebrow">GESTÃO DA ISCANews</p>
    <div class="section-heading admin-heading">
        <div>
            <h1>Painel de <em>administração.</em></h1>
            <p class="muted">Gere os conteúdos e acompanha as propostas da comunidade.</p>
        </div>
        <a class="button voice-button" href="?page=moderation">Ver sugestões pendentes (<?= (int)$pendingCount ?>) <span>↗</span></a>
    </div>

    <?php if ($adminNotice): ?><p class="notice" role="status"><?= e($adminNotice) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><div class="error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if (!empty($adminLoadError)): ?><div class="error" role="alert"><?= e($adminLoadError) ?></div><?php endif; ?>

    <section class="admin-section" id="pedidos">
        <div class="admin-section-heading"><div><p class="eyebrow">01 / COMUNIDADE</p><h2>Pedidos e sugestões</h2></div><a class="text-link" href="?page=moderation">Abrir moderação ↗</a></div>
        <p class="muted">Existem <strong><?= (int)$pendingCount ?></strong> sugestões por analisar. As decisões são feitas na área de moderação.</p>
        <?php if (!$pendingRequests): ?>
        <div class="empty-state"><h3>Não há pedidos pendentes.</h3><p>Quando alguém enviar uma sugestão, ela aparecerá aqui.</p></div>
        <?php else: ?>
        <div class="admin-list">
            <?php foreach ($pendingRequests as $request): ?>
            <article class="admin-list-row">
                <div><span class="admin-tag"><?= $request['tipo']==='tema'?'Tema':'Notícia' ?></span><h3><?= e($request['titulo']) ?></h3><p class="fine-print">Por <?= e($request['nome']) ?> · <?= date('d.m.Y H:i',strtotime($request['data_envio'])) ?></p></div>
                <a class="text-link" href="?page=moderation">Analisar ↗</a>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <div class="admin-grid">
        <section class="admin-section admin-card" id="noticias">
            <p class="eyebrow">02 / PUBLICAÇÕES</p>
            <h2><?= $newsForm['id']?'Editar notícia':'Adicionar notícia' ?></h2>
            <form method="post" class="admin-form" enctype="multipart/form-data">
                <?php token(); ?><input type="hidden" name="action" value="admin_save_news"><input type="hidden" name="id" value="<?= (int)$newsForm['id'] ?>">
                <label for="admin-news-title">Título</label><input id="admin-news-title" name="title" maxlength="180" required value="<?= e($newsForm['title']) ?>">
                <label for="admin-news-summary">Resumo</label><textarea id="admin-news-summary" name="summary" rows="3" maxlength="300"><?= e($newsForm['summary']) ?></textarea>
                <label for="admin-news-body">Texto</label><textarea id="admin-news-body" name="body" rows="7" required><?= e($newsForm['body']) ?></textarea>
                <label for="admin-news-category">Categoria</label><input id="admin-news-category" name="category" maxlength="60" value="<?= e($newsForm['category']) ?>">
                <label for="admin-news-image">Imagem (opcional)</label><input id="admin-news-image" type="file" name="image" accept="image/jpeg,image/png,image/webp"><p class="fine-print">JPG, PNG ou WebP, até 5 MB. Ao editar, deixa vazio para manter a imagem atual.</p>
                <?php if (!empty($newsForm['image'])): ?><img class="admin-image-preview" src="<?= e($newsForm['image']) ?>" alt="Imagem atual da notícia"><?php endif; ?>
                <label for="admin-news-source">Ligação da notícia original (opcional)</label><input id="admin-news-source" type="url" name="source_url" maxlength="500" placeholder="https://www.ua.pt/..." value="<?= e($newsForm['source_url']) ?>">
                <label for="admin-news-date">Data de publicação</label><input id="admin-news-date" type="date" name="published_at" required value="<?= e($newsForm['published_at']) ?>">
                <fieldset class="admin-checks"><legend>Mostrar a</legend>
                    <?php foreach ($adminProfiles as $profile): ?><label class="admin-check"><input type="checkbox" name="profile_ids[]" value="<?= (int)$profile['id_perfil'] ?>" <?= in_array((int)$profile['id_perfil'],$newsForm['profile_ids'],true)?'checked':'' ?>><span><?= e($profile['nome_perfil']) ?></span></label><?php endforeach; ?>
                </fieldset>
                <div class="admin-form-actions"><button class="button"><?= $newsForm['id']?'Guardar alterações':'Publicar notícia' ?> <span>↗</span></button><?php if ($newsForm['id']): ?><a class="text-link" href="?page=admin#noticias">Cancelar edição</a><?php endif; ?></div>
            </form>
            <h3 class="admin-subheading">Notícias existentes</h3>
            <div class="admin-list">
                <?php if (!$adminNews): ?><p class="muted">Ainda não existem notícias.</p><?php endif; ?>
                <?php foreach ($adminNews as $item): ?><article class="admin-list-row"><div><h3><?= e($item['titulo']) ?></h3><p class="fine-print"><?= date('d.m.Y',strtotime($item['data_publicacao'])) ?></p></div><div class="admin-row-actions"><a class="text-link" href="?page=admin&amp;edit_news=<?= (int)$item['id_noticia'] ?>#noticias">Editar</a><form method="post" onsubmit="return confirm('Eliminar esta notícia?')"><?php token(); ?><input type="hidden" name="action" value="admin_delete_news"><input type="hidden" name="id" value="<?= (int)$item['id_noticia'] ?>"><button class="text-button">Eliminar</button></form></div></article><?php endforeach; ?>
            </div>
        </section>

        <section class="admin-section admin-card" id="edicoes">
            <p class="eyebrow">03 / NEWSLETTER</p>
            <h2><?= $editionForm['id']?'Editar edição':'Adicionar edição' ?></h2>
            <form method="post" class="admin-form">
                <?php token(); ?><input type="hidden" name="action" value="admin_save_edition"><input type="hidden" name="id" value="<?= (int)$editionForm['id'] ?>">
                <label for="admin-edition-title">Título da edição</label><input id="admin-edition-title" name="title" maxlength="180" required value="<?= e($editionForm['title']) ?>">
                <label for="admin-edition-date">Data de publicação</label><input id="admin-edition-date" type="date" name="published_at" required value="<?= e($editionForm['published_at']) ?>">
                <div class="admin-form-actions"><button class="button"><?= $editionForm['id']?'Guardar edição':'Criar edição' ?> <span>↗</span></button><?php if ($editionForm['id']): ?><a class="text-link" href="?page=admin#edicoes">Cancelar</a><?php endif; ?></div>
            </form>
            <h3 class="admin-subheading">Edições existentes</h3>
            <div class="admin-list">
                <?php if (!$adminEditions): ?><p class="muted">Ainda não existem edições.</p><?php endif; ?>
                <?php foreach ($adminEditions as $item): ?><article class="admin-list-row"><div><h3><?= e($item['titulo']) ?></h3><p class="fine-print"><?= date('d.m.Y',strtotime($item['data_publicacao'])) ?></p></div><div class="admin-row-actions"><a class="text-link" href="?page=admin&amp;edit_edition=<?= (int)$item['id_edicao'] ?>#edicoes">Editar</a><form method="post" onsubmit="return confirm('Eliminar esta edição e todos os conteúdos associados?')"><?php token(); ?><input type="hidden" name="action" value="admin_delete_edition"><input type="hidden" name="id" value="<?= (int)$item['id_edicao'] ?>"><button class="text-button">Eliminar</button></form></div></article><?php endforeach; ?>
            </div>
        </section>

        <section class="admin-section admin-card" id="galeria">
            <p class="eyebrow">04 / CONTEÚDOS</p>
            <h2><?= $galleryForm['id']?'Editar conteúdo':'Adicionar à galeria' ?></h2>
            <?php if (!$adminEditions): ?><p class="muted">Cria primeiro uma edição para poderes acrescentar conteúdos à galeria.</p><?php else: ?>
            <form method="post" enctype="multipart/form-data" class="admin-form">
                <?php token(); ?><input type="hidden" name="action" value="admin_save_gallery"><input type="hidden" name="id" value="<?= (int)$galleryForm['id'] ?>">
                <label for="admin-gallery-edition">Edição</label><select id="admin-gallery-edition" name="edition_id" required><option value="">Escolhe uma edição</option><?php foreach ($adminEditions as $edition): ?><option value="<?= (int)$edition['id_edicao'] ?>" <?= (int)$galleryForm['edition_id']===(int)$edition['id_edicao']?'selected':'' ?>><?= e($edition['titulo']) ?></option><?php endforeach; ?></select>
                <label for="admin-gallery-title">Título</label><input id="admin-gallery-title" name="title" maxlength="180" required value="<?= e($galleryForm['title']) ?>">
                <label for="admin-gallery-description">Descrição</label><textarea id="admin-gallery-description" name="description" rows="3" maxlength="5000"><?= e($galleryForm['description']) ?></textarea>
                <label for="admin-gallery-kind">Tipo</label><select id="admin-gallery-kind" name="kind" required><?php foreach (['edicao'=>'Edição','foto'=>'Fotografia','video'=>'Vídeo'] as $key=>$label): ?><option value="<?= e($key) ?>" <?= $galleryForm['kind']===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select>
                <label for="admin-gallery-upload">Carregar ficheiro do computador</label><input id="admin-gallery-upload" type="file" name="media_upload" accept=".jpg,.jpeg,.png,.webp,.mp4,.webm,.pdf"><p class="fine-print">Fotografia: JPG, PNG ou WebP · Vídeo: MP4 ou WebM · Edição: PDF · Máximo 5 MB.</p><label for="admin-gallery-file">Ou endereço do ficheiro (URL)</label><input id="admin-gallery-file" type="url" name="file" maxlength="500" placeholder="https://…" value="<?= e(preg_match('~^https?://~i', (string)$galleryForm['file']) ? $galleryForm['file'] : '') ?>"><p class="fine-print">Escolhe um ficheiro do computador, uma ligação direta HTTP/HTTPS ou um URL de vídeo do YouTube.</p>
                <div class="admin-form-actions"><button class="button"><?= $galleryForm['id']?'Guardar conteúdo':'Adicionar conteúdo' ?> <span>↗</span></button><?php if ($galleryForm['id']): ?><a class="text-link" href="?page=admin#galeria">Cancelar</a><?php endif; ?></div>
            </form><?php endif; ?>
            <h3 class="admin-subheading">Conteúdos existentes</h3>
            <div class="admin-list">
                <?php if (!$adminGallery): ?><p class="muted">Ainda não existem conteúdos na galeria.</p><?php endif; ?>
                <?php foreach ($adminGallery as $item): ?><article class="admin-list-row"><div><span class="admin-tag"><?= e($item['tipo']) ?></span><h3><?= e($item['titulo']) ?></h3><p class="fine-print"><?= e($item['edition_title']) ?></p></div><div class="admin-row-actions"><a class="text-link" href="?page=admin&amp;edit_gallery=<?= (int)$item['id_galeria'] ?>#galeria">Editar</a><form method="post" onsubmit="return confirm('Eliminar este conteúdo da galeria?')"><?php token(); ?><input type="hidden" name="action" value="admin_delete_gallery"><input type="hidden" name="id" value="<?= (int)$item['id_galeria'] ?>"><button class="text-button">Eliminar</button></form></div></article><?php endforeach; ?>
            </div>
        </section>

        <section class="admin-section admin-card" id="contas">
            <p class="eyebrow">05 / ACESSOS</p><h2>Contas e permissões</h2>
            <p class="muted">Atribui permissões de moderação ou administração. A conta de cada pessoa mantém o perfil Aluno/Professor escolhido no registo.</p>
            <div class="admin-list">
                <?php foreach ($adminUsers as $account): ?>
                <article class="admin-user-row"><div><h3><?= e($account['nome']) ?></h3><p class="fine-print"><?= e($account['email']) ?> · <?= e($account['nome_perfil']) ?></p></div>
                    <form method="post" class="permission-form">
                        <?php token(); ?><input type="hidden" name="action" value="admin_update_user"><input type="hidden" name="user_id" value="<?= (int)$account['id_utilizador'] ?>">
                        <label class="admin-check"><input type="checkbox" name="moderador" value="1" <?= (bool)$account['moderador']?'checked':'' ?>><span>Moderador</span></label>
                        <?php if ((int)$account['id_utilizador']===(int)$user['id']): ?><input type="hidden" name="administrador" value="1"><label class="admin-check"><input type="checkbox" checked disabled><span>Administrador (a tua conta)</span></label><?php else: ?><label class="admin-check"><input type="checkbox" name="administrador" value="1" <?= (bool)$account['administrador']?'checked':'' ?>><span>Administrador</span></label><?php endif; ?>
                        <button class="small-admin-button">Guardar</button>
                    </form>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</section>
