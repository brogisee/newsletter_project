<?php
declare(strict_types=1);

// Sessão: guarda o estado do utilizador entre pedidos.
ini_set('session.use_strict_mode', '1');

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);

session_start();

header('X-Content-Type-Options: nosniff');

header('Referrer-Policy: same-origin');

header('Cache-Control: no-store');

// Protege o HTML ao apresentar texto vindo da base de dados ou dos formulários.
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Redireciona o navegador para outra página do site.
function go(string $page): never {
    header('Location: ?page=' . $page);
    exit;
}

// Carrega a ligação à base de dados e as funções de autenticação e sugestões.
require __DIR__ . '/database.php';

require __DIR__ . '/auth.php';

require __DIR__ . '/suggestions.php';

require __DIR__ . '/admin.php';

// Gera um código que permite verificar se o formulário foi enviado a partir desta sessão.
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

// Escolhe a página a partir do parâmetro page no endereço.
$page = $_GET['page'] ?? 'home';

if (!in_array($page, ['home','register','welcome','login','dashboard','gallery','article','profile','suggest','sent','moderation','attachment','admin','privacy'], true)) {
    http_response_code(404);
    $page = 'missing';
}

$error = '';
$name = '';
$email = '';
$role = '1';

// Trata os dados enviados pelos formulários de registo, entrada e sugestões.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Pedido inválido. Atualiza a página e tenta novamente.');
    }

    $action = $_POST['action'] ?? '';

    if (in_array($action, ['admin_save_news','admin_delete_news','admin_save_edition','admin_delete_edition','admin_save_gallery','admin_delete_gallery','admin_update_user'], true)) {

        if (empty($_SESSION['user'])) go('login');

        $adminId = (int)$_SESSION['user']['id'];
        if (!isAdministrator($adminId)) {
            http_response_code(403);
            exit('Não tens permissão para administrar o site.');
        }

        try {
            $_SESSION['admin_notice'] = handleAdminAction(db(), $adminId, (string)$action, $_POST, $_FILES);
            go('admin');
        } catch (InvalidArgumentException $ex) {
            $error = $ex->getMessage();
        } catch (PDOException $ex) {
            $error = 'Não foi possível guardar a alteração. Verifica os dados e a ligação à base de dados.';
        } catch (RuntimeException $ex) {
            $error = 'Não foi possível guardar o ficheiro. Confirma as permissões da pasta uploads.';
        }

        $page = 'admin';

    }

    if (in_array($action, ['suggest','moderate'], true)) {

        if (empty($_SESSION['user'])) go('login');

        try {

            if ($action === 'suggest') {

                submitSuggestion(db(), (int)$_SESSION['user']['id'], $_POST, $_FILES['attachment'] ?? null);

                $_SESSION['suggestion_sent'] = true;
                go('sent');

            }

            if (!isModerator((int)$_SESSION['user']['id'])) {
                http_response_code(403);
                exit('Não tens permissão para moderar sugestões.');
            }

            moderateSuggestion(db(), (int)$_SESSION['user']['id'], (int)($_POST['id'] ?? 0), (string)($_POST['decision'] ?? ''));

            $_SESSION['moderation_notice'] = 'A decisão foi guardada.';
            go('moderation');

        } catch (InvalidArgumentException $ex) {
            $error = $ex->getMessage();
        }
        catch (PDOException $ex) {
            $error = 'Não foi possível guardar a sugestão. Verifica a ligação e executa a atualização da base de dados indicada no README.';
        }
        catch (RuntimeException $ex) {
            $error = 'Não foi possível guardar o ficheiro. Tenta novamente ou envia a sugestão sem anexo.';
        }

        $page = $action === 'suggest' ? 'suggest' : 'moderation';

    }

    if ($action === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        go('home');
    }

    if ($action === 'register' || $action === 'login') {

        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        $name = trim((string)($_POST['name'] ?? ''));
        $role = (string)($_POST['role'] ?? '1');

        try {

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
                $error = 'Introduz um endereço de email válido.';
            }
            elseif ($action === 'register') {

                if (strlen($name) < 2 || strlen($name) > 100 || !in_array($role, ['1','2'], true) || strlen($password) < 8 || strlen($password) > 72) {
                    $error = 'Preenche o nome e escolhe uma palavra-passe entre 8 e 72 caracteres.';
                }
                else {

                    registerUser(db(), (int)$role, $name, $email, $password);

                    $_SESSION['welcome_name'] = $name;
                    go('welcome');

                }

            } else {

                $attempts = $_SESSION['login_attempts'] ?? [];

                $attempts = array_values(array_filter($attempts, fn($t) => $t > time()-300));

                if (count($attempts) >= 10) {
                    $error = 'Demasiadas tentativas. Aguarda cinco minutos e tenta novamente.';
                }
                else {

                    $user = authenticateUser(db(), $email, $password);

                    if ($user) {

                        session_regenerate_id(true);
                        $_SESSION['user'] = ['id'=>$user['id'],'full_name'=>$user['full_name'],'email'=>$user['email'],'role_id'=>$user['role_id'],'role_name'=>$user['role_name']];
                        unset($_SESSION['login_attempts']);
                        go('dashboard');

                    }

                    $attempts[] = time();
                    $_SESSION['login_attempts'] = $attempts;
                    $error = 'O email ou a palavra-passe estão incorretos.';

                }

            }

        } catch (InvalidArgumentException $ex) {
            $error = $ex->getMessage();
        }
        catch (PDOException $ex) {
            $error = $ex->getCode() === '23000' ? 'Já existe uma conta com este email. Inicia sessão.' : 'Não foi possível ligar à base de dados. Abre teste-ligacao.php para verificar a configuração.';
        }

    }

}

