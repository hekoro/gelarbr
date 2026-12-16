<?php
// API do histórico de recibos da Gelar BR — exige login (Administrativo ou Administrador).
// Situações: aguardando (pode apagar ou confirmar envio) -> enviado (só 2ª via ou cancelar) -> cancelado (fica no histórico).
// Recibo enviado nunca é alterado nem apagado. Recibo apagado vai para recibos-log.jsonl (registro do que saiu).
require __DIR__ . '/auth.php';
header('Cache-Control: no-store');
$u = gl_user();
if (!$u || !empty($u['troca'])) gl_json(['ok' => false, 'erro' => 'Sessão expirada. Entre novamente.', 'login' => true], 401);
if (!in_array($u['perfil'], ['admin', 'vendas'], true)) gl_json(['ok' => false, 'erro' => 'Seu perfil não tem acesso aos recibos.'], 403);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') gl_json(['ok' => false, 'erro' => 'Use POST.'], 405);
$in = json_decode(file_get_contents('php://input', false, null, 0, 100000) ?: '{}', true); if (!is_array($in)) $in = [];
$acao = (string)($in['acao'] ?? 'listar');
$quem = ['usuario' => $u['usuario'], 'nome' => $u['nome']];
$agora = date('c');
function gl_txt($v, $max) { return mb_substr(trim(strip_tags((string)$v)), 0, $max); }
function gl_log($reg) { @file_put_contents(GL_DADOS . '/recibos-log.jsonl', json_encode($reg, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX); }

$f = GL_DADOS . '/recibos.json';
$fp = fopen($f, 'c+'); if (!$fp) gl_json(['ok' => false, 'erro' => 'Sem acesso ao arquivo de recibos.'], 500);
flock($fp, LOCK_EX);
$db = json_decode(stream_get_contents($fp) ?: '{}', true);
if (!is_array($db) || !isset($db['recibos'])) $db = ['seq' => [], 'recibos' => []];
$achar = function($id) use (&$db) { foreach ($db['recibos'] as $i => $r) if (($r['id'] ?? '') === $id) return $i; return null; };
$falha = function($msg, $code = 400) use ($fp) { flock($fp, LOCK_UN); fclose($fp); gl_json(['ok' => false, 'erro' => $msg], $code); };
$mudou = false; $resp = [];

if ($acao === 'criar') {
  $d = is_array($in['recibo'] ?? null) ? $in['recibo'] : [];
  $nome = gl_txt($d['nome'] ?? '', 120);
  $valor = round((float)($d['valor'] ?? 0), 2);
  $data = (string)($d['data'] ?? '');
  if ($nome === '') $falha('Preencha o nome do cliente.');
  if (!($valor > 0) || $valor > 10000000) $falha('Valor inválido.');
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) $data = date('Y-m-d');
  // formas de pagamento (até 4): soma tem que bater com o valor recebido
  $pags = [];
  foreach ((is_array($d['pags'] ?? null) ? array_slice($d['pags'], 0, 4) : []) as $p) {
    if (!is_array($p)) continue;
    $fv = round((float)($p['valor'] ?? 0), 2); $ff = gl_txt($p['forma'] ?? '', 40);
    if ($ff === '' || !($fv > 0)) $falha('Confira as formas de pagamento.');
    $pags[] = ['forma' => $ff, 'valor' => $fv, 'parc' => max(1, min(24, (int)($p['parc'] ?? 1)))];
  }
  if (!$pags) $pags = [['forma' => gl_txt($d['pag'] ?? 'PIX', 40), 'valor' => $valor, 'parc' => 1]];
  if (abs(array_sum(array_column($pags, 'valor')) - $valor) > 0.011) $falha('A soma das formas de pagamento não bate com o valor recebido.');
  $ano = date('Y');
  $n = (int)($db['seq'][$ano] ?? 0) + 1; $db['seq'][$ano] = $n;
  $r = [
    'id' => bin2hex(random_bytes(6)), 'no' => 'R' . $ano . '-' . str_pad((string)$n, 4, '0', STR_PAD_LEFT),
    'nome' => $nome, 'docu' => gl_txt($d['docu'] ?? '', 30), 'tel' => gl_txt($d['tel'] ?? '', 30),
    'valor' => $valor, 'total' => max(0, round((float)($d['total'] ?? 0), 2)), 'data' => $data,
    'pag' => gl_txt($d['pag'] ?? '', 160), 'pags' => $pags, 'tipo' => gl_txt($d['tipo'] ?? '', 80), 'desc' => gl_txt($d['desc'] ?? '', 400),
    'end' => gl_txt($d['end'] ?? '', 200), 'cidade' => gl_txt($d['cidade'] ?? 'Jacareí/SP', 60),
    'sit' => 'aguardando', 'criadoEm' => $agora, 'criadoPor' => $quem,
  ];
  array_unshift($db['recibos'], $r); $mudou = true; $resp['recibo'] = $r;
} elseif ($acao === 'apagar') {
  $i = $achar((string)($in['id'] ?? '')); if ($i === null) $falha('Recibo não encontrado.', 404);
  if ($db['recibos'][$i]['sit'] !== 'aguardando') $falha('Recibo com envio confirmado não pode ser apagado. Use "Cancelar recibo".');
  gl_log(['acao' => 'apagado', 'em' => $agora, 'por' => $quem, 'recibo' => $db['recibos'][$i]]);
  array_splice($db['recibos'], $i, 1); $mudou = true;
} elseif ($acao === 'confirmar') {
  $i = $achar((string)($in['id'] ?? '')); if ($i === null) $falha('Recibo não encontrado.', 404);
  if ($db['recibos'][$i]['sit'] !== 'aguardando') $falha('Este recibo já teve o envio confirmado.');
  $db['recibos'][$i]['sit'] = 'enviado'; $db['recibos'][$i]['enviadoEm'] = $agora; $db['recibos'][$i]['enviadoPor'] = $quem; $mudou = true;
} elseif ($acao === 'cancelar') {
  $i = $achar((string)($in['id'] ?? '')); if ($i === null) $falha('Recibo não encontrado.', 404);
  if ($db['recibos'][$i]['sit'] !== 'enviado') $falha($db['recibos'][$i]['sit'] === 'cancelado' ? 'Este recibo já está cancelado.' : 'Recibo ainda não enviado: use "Apagar".');
  $motivo = gl_txt($in['motivo'] ?? '', 300); if (mb_strlen($motivo) < 5) $falha('Escreva o motivo do cancelamento.');
  $db['recibos'][$i]['sit'] = 'cancelado'; $db['recibos'][$i]['canceladoEm'] = $agora; $db['recibos'][$i]['canceladoPor'] = $quem;
  $db['recibos'][$i]['motivo'] = $motivo; $mudou = true;
} elseif ($acao !== 'listar') {
  $falha('Ação inválida.');
}
if ($mudou) {
  if (is_file($f) && filesize($f) > 0) @copy($f, GL_DADOS . '/recibos-backup-' . date('Ymd') . '.json');
  ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($db, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)); fflush($fp);
}
flock($fp, LOCK_UN); fclose($fp);
echo json_encode(['ok' => true, 'recibos' => $db['recibos']] + $resp, JSON_UNESCAPED_UNICODE);
