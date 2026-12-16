<?php
require __DIR__ . '/auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $in = json_decode(file_get_contents('php://input', false, null, 0, 20000) ?: '{}', true);
  if (!is_array($in)) $in = [];
  $acao = $in['acao'] ?? '';
  gl_start();
  if ($acao === 'sair') { $_SESSION = []; session_destroy(); gl_json(['ok' => true]); }
  if ($acao === 'login') {
    $f = GL_DADOS . '/tentativas.json';
    $t = json_decode(@file_get_contents($f), true); if (!is_array($t)) $t = [];
    $agora = time();
    foreach ($t as $k => $v) { $t[$k] = array_values(array_filter($v, function($x) use ($agora) { return $x > $agora - 900; })); if (!$t[$k]) unset($t[$k]); }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0';
    if (count($t[$ip] ?? []) >= 10) gl_json(['ok' => false, 'erro' => 'Muitas tentativas. Aguarde 15 minutos.'], 429);
    $un = strtolower(trim((string)($in['u'] ?? '')));
    $all = gl_users();
    if ($un !== '' && isset($all[$un]) && gl_check((string)($in['p'] ?? ''), $all[$un]['senha'])) {
      session_regenerate_id(true); $_SESSION['u'] = $un; $_SESSION['sv'] = (int)($all[$un]['sv'] ?? 0);
      gl_json(['ok' => true, 'troca' => !empty($all[$un]['troca']), 'perfil' => $all[$un]['perfil']]);
    }
    $t[$ip][] = $agora; @file_put_contents($f, json_encode($t), LOCK_EX);
    gl_json(['ok' => false, 'erro' => 'Usuário ou senha incorretos.'], 401);
  }
  if ($acao === 'trocar') {
    $u = gl_user(); if (!$u) gl_json(['ok' => false, 'erro' => 'Entre novamente.'], 401);
    $all = gl_users(); $nova = (string)($in['nova'] ?? ''); $us = $u['usuario'];
    if (!gl_check((string)($in['atual'] ?? ''), $all[$us]['senha'])) gl_json(['ok' => false, 'erro' => 'Senha atual incorreta.'], 400);
    if (strlen($nova) < 8) gl_json(['ok' => false, 'erro' => 'A nova senha precisa ter pelo menos 8 caracteres.'], 400);
    if (gl_check($nova, $all[$us]['senha'])) gl_json(['ok' => false, 'erro' => 'Escolha uma senha diferente da atual.'], 400);
    $all[$us]['senha'] = gl_hash($nova); $all[$us]['troca'] = false; gl_salvar_users($all);
    gl_json(['ok' => true]);
  }
  gl_json(['ok' => false, 'erro' => 'Ação inválida.'], 400);
}
$u = gl_user();
$next = (($_GET['next'] ?? '') === 'tecnico') ? 'tecnico' : '';
$troca = ($u && (!empty($u['troca']) || isset($_GET['troca']))) ? 1 : 0;
$home = is_file(__DIR__ . '/em-teste.flag') ? 'index-novo.php' : './';
if ($u && !$troca) { header('Location: ' . $home . ($next === 'tecnico' ? '?tecnico' : '')); exit; }
header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store');
$page = <<<'HTML'
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>GelarBR - Entrar</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#eef2f6;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:#14233a}
.card{width:100%;max-width:380px;margin:16px;background:#fff;border-radius:14px;padding:26px 22px;box-shadow:0 8px 28px rgba(20,35,58,.14)}
h1{margin:0;font-size:1.5rem;color:#0f2a4a}.sub{margin:2px 0 18px;color:#5b6b80;font-size:.9rem}
label{display:block;font-size:.85rem;font-weight:600;margin:12px 0 4px}
input{width:100%;padding:12px;border:1px solid #c5cfdb;border-radius:9px;font-size:1rem}
input:focus{outline:2px solid #1f6feb;border-color:#1f6feb}
button{width:100%;margin-top:18px;padding:13px;border:0;border-radius:9px;background:#0f2a4a;color:#fff;font-size:1rem;font-weight:700;cursor:pointer}
#msg{min-height:1.2em;margin:12px 0 0;font-size:.9rem;color:#b3261e}.note{font-size:.88rem;color:#44546a;margin:0 0 4px}
</style></head><body><main class="card"><h1>GelarBR</h1><p class="sub">Solução em Climatização</p>
<form id="fLogin"><label for="u">Usuário</label><input id="u" name="username" autocomplete="username" autocapitalize="none" autocorrect="off" required>
<label for="p">Senha</label><input id="p" name="password" type="password" autocomplete="current-password" required><button type="submit">Entrar</button></form>
<div class="portal-sso" style="margin-top:14px;padding-top:14px;border-top:1px solid #e3e8ef;text-align:center;font:14px system-ui,sans-serif">
  <div style="color:#5d6475;margin-bottom:8px">Tem acesso ao portal Connect Cards?</div>
  <a href="https://connectcards.com.br/" style="display:block;padding:11px;border-radius:8px;border:1.5px solid #263248;color:#263248;font-weight:700;text-decoration:none">Entrar com o login do portal</a>
  <div style="color:#8a90a0;font-size:12px;margin-top:8px">Mesmo usuário e senha do portal. Depois de entrar, abra o módulo Orçamento Gelar.</div>
</div>
<form id="fTroca" hidden><p class="note">Defina uma nova senha pessoal (mínimo 8 caracteres) para continuar.</p>
<label for="a">Senha atual</label><input id="a" type="password" autocomplete="current-password">
<label for="n1">Nova senha</label><input id="n1" type="password" autocomplete="new-password">
<label for="n2">Repita a nova senha</label><input id="n2" type="password" autocomplete="new-password"><button type="submit">Salvar nova senha</button></form>
<p id="msg"></p></main>
<script>
window.GL_ST=__ST__;
function $(i){return document.getElementById(i);}
function msg(t,ok){var m=$('msg');m.textContent=t;m.style.color=ok?'#1d7a4c':'#b3261e';}
function post(b){return fetch('login.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(b),credentials:'same-origin'}).then(function(r){return r.json().catch(function(){return {ok:false,erro:'Resposta inválida do servidor.'};});});}
function destino(){return GL_ST.home+(GL_ST.next==='tecnico'?'?tecnico':'');}
function mostrarTroca(){$('fLogin').hidden=true;$('fTroca').hidden=false;$('n1').focus();}
if(GL_ST.troca)mostrarTroca();
$('fLogin').addEventListener('submit',function(e){e.preventDefault();msg('');post({acao:'login',u:$('u').value,p:$('p').value}).then(function(j){if(!j.ok){msg(j.erro||'Não foi possível entrar.');return;}if(j.troca){$('a').value=$('p').value;mostrarTroca();msg('Primeiro acesso: crie sua senha para continuar.',true);}else location.href=destino();});});
$('fTroca').addEventListener('submit',function(e){e.preventDefault();msg('');if($('n1').value!==$('n2').value){msg('As senhas novas não conferem.');return;}post({acao:'trocar',atual:$('a').value,nova:$('n1').value}).then(function(j){if(!j.ok){msg(j.erro||'Não foi possível trocar a senha.');return;}location.href=destino();});});
</script></body></html>
HTML;
echo str_replace('__ST__', json_encode(['troca' => $troca, 'next' => $next, 'home' => $home]), $page);
