<?php if ($filter === 'all'): ?>
<!-- Apresenta as sugestões aceites na secção A tua voz. -->
<section class="community-gallery">
    <div class="section-heading">
        <div>
            <p class="eyebrow">DA COMUNIDADE PARA A COMUNIDADE</p>
            <h2>A tua voz</h2>
        </div>
        <a class="attachment-link" href="?page=suggest">Partilhar uma ideia ↗</a></div>
    <div class="gallery-grid">
        <?php
        try {
            $q=db()->query("SELECT ".suggestionColumns().",u.nome AS full_name FROM sugestao s JOIN utilizador u ON u.id_utilizador=s.id_autor WHERE s.estado='aceite' ORDER BY s.data_moderacao DESC,s.id_sugestao DESC");
            $accepted=$q->fetchAll();
            foreach ($accepted as $s):
        ?>
        <details class="gallery-item">
            <summary>
                <div class="gallery-art community-art"><span><?= $s['kind']==='tema'?'✳':'↗' ?></span><i><?= $s['kind']==='tema'?'TEMA DA COMUNIDADE':'NOTÍCIA DA COMUNIDADE' ?></i></div>
                <div class="gallery-caption">
                    <div><small>Por <?= e($s['full_name']) ?></small>
                        <h3><?= e($s['title']) ?></h3>
                    </div>
                    <span>+</span></div>
            </summary>
            <div class="gallery-description">
                <p><?= nl2br(e($s['description'])) ?></p>
                <?php if ($s['attachment_path']): ?>
                <a href="?page=attachment&amp;id=<?= (int)$s['id'] ?>">Descarregar anexo ↓</a>
                <?php endif; ?>
            </div>
        </details>
        <?php
        endforeach;
        if (!$accepted):
        ?>
        <p class="muted">Ainda não há propostas publicadas. A próxima ideia pode ser tua.</p>
        <?php
        endif;
        } catch (PDOException $ex) {
        ?>
        <p class="error">Não foi possível carregar as propostas. Verifica a ligação e a atualização da base de dados.</p>
        <?php } ?>
    </div>
</section>
<?php endif; ?>
