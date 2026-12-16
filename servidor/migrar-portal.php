<?php
// Migração única: traz para o GelarBR os usuários do portal Connect que abriam o módulo "Orçamento Gelar",
// com a MESMA senha (o hash scrypt do portal é copiado e vira PBKDF2 no primeiro login). Só administrador.
// Não altera nada no portal. Quem já existe no GelarBR fica como está.
require __DIR__ . '/auth.php';
$u = gl_user();
if (!$u || !empty($u['troca'])) { header('Location: login.php'); exit; }
if ($u['perfil'] !== 'admin') { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); echo 'Acesso restrito ao administrador.'; exit; }
const GL_PORTAL_USUARIOS = '/home2/rafa3703/connect-portal/dados/usuarios.json';
function gl_candidatos() {
  $base = json_decode(@file_get_contents(GL_PORTAL_USUARIOS), true);
  $lista = (is_array($base) && isset($base['usuarios']) && is_array($base['usuarios'])) ? $base['usuarios'] : [];
  $mapa = json_decode(@file_get_contents(GL_DADOS . '/perfis-portal.json'), true); if (!is_array($mapa)) $mapa = [];
  $locais = gl_users(); $nomesLocais = [];
  foreach ($locais as $k => $v) $nomesLocais[$k] = mb_strtolower(trim((string)($v['nome'] ?? '')));
  $out = [];
  foreach ($lista as $x) {
    if (!is_array($x) || empty($x['ativo'])) continue;
    $geral = ($x['papel'] ?? '') === 'admin';
    $pm = $x['modulos']['orcamento-gelar']['papel'] ?? null;
    if (!$geral && !$pm) continue;
    $login = strtolower(trim((string)($x['login'] ?? '')));
    $nome = trim(strip_tags((string)($x['nome'] ?? $login)));
    $perfil = ($geral || $pm === 'admin') ? 'admin' : 'vendas';
    if (isset($mapa[$login]) && in_array($mapa[$login], ['admin', 'vendas', 'executor'], true)) $perfil = $mapa[$login];
    $s = $x['senha'] ?? null;
    $senhaOk = is_array($s) && ($s['alg'] ?? '') === 'scrypt' && strlen((string)($s['salt'] ?? '')) === 32 && preg_match('/^[a-f0-9]{64}$/', (string)($s['hash'] ?? '')) && empty($x['precisaTrocar']);
    $sit = 'pode'; $obs = '';
    if (!preg_match('/^[a-z0-9._-]{3,30}$/', $login)) { $sit = 'nao'; $obs = 'login do portal fora do padrão; crie pelo painel de Usuários'; }
    elseif (isset($locais[$login]) && !empty($locais[$login]['troca']) && $senhaOk) { $sit = 'senha'; $perfil = $locais[$login]['perfil']; $obs = 'já existe no GelarBR, mas ainda sem senha própria: passa a entrar com a senha do portal'; }
    elseif (isset($locais[$login])) { $sit = 'ja'; $obs = 'já existe no GelarBR (continua com a senha do GelarBR)'; }
    elseif (!$senhaOk) { $sit = 'nao'; $obs = 'sem senha definitiva no portal; crie pelo painel de Usuários'; }
    else { $dup = array_search(mb_strtolower($nome), $nomesLocais, true); if ($dup !== false) $obs = 'atenção: já existe "' . $dup . '" com o mesmo nome no GelarBR'; }
    $out[] = ['login' => $login, 'nome' => $nome, 'perfil' => $perfil, 'sit' => $sit, 'obs' => $obs, 'marcado' => $sit === 'senha' || ($sit === 'pode' && $obs === '' && !$geral),
              '_senha' => $senhaOk ? 'scrypt$' . $s['salt'] . '$' . $s['hash'] : ''];
  }
  return $out;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (($_SERVER['HTTP_X_GL'] ?? '') !== '1') gl_json(['ok' => false, 'erro' => 'Requisição inválida.'], 400);
  $in = json_decode(file_get_contents('php://input', false, null, 0, 20000) ?: '{}', true); if (!is_array($in)) $in = [];
  $esc = is_array($in['usuarios'] ?? null) ? $in['usuarios'] : [];
  $lock = fopen(GL_DADOS . '/usuarios.lock', 'c'); flock($lock, LOCK_EX);
  $all = gl_users(); $feitos = [];
  foreach (gl_candidatos() as $c) {
    if (!isset($esc[$c['login']])) continue;
    $p = $esc[$c['login']]; if (!in_array($p, ['admin', 'vendas', 'executor'], true)) continue;
    if ($c['sit'] === 'senha' && isset($all[$c['login']]) && !empty($all[$c['login']]['troca'])) {
      $all[$c['login']]['senha'] = $c['_senha']; $all[$c['login']]['troca'] = false; $all[$c['login']]['perfil'] = $p;
      $all[$c['login']]['sv'] = (int)($all[$c['login']]['sv'] ?? 0) + 1; $feitos[] = $c['login']; continue;
    }
    if ($c['sit'] !== 'pode' || isset($all[$c['login']])) continue;
    $all[$c['login']] = ['nome' => mb_substr($c['nome'], 0, 60), 'perfil' => $p, 'senha' => $c['_senha'], 'troca' => false, 'origem' => 'portal'];
    $feitos[] = $c['login'];
  }
  if ($feitos) gl_salvar_users($all);
  flock($lock, LOCK_UN);
  gl_json(['ok' => true, 'migrados' => $feitos]);
}
$lista = array_map(function($c){ unset($c['_senha']); return $c; }, gl_candidatos());
header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store');
$page = <<<'HTML'
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>GelarBR - Trazer usuários do portal</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#eef2f6;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:#14233a}
header{background:#0f2a4a;color:#fff;padding:12px 16px;display:flex;gap:12px;align-items:center;flex-wrap:wrap}header b{font-size:1.1rem;margin-right:auto}header a{color:#cfe3ff;text-decoration:none;font-weight:600;font-size:.9rem}
main{max-width:760px;margin:0 auto;padding:16px}.card{background:#fff;border-radius:12px;padding:14px;margin-bottom:10px;box-shadow:0 2px 10px rgba(20,35,58,.08);display:flex;gap:12px;align-items:center;flex-wrap:wrap}
.nome{font-weight:700}.sub{color:#5b6b80;font-size:.85rem}.grow{flex:1;min-width:180px}.obs{color:#8a5200;font-size:.85rem}
select{padding:9px;border:1px solid #c5cfdb;border-radius:8px;font-size:.95rem}input[type=checkbox]{width:22px;height:22px}
button{border:0;border-radius:8px;padding:12px 16px;font-size:1rem;font-weight:700;cursor:pointer;background:#0f2a4a;color:#fff;width:100%}
#msg{min-height:1.3em;margin:10px 0;font-weight:600}.ok{color:#1d7a4c}.erro{color:#b3261e}p.intro{margin:0 0 14px;color:#44546a}
</style></head><body>
<header><b>Trazer usuários do portal</b><a href="usuarios.php">&larr; Usuários</a></header>
<main><p class="intro">Estas pessoas abriam o Orçamento Gelar pelo portal Connect. Marque quem deve ter login no GelarBR e escolha o perfil. Elas entram com o <b>mesmo usuário e a mesma senha</b> que usavam no portal.</p>
<div id="lista"></div><div id="msg"></div><button id="go" type="button">Aplicar aos marcados</button></main>
<script>
var L=__LISTA__,P={executor:'Operação',vendas:'Administrativo',admin:'Administrador'};
function $(i){return document.getElementById(i);}function esc(s){return String(s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
function render(){ if(!L.length){$('lista').innerHTML='<div class="card">Nenhum usuário do portal com acesso ao Orçamento Gelar.</div>';$('go').hidden=true;return;}
 $('lista').innerHTML=L.map(function(c,i){var pode=c.sit==='pode'||c.sit==='senha';return '<label class="card">'+(pode?'<input type="checkbox" data-i="'+i+'"'+(c.marcado?' checked':'')+'>':'')+'<div class="grow"><div class="nome">'+esc(c.nome)+'</div><div class="sub">usuário: '+esc(c.login)+'</div>'+(c.obs?'<div class="obs">'+esc(c.obs)+'</div>':'')+'</div>'+(pode?'<select data-p="'+i+'">'+Object.keys(P).map(function(k){return '<option value="'+k+'"'+(k===c.perfil?' selected':'')+'>'+P[k]+'</option>';}).join('')+'</select>':'')+'</label>';}).join('');
 $('go').hidden=!L.some(function(c){return c.sit==='pode';}); }
render();
$('go').onclick=function(){var u={};document.querySelectorAll('[data-i]').forEach(function(cb){if(cb.checked){var i=+cb.dataset.i;u[L[i].login]=document.querySelector('[data-p="'+i+'"]').value;}});
 if(!Object.keys(u).length){$('msg').textContent='Marque pelo menos uma pessoa.';$('msg').className='erro';return;}
 fetch('migrar-portal.php',{method:'POST',headers:{'Content-Type':'application/json','X-GL':'1'},credentials:'same-origin',body:JSON.stringify({usuarios:u})}).then(function(r){return r.json();}).then(function(j){
  if(!j.ok){$('msg').textContent=j.erro||'Erro.';$('msg').className='erro';return;}
  $('msg').textContent=j.migrados.length?'Pronto: '+j.migrados.join(', ')+' já podem entrar no GelarBR com a senha do portal.':'Nenhum login novo criado.';$('msg').className='ok';
  L.forEach(function(c){if(j.migrados.indexOf(c.login)>=0){c.sit='ja';c.obs='migrado agora';}});render();});};
</script></body></html>
HTML;
echo str_replace('__LISTA__', json_encode($lista, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP), $page);
