<?php
// GelarBR Orcamento: serve o app direto do GitHub (hekoro/gelarbr).
// Atualizar o app = enviar o index.html novo para o GitHub. Cache de 2 minutos.
$url   = 'https://raw.githubusercontent.com/hekoro/gelarbr/main/index.html';
$cache = __DIR__ . '/app-cache.html';
if (!is_file($cache) || time() - filemtime($cache) > 120) {
  $html = false;
  if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 15]);
    $html = curl_exec($ch);
    if (curl_getinfo($ch, CURLINFO_HTTP_CODE) != 200) $html = false;
    curl_close($ch);
  } else {
    $html = @file_get_contents($url);
  }
  if ($html && strpos($html, 'GelarBR') !== false) @file_put_contents($cache, $html);
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
if (is_file($cache)) readfile($cache);
else { http_response_code(503); echo 'App GelarBR temporariamente indisponivel. Tente de novo em 1 minuto.'; }
