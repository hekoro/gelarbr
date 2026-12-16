<?php
// Diagnósticos para o técnico (material da Gelar BR) — só para quem está logado
require __DIR__ . '/auth.php';
$u = gl_user();
if (!$u || !empty($u['troca'])) {
  http_response_code(401);
  header('Content-Type: application/json; charset=utf-8');
  echo '{"login":true}';
  exit;
}
$f = GL_DADOS . '/diag-dados.json';
if (!is_file($f)) {
  http_response_code(404);
  header('Content-Type: application/json; charset=utf-8');
  echo '{"erro":"sem dados"}';
  exit;
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, max-age=600');
readfile($f);
