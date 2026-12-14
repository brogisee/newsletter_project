<?php if ($page === 'suggest'): ?>
<!-- Formulário para enviar uma nova proposta. -->
<section class="suggestion-form article"><a class="back" href="?page=gallery">← Voltar à galeria</a>
    <p class="eyebrow">A COMUNIDADE TAMBÉM SE FAZ CONTIGO</p>
    <h1>A tua <em>voz.</em></h1>
    <p class="muted">Sugere um tema ou partilha uma notícia. A equipa de moderação irá analisar a tua proposta antes da publicação.</p>
    <p class="fine-print privacy-form-note">Ao enviares uma sugestão, o conteúdo e o teu nome poderão ser publicados se for aceite. <a href="?page=privacy">Lê a Política de Privacidade</a>.</p>
    <?php if ($error): ?>
    <div class="error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <?php token(); ?>
        <input type="hidden" name="action" value="suggest">
        <input type="hidden" name="MAX_FILE_SIZE" value="5242880">
        <fieldset>
            <legend>Tipo</legend>
            <div class="role-options">
                <label>
                    <input type="radio" name="kind" value="tema" <?= ($_POST['kind'] ?? 'tema')==='tema'?'checked':'' ?> required>
                    <span>Tema</span></label>
                <label>
                    <input type="radio" name="kind" value="noticia" <?= ($_POST['kind'] ?? '')==='noticia'?'checked':'' ?>>
                    <span>Notícia</span></label>
            </div>
        </fieldset>
        <label for="title">Título</label>
        <input id="title" name="title" minlength="3" maxlength="180" placeholder="Dá um título à tua ideia" value="<?= e($_POST['title'] ?? '') ?>" required>
        <label for="description">Descrição</label>
        <textarea id="description" name="description" rows="6" minlength="10" maxlength="5000" placeholder="Explica a tua proposta…" required><?= e($_POST['description'] ?? '') ?></textarea>
        <label for="attachment">Ficheiro (opcional)</label>
        <input id="attachment" type="file" name="attachment" accept="image/jpeg,image/png,application/pdf" aria-describedby="attachment-help">
        <p id="attachment-help" class="fine-print">JPG, PNG ou PDF · Até 5 MB. Partilha apenas ficheiros que tens autorização para publicar.
            <?php if ($error): ?>
            Se tinhas escolhido um anexo, volta a selecioná-lo.
            <?php endif; ?>
        </p>
        <div class="suggestion-actions"><a class="back" href="?page=gallery">Cancelar</a>
            <button class="button voice-button">Enviar sugestão <span>↗</span></button>
        </div>
    </form>
</section>
<?php elseif ($page === 'sent'): ?>
<section class="welcome"><span class="success-mark">✓</span>
    <p class="eyebrow">A TUA VOZ CONTA</p>
    <h1>Obrigado pela<br><em>sugestão!</em></h1>
    <p>A tua proposta foi recebida e aguarda análise.<br>Se for aceite pela equipa de moderação,<br>ficará disponível na galeria da comunidade.</p>
    <a class="button" href="?page=gallery">Voltar à galeria <span>↗</span></a></section>
<?php elseif ($page === 'moderation'): ?>
<!-- Lista de propostas pendentes para os moderadores. -->
<section class="page-content moderation">
    <p class="eyebrow">ESPAÇO DE MODERAÇÃO</p>
    <h1>Sugestões <em>pendentes.</em></h1>
    <p class="muted">Analisa as propostas da comunidade. As sugestões aceites ficam visíveis na galeria.</p>
    <?php if ($error): ?>
    <div class="error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['moderation_notice'])): ?>
    <p class="notice" role="status"><?= e($_SESSION['moderation_notice']) ?></p>
    <?php
    unset($_SESSION['moderation_notice']);
    endif;
    ?>
    <?php
    try {
        $q=db()->query("SELECT ".suggestionColumns().",u.nome AS full_name FROM sugestao s JOIN utilizador u ON u.id_utilizador=s.id_autor WHERE s.estado='pendente' ORDER BY s.data_envio,s.id_sugestao");
        $pending=$q->fetchAll();
        if (!$pending):
    ?>
    <div class="empty-state"><span class="success-mark">✓</span>
        <h2>Tudo em dia.</h2>
        <p>Não existem sugestões pendentes.</p>
    </div>
    <?php
    endif;
    foreach ($pending as $s):
    ?>
    <article class="moderation-card">
        <div class="card-meta"><span><?= $s['kind']==='tema'?'Tema':'Notícia' ?></span>
            <time><?= date('d.m.Y H:i',strtotime($s['created_at'])) ?></time>
        </div>
        <h2><?= e($s['title']) ?></h2>
        <p class="submitted-by">Enviada por <?= e($s['full_name']) ?></p>
        <p class="suggestion-description"><?= nl2br(e($s['description'])) ?></p>
        <?php if ($s['attachment_path']): ?>
        <a class="attachment-link" href="?page=attachment&amp;id=<?= (int)$s['id'] ?>">Descarregar anexo: ficheiro ↓</a>
        <?php endif; ?>
        <form method="post" class="moderation-actions">
            <?php token(); ?>
            <input type="hidden" name="action" value="moderate">
            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <button name="decision" value="accepted" class="accept-button">Aceitar ✓</button>
            <button name="decision" value="rejected" class="reject-button">Rejeitar ×</button>
        </form>
    </article>
    <?php
    endforeach;
    } catch (PDOException $ex) {
    ?>
    <p class="error">Não foi possível carregar as sugestões. Verifica a ligação e aplica a atualização da base de dados.</p>
    <?php } ?>
</section>
<?php endif; ?>
