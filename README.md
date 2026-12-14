# IscaNews — Projeto de grupo

## Apresentação

O nosso projeto, IscaNews, tem como objetivo disponibilizar uma newsletter para a comunidade ISCA. O site apresenta notícias dirigidas a alunos e professores, uma galeria de conteúdos e um espaço para enviar sugestões.

Este documento reúne a organização do grupo, a estrutura do projeto e as instruções necessárias para executar e verificar o site.

## Elementos do grupo

- Elemento 1: [Nome e número de aluno]
- Elemento 2: [Nome e número de aluno]
- Elemento 3: [Nome e número de aluno]

### Proposta de distribuição de tarefas

A distribuição abaixo é uma proposta de organização. Os nomes e as tarefas devem ser ajustados de acordo com o contributo real de cada elemento.

| Elemento | Área | Tarefas previstas |
|---|---|---|
| Elemento 1 | Interface | Preparar o mockup, trabalhar o HTML e o CSS e ajustar as páginas a diferentes ecrãs. |
| Elemento 2 | Base de dados | Preparar o modelo ER, criar as tabelas e relações e organizar os dados no phpMyAdmin. |
| Elemento 3 | Funcionalidades PHP | Trabalhar o registo, o início de sessão, a ligação à base de dados e as sugestões e moderação. |

A revisão das páginas, os testes manuais e a preparação da apresentação são tarefas a realizar em conjunto.

## Tecnologias e ficheiros

O projeto utiliza HTML para a estrutura das páginas, CSS para a apresentação, PHP para processar os pedidos e MariaDB/MySQL para guardar os dados. O XAMPP disponibiliza o Apache e o servidor de base de dados; o phpMyAdmin permite gerir as tabelas.

| Ficheiro | Função |
|---|---|
| `index.php` | Apresentação das páginas e tratamento dos pedidos dos formulários. |
| `style.css` | Cores, tipos de letra, espaçamento e adaptação a diferentes ecrãs. |
| `database.php` | Ligação à base de dados e correspondência dos campos utilizados nas páginas. |
| `config.local.php` | Dados de configuração da ligação local. |
| `auth.php` | Criação de contas e verificação dos dados de início de sessão. |
| `suggestions.php` | Gravação, moderação e acesso aos anexos das sugestões. |
| `suggestion-pages.php` | Formulário de sugestões, confirmação e página de moderação. |
| `admin.php` | Verificação de permissões e operações de administração. |
| `admin-page.php` | Painel para gerir notícias, edições, galeria, sugestões e permissões. |
| `community-gallery.php` | Apresentação das sugestões aceites na galeria. |
| `teste-ligacao.php` | Verificação da ligação e das tabelas necessárias ao registo. |

## Base de dados

A base de dados `iscanews` utiliza sete tabelas: `perfil`, `utilizador`, `noticia`, `noti_perf`, `edicao`, `galeria` e `sugestao`.

- Cada utilizador está associado a um perfil: Aluno ou Professor.
- A tabela `noti_perf` associa as notícias aos perfis a que se destinam.
- Cada conteúdo da galeria pertence a uma edição.
- Cada sugestão está associada ao seu autor e, depois de analisada, ao moderador responsável.
- A conta pode ter permissões de moderador e de administrador, separadas do perfil Aluno/Professor.

## Executar o projeto

1. Se as sete tabelas já estiverem criadas, não é necessário importar mais scripts SQL. `database.sql` serve apenas para uma instalação nova numa base vazia. O script antigo em `migrations/002-suggestions.sql` pertence à versão em inglês: não deve ser executado nesta base.
2. Copiar os ficheiros deste projeto para `C:\xampp\htdocs\iscanews`.
3. Iniciar Apache e MySQL no XAMPP.
4. Abrir `http://localhost/iscanews/teste-ligacao.php`. Se aparecer Tudo pronto, selecionar Criar a primeira conta.
5. Preencher o nome, email, perfil e palavra-passe (8 a 72 caracteres). Após as boas-vindas, iniciar sessão com os mesmos dados.
6. No phpMyAdmin, abrir utilizador e selecionar Browse/Procurar. A conta deve aparecer e a palavra-passe deve estar representada por um hash, nunca pelo texto original.

`config.example.php` é um modelo sem credenciais. Copia-o para `config.local.php` e preenche o utilizador e a palavra-passe MySQL da tua instalação. O ficheiro `config.local.php` está excluído do Git e não deve ser publicado. Para alojamento real, usa HTTPS e um utilizador de base de dados dedicado.

Não se deve colocar código PHP no separador SQL do phpMyAdmin. O SQL cria as tabelas; o PHP fica em ficheiros na pasta htdocs e é executado pelo Apache.

