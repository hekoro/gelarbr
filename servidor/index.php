<?php
// Página do app GelarBR — só entrega o app para usuário logado
require __DIR__ . '/auth.php';
$u = gl_user();
$tec = isset($_GET['tecnico']);
if (!$u) { header('Location: login.php' . ($tec ? '?next=tecnico' : '')); exit; }
if (!empty($u['troca'])) { header('Location: login.php?troca=1' . ($tec ? '&next=tecnico' : '')); exit; }
// App vem do GitHub (hekoro/gelarbr, main/index.html), com cache de 120 s em app-cache.html.
// Só grava o cache se a resposta vier inteira; senão usa o cache anterior e, por último, app-base.html.
$cache = __DIR__ . '/app-cache.html';
$base = __DIR__ . '/app-base.html';
if (!is_file($cache) || time() - filemtime($cache) > 120) {
  $novo = null;
  if (function_exists('curl_init')) {
    $c = curl_init('https://raw.githubusercontent.com/hekoro/gelarbr/main/index.html?t=' . time());
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 8, CURLOPT_USERAGENT => 'gelarbr-app']);
    $b = curl_exec($c); $code = curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c);
    if ($code === 200 && is_string($b)) $novo = $b;
  }
  if ($novo !== null && strpos($novo, 'GelarBR') !== false && stripos($novo, '</body>') !== false) @file_put_contents($cache, $novo, LOCK_EX);
  else @touch($cache);
}
header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store');
$html = is_file($cache) ? (string)file_get_contents($cache) : '';
if (strpos($html, '</body>') === false && is_file($base)) $html = (string)file_get_contents($base);
if ($html === '') { http_response_code(503); echo 'App GelarBR temporariamente indisponivel.'; exit; }
// Lavagem: precos padronizados (9/12 mil = 250; 18/24/30 mil = 350; acima = 450; cassete = 490)
$html = preg_replace('/const lavBase\s*=\s*btu\s*=>[^;]*;/', 'const lavBase = (btu, tipo) => /cassete/i.test(tipo || "") ? 490 : ((+btu > 0 && +btu <= 12000) ? 250 : ((+btu > 12000 && +btu <= 30000) ? 350 : (+btu > 30000 ? 450 : 0)));', $html, 1);
$html = str_replace('lavBase(a.btu)', 'lavBase(a.btu, a.tipo)', $html);
$html = preg_replace('/Padr[^<]{0,12}R\$ 250 até 12 mil BTU[^<]*/u', 'Padrão: R$ 250 (9 e 12 mil BTU) · R$ 350 (18, 24 e 30 mil; 18 e 24 já com transporte, sem deslocamento) · R$ 450 (acima de 30 mil, piso-teto) · Cassete R$ 490. Todos podem ser alterados.', $html, 1);
$api = 'api-novo.php';
if ($api !== 'api-contratos.php') $html = str_replace('api-contratos.php', $api, $html);
$ver = @filemtime(__DIR__ . '/gelar-extra.js') ?: 1;
$boot = '<script>window.GELAR_USER=' . json_encode(['usuario' => $u['usuario'], 'nome' => $u['nome'], 'perfil' => $u['perfil']], JSON_UNESCAPED_UNICODE) . ';</script><script src="gelar-extra.js?v=' . $ver . '"></script>';
$pos = strripos($html, '</body>');
echo ($pos === false) ? $html . $boot : substr($html, 0, $pos) . $boot . substr($html, $pos);
