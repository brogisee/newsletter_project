<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../auth.php';
require __DIR__ . '/../database.php';
require __DIR__ . '/../suggestions.php';

// Isolated in-memory database. Never inserts test users into the user's MySQL.
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$pdo->exec('PRAGMA foreign_keys=ON');
$pdo->exec('CREATE TABLE perfil (id_perfil INTEGER PRIMARY KEY, nome_perfil TEXT NOT NULL);');
$pdo->exec("INSERT INTO perfil VALUES (1,'Aluno'),(2,'Professor')");
$pdo->exec('CREATE TABLE utilizador (id_utilizador INTEGER PRIMARY KEY AUTOINCREMENT,id_perfil INTEGER REFERENCES perfil(id_perfil),nome TEXT,email TEXT UNIQUE,palavra_passe_hash TEXT,moderador INTEGER DEFAULT 0,administrador INTEGER DEFAULT 0)');
$pdo->exec("CREATE TABLE sugestao (id_sugestao INTEGER PRIMARY KEY AUTOINCREMENT,id_autor INTEGER REFERENCES utilizador(id_utilizador),id_moderator INTEGER REFERENCES utilizador(id_utilizador),tipo TEXT,titulo TEXT,descricao TEXT,anexo TEXT,estado TEXT DEFAULT 'pendente',data_envio TEXT DEFAULT CURRENT_TIMESTAMP,data_moderacao TEXT)");
function check(bool $ok, string $label): void { if (!$ok) throw new RuntimeException('FAIL: '.$label); echo 'PASS: '.$label.PHP_EOL; }
registerUser($pdo,1,'Ana Silva','ana@example.pt','UmaSenha123!');
$hash=$pdo->query('SELECT palavra_passe_hash FROM utilizador')->fetchColumn();
check($hash !== 'UmaSenha123!' && password_verify('UmaSenha123!',$hash),'password is hashed');
$user=authenticateUser($pdo,'ana@example.pt','UmaSenha123!');
check($user !== null && $user['role_name']==='Aluno' && !isset($user['password_hash']),'student login');
check(authenticateUser($pdo,'ana@example.pt','errada')===null,'wrong password rejected');
check(authenticateUser($pdo,"' OR 1=1 --",'UmaSenha123!')===null,'SQL injection rejected');
try { registerUser($pdo,1,'Ana','ana@example.pt','UmaSenha123!'); throw new RuntimeException('Duplicate email allowed'); } catch (PDOException $ex) { echo 'PASS: duplicate email rejected'.PHP_EOL; }
registerUser($pdo,2,'Rui','rui@example.pt','OutraSenha123!');
check(authenticateUser($pdo,'rui@example.pt','OutraSenha123!')['role_name']==='Professor','teacher login');
try { registerUser($pdo,99,'Sem perfil','invalid@example.pt','UmaSenha123!'); throw new RuntimeException('Invalid profile allowed'); } catch (InvalidArgumentException $ex) { echo 'PASS: invalid profile rejected'.PHP_EOL; }
submitSuggestion($pdo,1,['kind'=>'tema','title'=>'Mais estágios','description'=>'Novas oportunidades de estágios.'],null);
check($pdo->query('SELECT estado FROM sugestao')->fetchColumn()==='pendente','suggestion starts pending');
try { moderateSuggestion($pdo,2,1,'accepted'); throw new RuntimeException('Unauthorized moderation allowed'); } catch (InvalidArgumentException $ex) { echo 'PASS: teacher is not automatically a moderator'.PHP_EOL; }
$pdo->exec('UPDATE utilizador SET moderador=1 WHERE id_utilizador=2');
moderateSuggestion($pdo,2,1,'accepted');
check($pdo->query('SELECT estado FROM sugestao')->fetchColumn()==='aceite','moderation saves Portuguese status');
try { moderateSuggestion($pdo,2,1,'rejected'); throw new RuntimeException('Repeated moderation allowed'); } catch (InvalidArgumentException $ex) { echo 'PASS: repeated moderation rejected'.PHP_EOL; }
$suggestion=$pdo->query('SELECT '.suggestionColumns().' FROM sugestao s')->fetch();
check($suggestion['user_id']===1 && $suggestion['title']==='Mais estágios','Portuguese columns match gallery template');