## Conteúdos

A base criada está vazia, exceto os dois perfis. Depois do login, a ausência de notícias e fotografias é normal. As notícias podem ser adicionadas no painel de administração, associadas ao(s) perfil(is) em noti_perf, com uma imagem JPG, PNG ou WebP até 5 MB e uma ligação opcional para a fonte original. Ao adaptar notícias da UA, usa um resumo escrito por ti e mantém a ligação à publicação original. Para a galeria, cria primeiro uma edição e depois adiciona conteúdos no painel. Podes carregar fotografias JPG/PNG/WebP, vídeos MP4/WebM ou PDFs até 5 MB, ou indicar uma ligação HTTP(S); os ficheiros carregados ficam em uploads/gallery e a base de dados guarda o respetivo caminho.

Numa base já existente, executar uma vez o script `migrations/003-news-images.sql` no separador SQL do phpMyAdmin para acrescentar os campos de imagem e fonte à tabela `noticia`.

## Sugestões e moderação

Um utilizador autenticado pode enviar Tema ou Notícia, com título, descrição e anexo opcional JPG, PNG ou PDF até 5 MB. A sugestão é guardada como pendente. A aprovação publica-a na secção A tua voz da galeria, no filtro Tudo; a rejeição mantém-na privada. O autor e o moderador são referências separadas à tabela utilizador.

A permissão de moderação não é concedida por escolher o perfil Professor. Para autorizar uma conta que já existe, executar no separador SQL (substituindo o email):

```sql
UPDATE utilizador SET moderador = TRUE WHERE email = 'moderador@exemplo.pt';
```

## Painel de administração

O painel permite gerir notícias e os perfis a que se destinam, criar edições, adicionar conteúdos à galeria e alterar permissões de contas. Também apresenta as sugestões pendentes e liga à página de moderação, onde podem ser aceites ou rejeitadas. Um administrador também pode moderar sugestões.

Numa base de dados já existente, acrescentar a coluna de administrador uma única vez:

```sql
ALTER TABLE utilizador ADD administrador BOOLEAN NOT NULL DEFAULT FALSE;
```

Depois de criar a conta administrativa no site, atribuir-lhe a permissão no separador SQL:

```sql
UPDATE utilizador SET administrador = TRUE WHERE email = 'admin@exemplo.pt';
```

Para uma instalação nova, a coluna já faz parte de `database.sql`. O perfil escolhido no registo continua a controlar as notícias apresentadas; a permissão de administrador controla o acesso ao painel.

Os anexos de sugestões ficam em storage/attachments e são servidos apenas ao autor, aos moderadores ou, depois de aprovação, a utilizadores autenticados. As imagens de notícias ficam em uploads/news. O Apache deve respeitar os ficheiros .htaccess. Devem ser feitas cópias de segurança dos anexos, das imagens e da base de dados. Em php.ini, upload_max_filesize deve permitir 5M e post_max_size pelo menos 8M; reiniciar Apache após alterações.

## Desenvolvimento e verificação

O servidor PHP alternativo deve usar o router que protege os anexos:

```powershell
Set-Location 'C:\xampp\htdocs\iscanews'
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8081 -t . router.php
```

### Atalho local (Windows)

Para usar `http://iscanews.test:8081/` em vez de `http://127.0.0.1:8081/`, configura um nome local neste computador:

1. Abre o Bloco de Notas como administrador.
2. Em Ficheiro > Abrir, abre `C:\Windows\System32\drivers\etc\hosts` e escolhe **Todos os ficheiros**.
3. Acrescenta no fim do ficheiro a linha `127.0.0.1 iscanews.test` e guarda.
4. Inicia o servidor PHP com o comando acima e abre `http://iscanews.test:8081/`.

Mantém o terminal do servidor e o MySQL do XAMPP ligados. `iscanews.test` é um atalho apenas para este computador; não torna o site público. Também podes continuar a usar `http://127.0.0.1:8081/`.

Testes isolados, sem inserir dados na base MySQL:

```powershell
C:\xampp\php\php.exe tests/auth.php
```

Estes testes usam SQLite em memória para verificar registo, hashes, autenticação, perfis, emails duplicados, parâmetros SQL e moderação. Não substituem a verificação final na instalação MySQL do XAMPP.

O email é validado pelo formato; não há restrição de domínio institucional nem envio de emails. O perfil é escolhido pelo utilizador, conforme o mockup. A limitação de tentativas é por sessão. Recuperação de palavras-passe, aprovação institucional de perfis e proteção persistente contra tentativas devem ser implementadas antes de disponibilizar o projeto ao público.