// Recupera o utilizador da sessão e protege as páginas reservadas.
$user = $_SESSION['user'] ?? null;

if (in_array($page,['dashboard','gallery','article','profile','suggest','sent','moderation','attachment','admin'],true) && !$user) go('login');

$administrator = $user ? isAdministrator((int)$user['id']) : false;

$moderator = $user ? isModerator((int)$user['id']) : false;

if ($page === 'moderation' && !$moderator) {
    http_response_code(403);
    $page = 'forbidden';
}

if ($page === 'admin' && !$administrator) {
    http_response_code(403);
    $page = 'forbidden';
}

if ($page === 'sent' && empty($_SESSION['suggestion_sent'])) go('suggest');

if ($page === 'attachment') serveAttachment(db(), (int)($_GET['id'] ?? 0), (int)$user['id'], $moderator);

$titles = ['home'=>'A tua comunidade, mais perto.','register'=>'Criar conta','login'=>'Iniciar sessão','welcome'=>'Bem-vindo à comunidade','dashboard'=>'As tuas notícias','gallery'=>'Galeria da newsletter','article'=>'Notícia','profile'=>'O meu perfil','suggest'=>'A tua voz','sent'=>'Sugestão enviada','moderation'=>'Moderação de sugestões','admin'=>'Painel de administração','privacy'=>'Política de Privacidade'];

