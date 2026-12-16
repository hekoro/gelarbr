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
  session_set_cookie_params(['lifetime' => 2592000, 'path' => '/gelar/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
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
// ===== SSO do portal Connect Cards (login único) =====
// Aceita a sessão do portal (cookie uc_sessao, HMAC-SHA256, mesmo formato de connect-portal/app/src/sessao.mjs).
// Acesso: admin geral do portal ou quem tem o módulo "orcamento-gelar".
// Perfil no app: admin geral ou papel "admin" do módulo => admin; papel "acesso" => executor.
// Ajuste fino por login em gelar-dados/perfis-portal.json, ex.: {"mariaclara":"vendas"}
const GL_PORTAL_DADOS = '/home2/rafa3703/connect-portal/dados';
function gl_b64url($bin) { return rtrim(strtr(base64_encode($bin), '+/', '-_'), '='); }
function gl_portal_user() {
  $cfg = json_decode(@file_get_contents(GL_PORTAL_DADOS . '/portal-config.json'), true);
  if (!is_array($cfg) || empty($cfg['segredo'])) return null;
  $raw = (string)($_SERVER['HTTP_COOKIE'] ?? '');
  if (!preg_match_all('/(?:^|;\s*)uc_sessao=([^;]+)/', $raw, $m)) return null;
  $agora = (int)floor(microtime(true) * 1000);
  $desde = (isset($cfg['sessoes_desde']) && is_numeric($cfg['sessoes_desde'])) ? (float)$cfg['sessoes_desde'] : 0;
  $base = json_decode(@file_get_contents(GL_PORTAL_DADOS . '/usuarios.json'), true);
  $us = (is_array($base) && isset($base['usuarios']) && is_array($base['usuarios'])) ? $base['usuarios'] : [];
  $mapa = json_decode(@file_get_contents(GL_DADOS . '/perfis-portal.json'), true);
  foreach ($m[1] as $tok) {
    $p = explode('.', trim($tok));
    if (count($p) !== 2 || $p[0] === '' || $p[1] === '') continue;
    $esperado = gl_b64url(hash_hmac('sha256', $p[0], (string)$cfg['segredo'], true));
    if (!hash_equals($esperado, $p[1])) continue;
    $s = json_decode((string)base64_decode(strtr($p[0], '-_', '+/')), true);
    if (!is_array($s) || empty($s['id']) || !isset($s['exp']) || !($s['exp'] > $agora)) continue;
    if ($desde && ($s['exp'] - 12 * 3600 * 1000) < $desde) continue;
    $u = $us[$s['id']] ?? null;
    if (!$u) { foreach ($us as $x) { if (($x['id'] ?? '') === $s['id']) { $u = $x; break; } } }
    if (!is_array($u) || empty($u['ativo'])) continue;
    if ((int)($u['versao'] ?? 0) !== (int)($s['v'] ?? 0)) continue;
    $perfil = null;
    if (($u['papel'] ?? '') === 'admin') $perfil = 'admin';
    else {
      $pm = $u['modulos']['orcamento-gelar']['papel'] ?? null;
      if ($pm === 'admin') $perfil = 'admin'; elseif ($pm) $perfil = 'executor';
    }
    if (!$perfil) continue;
    $login = (string)($u['login'] ?? '');
    if (is_array($mapa) && isset($mapa[$login]) && in_array($mapa[$login], ['admin', 'vendas', 'executor'], true)) $perfil = $mapa[$login];
    return ['usuario' => 'portal:' . $login, 'nome' => (string)($u['nome'] ?? $login), 'perfil' => $perfil, 'troca' => false, 'portal' => true];
  }
  return null;
}
function gl_user() {
  $l = gl_user_local();
  return $l ?: gl_portal_user();
}
// ===== fim SSO =====
function gl_json($d, $code = 200) {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  echo json_encode($d, JSON_UNESCAPED_UNICODE);
  exit;
}
