<?php
// Autenticação do app GelarBR — usuários e sessões ficam fora da pasta pública
const GL_DADOS = '/home2/rafa3703/gelar-dados';
function gl_start() {
  if (session_status() === PHP_SESSION_ACTIVE) return;
  $d = GL_DADOS . '/sessoes';
  if (!is_dir($d)) @mkdir($d, 0700, true);
  if (is_dir($d) && is_writable($d)) session_save_path($d);
  ini_set('session.gc_maxlifetime', '2592000');
  ini_set('session.use_strict_mode', '1');
  session_name('GELARSESS');
  // Cookie vale para a pasta onde o app está: /gelar/ em connectcards.com.br, / no domínio da Gelar
  $pasta = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/') . '/';
  session_set_cookie_params(['lifetime' => 2592000, 'path' => $pasta, 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
  session_start();
}
function gl_users() {
  $j = json_decode(@file_get_contents(GL_DADOS . '/usuarios.json'), true);
  return is_array($j) ? $j : [];
}
function gl_salvar_users($u) {
  file_put_contents(GL_DADOS . '/usuarios.json', json_encode($u, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}
function gl_hash($pw) {
  $salt = random_bytes(16); $it = 120000;
  return 'pbkdf2$sha256$' . $it . '$' . bin2hex($salt) . '$' . hash_pbkdf2('sha256', $pw, $salt, $it, 0);
}
function gl_check($pw, $stored) {
  $p = explode('$', (string)$stored);
  // Senha trazida do portal Connect (scrypt N=16384 r=8 p=1, mesmo formato do Node). Vira PBKDF2 no 1º login.
  if (count($p) === 3 && $p[0] === 'scrypt') {
    if (strlen($p[1]) !== 32 || !preg_match('/^[a-f0-9]{64}$/', $p[2]) || !function_exists('sodium_crypto_pwhash_scryptsalsa208sha256')) return false;
    try { $h = bin2hex(sodium_crypto_pwhash_scryptsalsa208sha256(32, (string)$pw, $p[1], 524288, 33554432)); } catch (Throwable $e) { return false; }
    return hash_equals($p[2], $h);
  }
  if (count($p) !== 5 || $p[0] !== 'pbkdf2') return false;
  $h = hash_pbkdf2($p[1], $pw, hex2bin($p[3]), (int)$p[2], 0);
  return hash_equals($p[4], $h);
}
function gl_user_local() {
  gl_start();
  $u = (string)($_SESSION['u'] ?? '');
  if ($u === '') return null;
  $all = gl_users();
  if (!isset($all[$u])) return null;
  if ((int)($_SESSION['sv'] ?? 0) !== (int)($all[$u]['sv'] ?? 0)) return null;
  return ['usuario' => $u, 'nome' => $all[$u]['nome'], 'perfil' => $all[$u]['perfil'], 'troca' => !empty($all[$u]['troca'])];
}
// Login único: só usuários do próprio GelarBR (sem acesso pelo portal Connect).
// Perfis: executor = Operação · vendas = Administrativo · admin = Administrador
const GL_PERFIS = ['executor' => 'Operação', 'vendas' => 'Administrativo', 'admin' => 'Administrador'];
function gl_user() { return gl_user_local(); }
function gl_json($d, $code = 200) {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  echo json_encode($d, JSON_UNESCAPED_UNICODE);
  exit;
}
