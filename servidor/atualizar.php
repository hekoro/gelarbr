<?php
// Atualiza o app GelarBR a partir do GitHub (hekoro/gelarbr, branch main).
// Só copia arquivos desta lista fixa; não mexe em gelar-dados (usuários, contratos, fotos).
// Abrir <endereço do app>/atualizar.php aplica a última versão publicada no GitHub.
// Quem pode disparar: administrador logado no app, ou quem enviar o cabeçalho X-Gelar-Deploy com a chave
// cujo SHA-256 (hex) está em gelar-dados/deploy-chave.sha256 (arquivo opcional, fora da pasta pública).
require __DIR__ . '/auth.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$liberado = false;
$hashChave = trim((string)@file_get_contents(GL_DADOS . '/deploy-chave.sha256'));
$enviada = (string)($_SERVER['HTTP_X_GELAR_DEPLOY'] ?? '');
if (preg_match('/^[a-f0-9]{64}$/', $hashChave) && $enviada !== '' && hash_equals($hashChave, hash('sha256', $enviada))) $liberado = true;
if (!$liberado) { $eu = gl_user(); if ($eu && empty($eu['troca']) && ($eu['perfil'] ?? '') === 'admin') $liberado = true; }
if (!$liberado) { http_response_code(403); echo json_encode(['ok' => false, 'erro' => 'Entre no app como administrador e abra este endereço de novo.'], JSON_UNESCAPED_UNICODE); exit; }
const GL_REPO = 'https://raw.githubusercontent.com/hekoro/gelarbr/main/';
$ARQ = [
  'index.html'                   => ['app-base.html', 'app-cache.html'],
  'servidor/index.php'           => ['index.php', 'index-novo.php'],
  'servidor/auth.php'            => ['auth.php'],
  'servidor/login.php'           => ['login.php'],
  'servidor/usuarios.php'        => ['usuarios.php'],
  'servidor/migrar-portal.php'   => ['migrar-portal.php'],
  'servidor/api-contratos.php'   => ['api-contratos.php', 'api-novo.php'],
  'servidor/api-recibos.php'     => ['api-recibos.php'],
  'servidor/diag.php'            => ['diag.php'],
  'servidor/gelar-extra.js'      => ['gelar-extra.js'],
  'servidor/gelar-diag.js'       => ['gelar-diag.js'],
];
$dir = __DIR__;
$tmpDir = GL_DADOS . '/deploy-tmp';
if (!is_dir($tmpDir)) @mkdir($tmpDir, 0700, true);
$trava = $tmpDir . '/atualizar.lock';
if (is_file($trava) && time() - filemtime($trava) < 15) { http_response_code(429); echo json_encode(['ok' => false, 'erro' => 'Aguarde alguns segundos.']); exit; }
@touch($trava);
function gl_baixar($url) {
  $url .= (strpos($url, '?') === false ? '?' : '&') . 't=' . time();
  if (function_exists('curl_init')) {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 25, CURLOPT_USERAGENT => 'gelarbr-atualizar', CURLOPT_HTTPHEADER => ['Cache-Control: no-cache']]);
    $b = curl_exec($c); $code = curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c);
    return ($code === 200 && is_string($b)) ? $b : null;
  }
  $b = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 25, 'header' => "User-Agent: gelarbr-atualizar\r\n"]]));
  return is_string($b) ? $b : null;
}
// baixa tudo primeiro; só grava se todos vierem certos
$novos = []; $erros = [];
foreach ($ARQ as $src => $dst) {
  $b = gl_baixar(GL_REPO . $src);
  if ($b === null || strlen($b) < 50) { $erros[] = $src . ': não baixou'; continue; }
  if (substr($src, -4) === '.php' && strpos($b, '<?php') !== 0) { $erros[] = $src . ': conteúdo inválido'; continue; }
  if (substr($src, -5) === '.html' && stripos($b, '</html>') === false) { $erros[] = $src . ': conteúdo inválido'; continue; }
  $novos[$src] = $b;
}
if ($erros) { http_response_code(502); echo json_encode(['ok' => false, 'erro' => 'Nada foi alterado.', 'detalhes' => $erros], JSON_UNESCAPED_UNICODE); exit; }
$bk = '/home2/rafa3703/gelar-dados/deploy-backup/' . date('Ymd-His');
$res = [];
foreach ($ARQ as $src => $dsts) {
  foreach ($dsts as $d) {
    $p = $dir . '/' . $d; $antes = is_file($p) ? md5_file($p) : '';
    if ($antes === md5($novos[$src])) { $res[$d] = 'igual'; continue; }
    if ($antes) { @mkdir($bk, 0700, true); @copy($p, $bk . '/' . $d); }
    $tmp = $tmpDir . '/' . $d . '.tmp-' . getmypid();
    if (file_put_contents($tmp, $novos[$src]) === false || !@chmod($tmp, 0644) || !rename($tmp, $p)) { @unlink($tmp); $res[$d] = 'ERRO ao gravar'; continue; }
    $res[$d] = 'atualizado';
  }
}
if (is_file($dir . '/em-teste.flag')) { @rename($dir . '/em-teste.flag', $dir . '/em-teste.flag.antes-' . date('Ymd')); $res['em-teste.flag'] = 'desligado'; }
if (function_exists('opcache_reset')) @opcache_reset();
echo json_encode(['ok' => true, 'arquivos' => $res, 'quando' => date('c')], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