// Insere o código de segurança num campo oculto do formulário.
function token(): void {
    echo '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">';
}
?>
<!doctype html>
<html lang="pt-PT">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <meta name="description" content="IscaNews — notícias, oportunidades e momentos da comunidade ISCA.">
        <title><?= e($titles[$page] ?? 'Página não encontrada') ?> · IscaNews</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <!-- Cabeçalho e ligações de navegação. -->
        <header class="header"><a class="brand" href="?page=home">Isca<span>News</span><i></i></a>
            <nav aria-label="Navegação principal">
                <?php if ($user): ?>
                <a href="?page=dashboard" <?= $page==='dashboard'?'aria-current="page"':'' ?>>Notícias</a><a href="?page=gallery" <?= $page==='gallery'?'aria-current="page"':'' ?>>Galeria</a><a href="?page=suggest" <?= $page==='suggest'?'aria-current="page"':'' ?>>A tua voz</a>
                <?php if ($moderator): ?>
                <a href="?page=moderation">Moderação</a>
                <?php endif; ?>
                <?php if ($administrator): ?>
                <a href="?page=admin" <?= $page==='admin'?'aria-current="page"':'' ?>>Administração</a>
                <?php endif; ?>
                <a href="?page=profile">Perfil</a>
                <form method="post">
                    <?php token(); ?>
                    <input type="hidden" name="action" value="logout">
                    <button class="nav-button">Sair ↗</button>
                </form>
                <?php else: ?>
                <a href="?page=home#sobre">Sobre a IscaNews</a><a href="?page=login">Iniciar sessão <span aria-hidden="true">↗</span></a>
                <?php endif; ?>
            </nav>
        </header>
        <main>
            <?php if ($page === 'home'): ?>
            <!-- Página inicial: apresentação do projeto. -->
            <section class="hero">
                <div class="hero-copy">
                    <p class="eyebrow"><span></span> A NEWSLETTER DA COMUNIDADE ISCA</p>
                    <h1>A tua comunidade,<br>mais <em>perto.</em></h1>
                    <p class="intro">Notícias, oportunidades e momentos que nos ligam.<br>Um espaço para alunos e professores, feito à tua medida.</p>
                    <div class="actions"><a class="button" href="?page=register">Criar conta <span>↗</span></a><a class="button secondary" href="?page=login">Já tenho conta</a></div>
                    <p class="small-note">Da vida académica às próximas oportunidades.</p>
                </div>
                <div class="cover" aria-label="Ilustração da newsletter">
                    <div class="cover-top"><span>ISCA / COMUNIDADE</span><span>01 — OUT. 2026</span></div>
                    <div class="cover-title">Há muito<br>a <i>partilhar.</i></div>
                    <div class="cover-art">
                        <div class="orb"></div>
                        <div class="arch"></div>
                        <div class="stripe"></div>
                        <span class="asterisk">✳</span></div>
                    <div class="cover-bottom"><span>A tua próxima descoberta<br>começa aqui.</span><span>↗</span></div>
                </div>
            </section>
            <section id="sobre" class="discover">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow">UM ESPAÇO, VÁRIAS PERSPETIVAS</p>
                        <h2>O que encontras por aqui</h2>
                    </div>
                    <p>O que interessa à comunidade.<br>O que faz parte do teu dia.</p>
                </div>
                <div class="feature-grid">
                    <article class="feature"><span class="feature-icon">↗</span>
                        <p class="eyebrow">01 / ALUNOS</p>
                        <h3>O teu próximo passo.</h3>
                        <p>Bolsas, estágios, avaliações e vida académica. A informação que te ajuda a seguir em frente.</p>
                    </article>
                    <article class="feature"><span class="feature-icon">✳</span>
                        <p class="eyebrow">02 / PROFESSORES</p>
                        <h3>Conhecimento em movimento.</h3>
                        <p>Formação, avisos internos e investigação. Novas oportunidades para ensinar e descobrir.</p>
                    </article>
                    <article class="feature yellow"><span class="feature-icon">▧</span>
                        <p class="eyebrow">03 / GALERIA</p>
                        <h3>Momentos que ficam.</h3>
                        <p>Edições anteriores, fotografias e vídeos. A memória da nossa comunidade num só lugar.</p>
                    </article>
                </div>
            </section>
            <?php elseif ($page === 'register' || $page === 'login'): $register = $page === 'register'; ?>
            <!-- Registo e início de sessão: os campos variam conforme a página. -->
            <section class="auth-layout">
                <aside class="auth-aside">
                    <p class="eyebrow">ISCA / FAZ PARTE</p>
                    <h1><?= $register?'A comunidade<br>começa <em>contigo.</em>':'Bom ter-te<br>de <em>volta.</em>' ?></h1>
                    <p><?= $register?'As notícias certas. As oportunidades certas.<br>Tudo num espaço que também é teu.':'Entra e descobre o que há de novo<br>na tua comunidade.' ?></p>
                    <span class="aside-art" aria-hidden="true">✳</span>
                    <p class="aside-bottom">ALUNOS + PROFESSORES + IDEIAS</p>
                </aside>
                <div class="auth-form">
                    <p class="eyebrow"><?= $register?'01 / REGISTO':'02 / A TUA CONTA' ?></p>
                    <h2><?= $register?'Criar conta':'Iniciar sessão' ?></h2>
                    <p class="muted"><?= $register?'Regista-te para receberes as novidades da IscaNews.':'Usa os dados com que te registaste.' ?></p>
                    <?php if ($error): ?>
                    <div class="error" role="alert"><?= e($error) ?></div>
                    <?php endif; ?>
                    <form method="post">
                        <?php token(); ?>
                        <input type="hidden" name="action" value="<?= $register?'register':'login' ?>">
                        <?php if ($register): ?>
                        <label for="name">Nome completo</label>
                        <input id="name" name="name" autocomplete="name" placeholder="Ex.: Ana Silva" required maxlength="100" value="<?= e($name) ?>">
                        <?php endif; ?>
                        <label for="email">Email institucional</label>
                        <input id="email" type="email" name="email" autocomplete="email" placeholder="O teu email institucional" required maxlength="150" value="<?= e($email) ?>">
                        <?php if ($register): ?>
                        <fieldset>
                            <legend>Sou</legend>
                            <div class="role-options">
                                <label>
                                    <input type="radio" name="role" value="1" <?= $role==='1'?'checked':'' ?>>
                                    <span>Aluno</span></label>
                                <label>
                                    <input type="radio" name="role" value="2" <?= $role==='2'?'checked':'' ?>>
                                    <span>Professor</span></label>
                            </div>
                        </fieldset>
                        <?php endif; ?>
                        <label for="password">Palavra-passe</label>
                        <input id="password" type="password" name="password" autocomplete="<?= $register?'new-password':'current-password' ?>" <?= $register?'minlength="8" maxlength="72"':'' ?> placeholder="<?= $register?'Pelo menos 8 caracteres':'A tua palavra-passe' ?>" required>
                        <button class="button full"><?= $register?'Registar':'Entrar' ?> <span>↗</span></button>
                    </form>
                    <?php if ($register): ?>
                    <p class="fine-print privacy-form-note">Ao criares uma conta, consulta a <a href="?page=privacy">Política de Privacidade</a>.</p>
                    <?php endif; ?>
                    <p class="form-bottom"><?= $register?'Já tens conta? <a href="?page=login">Inicia sessão</a>':'Ainda não tens conta? <a href="?page=register">Cria a tua conta</a>' ?></p>
                    <p class="fine-print">O conteúdo é apresentado de acordo com o perfil escolhido.</p>
                </div>
            </section>
            <?php elseif ($page === 'welcome'): ?>
            <section class="welcome"><span class="success-mark">✓</span>
                <p class="eyebrow">JÁ FAZES PARTE</p>
                <h1>Bem-vindo(a),<br><em><?= e($_SESSION['welcome_name'] ?? 'à IscaNews') ?>!</em></h1>
                <p>A tua conta foi criada com sucesso.<br>Inicia sessão com o teu email e a tua palavra-passe<br>para descobrires as novidades da comunidade.</p>
                <a class="button" href="?page=login">Ir para iniciar sessão <span>↗</span></a></section>
            <?php elseif ($page === 'dashboard'): ?>
            <!-- Área de notícias: conteúdos escolhidos conforme o perfil. -->
            <section class="page-content">
                <p class="eyebrow">A TUA COMUNIDADE, AO TEU RITMO</p>
                <div class="section-heading">
                    <div>
                        <h1>Olá, <?= e($user['full_name']) ?><span class="badge"><?= e($user['role_name']) ?></span></h1>
                        <p class="muted">As novidades certas para <?= (int)$user['role_id']===1?'o teu percurso académico.':'quem ensina e investiga.' ?></p>
                    </div>
                    <span class="issue-label">ISCA / NOTÍCIAS</span></div>
                <div class="news-grid">
                    <?php
                    try {
                        $q = db()->prepare('SELECT '.newsColumns().' FROM noticia n JOIN noti_perf a ON a.id_noticia=n.id_noticia WHERE a.id_perfil=? ORDER BY n.data_publicacao DESC');
                        $q->execute([$user['role_id']]);
                        $news=$q->fetchAll();
                        if (!$news) echo '<p class="muted">Ainda não existem notícias para o teu perfil.</p>';
                        foreach ($news as $n):
                    ?>
                    <article class="news-card">
                        <?php if (!empty($n['image'])): ?><img class="news-card-image" src="<?= e($n['image']) ?>" alt="Imagem da notícia: <?= e($n['title']) ?>" loading="lazy"><?php endif; ?>
                        <div class="card-meta"><span><?= e($n['category']) ?></span>
                            <time><?= date('d.m.Y',strtotime($n['published_at'])) ?></time>
                        </div>
                        <h2><?= e($n['title']) ?></h2>
                        <p><?= e($n['summary']) ?></p>
                        <a href="?page=article&amp;id=<?= (int)$n['id'] ?>">Ler notícia <span>↗</span></a></article>
                    <?php
                    endforeach;
                    } catch (PDOException $ex) {
                    echo '<p class="error">Não foi possível carregar as notícias. Verifica a ligação à base de dados.</p>';
                    }
                    ?>
                    <article class="news-card yellow">
                        <div class="card-meta"><span>A NOSSA MEMÓRIA</span><span>▧</span></div>
                        <h2>Há momentos<br>que merecem ficar.</h2>
                        <p>Explora as edições e os registos da comunidade.</p>
                        <a href="?page=gallery">Abrir galeria <span>↗</span></a></article>
                </div>
                <p class="fine-print">Projeto académico · Notícias de demonstração. Confirma informações nos canais oficiais.</p>
            </section>
            <?php elseif ($page === 'gallery'): ?>
            <section class="page-content">
                <p class="eyebrow">EDIÇÕES, ENCONTROS E MEMÓRIAS</p>
                <div class="section-heading">
                    <div>
                        <h1>A nossa <em>galeria.</em></h1>
                        <p class="muted">Um olhar sobre o que vivemos e partilhamos.</p>
                    </div>
                    <a class="button voice-button" href="?page=suggest">A tua voz <span>↗</span></a></div>
                <nav class="filters" aria-label="Filtrar galeria">
                    <?php
                    $filter = $_GET['filter'] ?? 'all';
                    foreach (['all'=>'Tudo','edicao'=>'Publicações','foto'=>'Fotografias','video'=>'Vídeos'] as $k=>$v):
                    ?>
                    <a class="<?= $filter===$k?'selected':'' ?>" href="?page=gallery&amp;filter=<?= $k ?>"><?= $v ?></a>
                    <?php endforeach; ?>
                </nav>
                <div class="gallery-grid">
                    <?php
                    try {
                        $q = db()->prepare('SELECT g.id_galeria AS id,g.titulo AS title,g.tipo AS kind,g.descricao AS description,g.ficheiro AS media_url,e.titulo AS edition FROM galeria g JOIN edicao e ON e.id_edicao=g.id_edicao WHERE (? = ? OR g.tipo=?) ORDER BY e.data_publicacao DESC,g.id_galeria');
                        $q->execute([$filter,'all',$filter]);
                        $items=$q->fetchAll();
                        foreach ($items as $item):
                            $mediaPath = (string)($item['media_url'] ?? '');
                            $localMedia = (bool)preg_match('~^uploads/gallery/[a-f0-9]{32}\.(?:jpg|png|webp|mp4|webm|pdf)$~i', $mediaPath);
                            $remoteMedia = filter_var($mediaPath, FILTER_VALIDATE_URL) && preg_match('~^https?://~i', $mediaPath);
                            $galleryMediaAllowed = $localMedia || $remoteMedia;
                            $youtubeVideoId = '';
                            if ($item['kind'] === 'video' && $remoteMedia) {
                                $parts = parse_url($mediaPath);
                                $host = strtolower((string)($parts['host'] ?? ''));
                                $path = (string)($parts['path'] ?? '');
                                $candidate = '';
                                if (in_array($host, ['youtube.com','www.youtube.com','m.youtube.com','youtu.be','www.youtu.be','youtube-nocookie.com','www.youtube-nocookie.com'], true)) {
                                    if (in_array($host, ['youtu.be','www.youtu.be'], true)) {
                                        $candidate = trim($path, '/');
                                    } elseif ($path === '/watch') {
                                        parse_str((string)($parts['query'] ?? ''), $query);
                                        $candidate = (string)($query['v'] ?? '');
                                    } elseif (preg_match('~^/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})(?:/|$)~', $path, $matches)) {
                                        $candidate = $matches[1];
                                    }
                                    if (preg_match('~^[A-Za-z0-9_-]{11}$~', $candidate)) $youtubeVideoId = $candidate;
                                }
                            }
                    ?>
                    <details class="gallery-item">
                        <summary>
                            <div class="gallery-art <?= e($item['kind']) ?>"><?php if ($item['kind']==='foto' && $galleryMediaAllowed): ?><img class="gallery-thumb" src="<?= e($mediaPath) ?>" alt="" loading="lazy"><?php elseif ($item['kind']==='video' && $youtubeVideoId !== ''): ?><img class="gallery-thumb gallery-youtube-thumb" src="https://i.ytimg.com/vi/<?= e($youtubeVideoId) ?>/hqdefault.jpg" alt="" loading="lazy"><span class="gallery-play-icon">▷</span><i>COMUNIDADE / ISCA</i><?php elseif ($item['kind']==='video' && $galleryMediaAllowed): ?><video class="gallery-video-thumb" src="<?= e($mediaPath) ?>" muted playsinline preload="metadata" aria-hidden="true"></video><span class="gallery-play-icon">▷</span><i>COMUNIDADE / ISCA</i><?php else: ?><span><?= $item['kind']==='video'?'▷':($item['kind']==='foto'?'◉':'IscaNews') ?></span><i><?= $item['kind']==='edicao'?'EDIÇÃO / 2026':'COMUNIDADE / ISCA' ?></i><?php endif; ?></div>
                            <div class="gallery-caption">
                                <div><small><?= e($item['edition']) ?></small>
                                    <h3><?= e($item['title']) ?></h3>
                                </div>
                                <span>+</span></div>
                        </summary>
                        <div class="gallery-description">
                            <p><?= e($item['description']) ?></p>
                            <?php if ($galleryMediaAllowed): ?>
                            <?php if ($item['kind']==='foto'): ?>
                            <img src="<?= e($mediaPath) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
                            <?php elseif ($item['kind']==='video'): ?>
                            <?php if ($youtubeVideoId !== ''): ?>
                            <div class="gallery-video-embed"><iframe src="https://www.youtube-nocookie.com/embed/<?= e($youtubeVideoId) ?>" title="<?= e($item['title']) ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div>
                            <?php else: ?>
                            <video controls preload="none" src="<?= e($mediaPath) ?>"></video>
                            <?php endif; ?>
                            <?php else: ?>
                            <a href="<?= e($mediaPath) ?>" target="_blank" rel="noopener noreferrer">Abrir edição ↗</a>
                            <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </details>
                    <?php
                    endforeach;
                    if (!$items) echo '<p>Ainda não existem conteúdos nesta categoria.</p>';
                    } catch (PDOException $ex) {
                    echo '<p class="error">Não foi possível carregar a galeria. Verifica a ligação à base de dados.</p>';
                    }
                    ?>
                </div>
                <p class="fine-print">Conteúdos de demonstração · Adiciona os teus próprios registos e ficheiros à base de dados.</p>
            </section>
            <?php if ($page === 'gallery') require __DIR__ . '/community-gallery.php'; ?>
            <?php elseif ($page === 'admin'): ?>
            <?php require __DIR__ . '/admin-page.php'; ?>
            <?php elseif ($page === 'suggest' || $page === 'sent' || $page === 'moderation'): ?>
            <?php require __DIR__ . '/suggestion-pages.php'; ?>
            <?php elseif ($page === 'article'): ?>
            <?php
            try {
                $q=db()->prepare('SELECT '.newsColumns().' FROM noticia n JOIN noti_perf a ON a.id_noticia=n.id_noticia WHERE n.id_noticia=? AND a.id_perfil=?');
                $q->execute([(int)($_GET['id']??0),$user['role_id']]);
                $article=$q->fetch();
            } catch (PDOException $ex) {
                $article=false;
            }
            ?>
            <article class="article"><a class="back" href="?page=dashboard">← Voltar às notícias</a>
                <?php if ($article): ?>
                <p class="eyebrow"><?= e($article['category']) ?> / <?= date('d.m.Y',strtotime($article['published_at'])) ?></p>
                <h1><?= e($article['title']) ?></h1>
                <p class="intro"><?= e($article['summary']) ?></p>
                <?php if (!empty($article['image'])): ?><img class="article-image" src="<?= e($article['image']) ?>" alt="Imagem da notícia: <?= e($article['title']) ?>"><?php endif; ?>
                <div class="article-body"><?= nl2br(e($article['body'])) ?></div>
                <?php if (!empty($article['source_url'])): ?><p class="news-source">Fonte original: <a href="<?= e($article['source_url']) ?>" target="_blank" rel="noopener noreferrer">consultar a notícia da Universidade de Aveiro ↗</a></p><?php endif; ?>
                <?php else: http_response_code(404); ?>
                <h1>Notícia indisponível</h1>
                <p>Esta notícia não existe ou não está disponível para o teu perfil.</p>
                <?php endif; ?>
            </article>
            <?php elseif ($page === 'privacy'): ?>
            <section class="article privacy-page">
                <a class="back" href="?page=home">← Voltar ao início</a>
                <p class="eyebrow">ISCA / INFORMAÇÃO</p>
                <h1>Política de <em>Privacidade.</em></h1>
                <p class="muted">Informação sobre os dados utilizados pelo protótipo IscaNews.</p>
                <p class="privacy-draft">Versão académica do protótipo; descreve as funcionalidades atualmente implementadas no IscaNews.</p>
                <div class="article-body privacy-content">
                    <section>
                        <h2>A nossa política</h2>
                        <p>A nossa política de privacidade aborda a autenticação na plataforma e os dados eventualmente enviados através do formulário “A tua voz”. Esta página explica como esses dados são utilizados e pode ser consultada através da ligação “Política de Privacidade” no rodapé.</p>
                        <p>O contacto oficial do projeto deve ser confirmado antes de qualquer utilização pública.</p>
                        <p>Esta política explica os dados pessoais tratados pelas funcionalidades atuais do site. O protótipo não tem formulário de contacto nem subscrição de newsletter por email. Se nos contactares pelo endereço acima, usamos o teu nome, endereço de email e mensagem para responder. Não vendemos os teus dados pessoais; só os partilhamos nos casos descritos nesta política ou quando a lei o exige.</p>
                    </section>
                    <section>
                        <h2>Que dados são utilizados?</h2>
                        <ul>
                            <li>Ao criar uma conta: nome, endereço de email, perfil (Aluno ou Professor) e palavra-passe, guardada sob a forma de hash.</li>
                            <li>Ao enviar uma sugestão: tipo, título, descrição e, se escolhido, um ficheiro anexo. Também são guardados dados necessários à autoria e moderação, como o estado e as datas.</li>
                        </ul>
                    </section>
                    <section>
                        <h2>Para que são utilizados?</h2>
                        <p>Os dados da conta são usados para iniciar sessão e apresentar conteúdos adequados ao perfil. Os dados das sugestões são usados para as receber, analisar e moderar. Se uma sugestão for aceite, o seu conteúdo e o nome do autor podem ser apresentados na galeria.</p>
                    </section>
                    <section>
                        <h2>Subscrições e cookies</h2>
                        <p>O site usa um cookie técnico de sessão para manter a autenticação. Nesta versão, não existe subscrição de newsletter por email.</p>
                    </section>
                </div>
            </section>            <?php elseif ($page === 'profile'): ?>
            <section class="article">
                <p class="eyebrow">A TUA CONTA</p>
                <h1>O meu perfil</h1>
                <dl>
                    <dt>Nome completo</dt>
                    <dd><?= e($user['full_name']) ?></dd>
                    <dt>Email institucional</dt>
                    <dd><?= e($user['email']) ?></dd>
                    <dt>Perfil</dt>
                    <dd><?= e($user['role_name']) ?></dd>
                </dl>
                <a class="button" href="?page=dashboard">Voltar às notícias ↗</a></section>
            <?php elseif ($page === 'forbidden'): ?>
            <section class="welcome">
                <h1>Acesso reservado</h1>
                <p>Esta área está disponível apenas para contas autorizadas.</p>
                <a class="button" href="?page=gallery">Voltar à galeria</a></section>
            <?php else: ?>
            <section class="welcome">
                <h1>Página não encontrada</h1>
                <a href="?page=home">Voltar ao início</a></section>
            <?php endif; ?>
        </main>
        <footer><a class="brand" href="?page=home">Isca<span>News</span><i></i></a>
            <p>A comunidade informa. A comunidade aproxima.</p>
            <div class="footer-meta"><a href="?page=privacy">Política de Privacidade</a><small>Projeto académico · <?= date('Y') ?></small></div></footer>
        <script>
            document.querySelectorAll('.gallery-video-thumb').forEach((video) => {
                const revealFrame = () => video.classList.add('is-ready');
                const seekToPreview = () => {
                    if (!Number.isFinite(video.duration) || video.duration <= 0) return;
                    const previewTime = Math.min(1, video.duration / 2);
                    if (previewTime <= 0) return;
                    video.addEventListener('seeked', revealFrame, { once: true });
                    try {
                        video.currentTime = previewTime;
                    } catch (_) {
                        // Keep the designed play-card artwork if this browser cannot seek the video.
                    }
                };
                video.addEventListener('loadedmetadata', seekToPreview, { once: true });
                video.addEventListener('error', () => { video.style.display = 'none'; });
                if (video.readyState >= 1) seekToPreview();
            });
            document.querySelectorAll('.gallery-youtube-thumb').forEach((image) => {
                const showThumbnail = () => image.classList.add('is-ready');
                image.addEventListener('load', showThumbnail, { once: true });
                image.addEventListener('error', () => { image.style.display = 'none'; }, { once: true });
                if (image.complete && image.naturalWidth > 0) showThumbnail();
                else if (image.complete) image.style.display = 'none';
            });
        </script>    </body>
</html>
