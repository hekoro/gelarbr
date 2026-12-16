<?php
// API de contratos da Gelar BR — exige login; dados fora da pasta pública
// Administrador e Administrativo salvam contratos; só Administrador exclui; Operação só registra a visita
require __DIR__ . '/auth.php';
header('Cache-Control: no-store');
$u = gl_user();
if (!$u || !empty($u['troca'])) gl_json(['ok' => false, 'erro' => 'Sessão expirada. Entre novamente.', 'login' => true], 401);
$perfil = $u['perfil'];
$pasta_fotos = GL_DADOS . '/fotos';
if (isset($_GET['foto'])) {
  $n = basename((string)$_GET['foto']); $p = $pasta_fotos . '/' . $n;
  if (!preg_match('/^[a-f0-9]{16}\.jpg$/', $n) || !is_file($p)) { http_response_code(404); exit; }
  header('Content-Type: image/jpeg'); header('Cache-Control: private, max-age=31536000'); readfile($p); exit;
}
header('Content-Type: application/json; charset=utf-8');
$f = GL_DADOS . '/contratos.json';
$raw = file_get_contents('php://input', false, null, 0, 2000000);
$in = json_decode($raw ?: '{}', true); if (!is_array($in)) $in = [];
$acao = $in['acao'] ?? 'listar';
$pode_visita = in_array($perfil, ['admin', 'executor'], true);
function gl_filtrar($db, $perfil) {
  if ($perfil !== 'executor') return $db;
  foreach ($db as $i => $c) { unset($db[$i]['valor'], $db[$i]['doc']); }
  return array_values($db);
}
if ($acao === 'foto') {
  if (!$pode_visita) gl_json(['ok' => false, 'erro' => 'Sem permissão para enviar fotos.'], 403);
  $b = base64_decode(preg_replace('#^data:image/\w+;base64,#', '', (string)($in['data'] ?? '')), true);
  if (!$b || strlen($b) > 4000000 || substr($b, 0, 3) !== "\xFF\xD8\xFF") gl_json(['ok' => false, 'erro' => 'Foto inválida'], 400);
  if (!is_dir($pasta_fotos)) @mkdir($pasta_fotos, 0700, true);
  $n = bin2hex(random_bytes(8)) . '.jpg';
  if (file_put_contents($pasta_fotos . '/' . $n, $b) === false) gl_json(['ok' => false, 'erro' => 'Não consegui salvar a foto'], 500);
  gl_json(['ok' => true, 'foto' => $n]);
}
if (!is_dir(dirname($f))) @mkdir(dirname($f), 0700, true);
$fp = fopen($f, 'c+'); if (!$fp) gl_json(['ok' => false, 'erro' => 'Sem acesso ao arquivo'], 500);
flock($fp, LOCK_EX);
$db = json_decode(stream_get_contents($fp) ?: '[]', true); if (!is_array($db)) $db = [];
$mudou = false;
if ($acao === 'salvar') {
  $c = $in['contrato'] ?? null;
  if (!is_array($c) || trim($c['nome'] ?? '') === '') { flock($fp, LOCK_UN); gl_json(['ok' => false, 'erro' => 'Contrato sem nome'], 400); }
  if ($perfil === 'admin' || $perfil === 'vendas') {
    if (empty($c['id'])) $c['id'] = bin2hex(random_bytes(6));
    $c['atualizado'] = date('c'); $achou = false;
    foreach ($db as $i => $x) { if (($x['id'] ?? '') === $c['id']) { $db[$i] = $c; $achou = true; } }
    if (!$achou) $db[] = $c;
    $mudou = true;
  } elseif ($perfil === 'executor') {
    $idx = null;
    foreach ($db as $i => $x) { if (($x['id'] ?? '') === ($c['id'] ?? '#')) $idx = $i; }
    if ($idx === null) { flock($fp, LOCK_UN); gl_json(['ok' => false, 'erro' => 'Contrato não encontrado.'], 404); }
    $novo = $db[$idx];
    if (isset($c['visita']) && is_array($c['visita']) && strlen(json_encode($c['visita'])) < 600000) $novo['visita'] = $c['visita'];
    foreach (($novo['unids'] ?? []) as $ui => $un) {
      foreach (($un['aps'] ?? []) as $ai => $ap) {
        $ia = $c['unids'][$ui]['aps'][$ai] ?? null; if (!is_array($ia)) continue;
        if (array_key_exists('psi', $ia)) $novo['unids'][$ui]['aps'][$ai]['psi'] = mb_substr((string)$ia['psi'], 0, 20);
        foreach (['amb', 'marca', 'modelo', 'btu', 'gas'] as $k) { if (array_key_exists($k, $ia)) $novo['unids'][$ui]['aps'][$ai][$k] = mb_substr(trim(strip_tags((string)$ia[$k])), 0, 80); }
        foreach (['fotoAp', 'fotoAmb', 'fotoEtq'] as $k) {
          if (!empty($ia[$k]) && preg_match('/^[a-f0-9]{16}\.jpg$/', (string)$ia[$k])) $novo['unids'][$ui]['aps'][$ai][$k] = $ia[$k];
        }
      }
    }
    $novo['atualizado'] = date('c'); $db[$idx] = $novo; $mudou = true;
  } else {
    flock($fp, LOCK_UN); gl_json(['ok' => false, 'erro' => 'Seu perfil não pode salvar contratos.'], 403);
  }
} elseif ($acao === 'excluir') {
  if ($perfil !== 'admin') { flock($fp, LOCK_UN); gl_json(['ok' => false, 'erro' => 'Só administrador exclui contrato.'], 403); }
  $id = (string)($in['id'] ?? ''); $db = array_values(array_filter($db, function($x) use ($id) { return ($x['id'] ?? '') !== $id; })); $mudou = true;
}
if ($mudou) {
  @copy($f, dirname($f) . '/contratos-backup-' . date('Ymd') . '.json');
  ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($db, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)); fflush($fp);
}
flock($fp, LOCK_UN); fclose($fp);
echo json_encode(['ok' => true, 'contratos' => gl_filtrar($db, $perfil)], JSON_UNESCAPED_UNICODE);
