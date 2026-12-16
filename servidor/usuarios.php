<?php
// Painel de usuários — só administrador
require __DIR__ . '/auth.php';
$u = gl_user();
if (!$u || !empty($u['troca'])) { header('Location: login.php'); exit; }
if ($u['perfil'] !== 'admin') { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); echo 'Acesso restrito ao administrador.'; exit; }
$home = './';
$PERFIS = ['admin', 'vendas', 'executor'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (($_SERVER['HTTP_X_GL'] ?? '') !== '1') gl_json(['ok' => false, 'erro' => 'Requisição inválida.'], 400);
  $in = json_decode(file_get_contents('php://input', false, null, 0, 20000) ?: '{}', true);
  if (!is_array($in)) $in = [];
  $acao = $in['acao'] ?? 'listar';
  $lock = fopen(GL_DADOS . '/usuarios.lock', 'c'); flock($lock, LOCK_EX);
  $all = gl_users();
  $alvo = strtolower(trim((string)($in['usuario'] ?? '')));
  $senha = (string)($in['senha'] ?? '');
  $mudou = false;
  if ($acao === 'redefinir') {
    if (!isset($all[$alvo])) gl_json(['ok' => false, 'erro' => 'Usuário não encontrado.'], 404);
    if ($alvo === $u['usuario']) gl_json(['ok' => false, 'erro' => 'Para a sua própria senha, use "Trocar senha" na barra azul.'], 400);
    if (strlen($senha) < 8) gl_json(['ok' => false, 'erro' => 'A senha provisória precisa ter pelo menos 8 caracteres.'], 400);
    $all[$alvo]['senha'] = gl_hash($senha); $all[$alvo]['troca'] = true; $all[$alvo]['sv'] = (int)($all[$alvo]['sv'] ?? 0) + 1; $mudou = true;
  } elseif ($acao === 'criar') {
    $nome = trim(strip_tags((string)($in['nome'] ?? '')));
    if (!preg_match('/^[a-z0-9._-]{3,30}$/', $alvo)) gl_json(['ok' => false, 'erro' => 'Usuário: 3 a 30 caracteres (letras minúsculas, números, ponto, hífen ou sublinhado).'], 400);
    if (isset($all[$alvo])) gl_json(['ok' => false, 'erro' => 'Esse usuário já existe.'], 400);
    if ($nome === '' || mb_strlen($nome) > 60) gl_json(['ok' => false, 'erro' => 'Informe o nome (até 60 caracteres).'], 400);
    if (!in_array($in['perfil'] ?? '', $PERFIS, true)) gl_json(['ok' => false, 'erro' => 'Perfil inválido.'], 400);
    if (strlen($senha) < 8) gl_json(['ok' => false, 'erro' => 'A senha provisória precisa ter pelo menos 8 caracteres.'], 400);
    $all[$alvo] = ['nome' => $nome, 'perfil' => $in['perfil'], 'senha' => gl_hash($senha), 'troca' => true]; $mudou = true;
  } elseif ($acao === 'perfil') {
    if (!isset($all[$alvo])) gl_json(['ok' => false, 'erro' => 'Usuário não encontrado.'], 404);
    if ($alvo === $u['usuario']) gl_json(['ok' => false, 'erro' => 'Você não pode alterar o seu próprio perfil.'], 400);
    if (!in_array($in['perfil'] ?? '', $PERFIS, true)) gl_json(['ok' => false, 'erro' => 'Perfil inválido.'], 400);
    $all[$alvo]['perfil'] = $in['perfil']; $all[$alvo]['sv'] = (int)($all[$alvo]['sv'] ?? 0) + 1; $mudou = true;
  } elseif ($acao === 'excluir') {
    if (!isset($all[$alvo])) gl_json(['ok' => false, 'erro' => 'Usuário não encontrado.'], 404);
    if ($alvo === $u['usuario']) gl_json(['ok' => false, 'erro' => 'Você não pode excluir o seu próprio usuário.'], 400);
    unset($all[$alvo]); $mudou = true;
  }
  if ($mudou) gl_salvar_users($all);
  flock($lock, LOCK_UN);
  $lista = [];
  foreach ($all as $k => $v) $lista[] = ['usuario' => $k, 'nome' => $v['nome'], 'perfil' => $v['perfil'], 'troca' => !empty($v['troca'])];
  gl_json(['ok' => true, 'usuarios' => $lista, 'eu' => $u['usuario']]);
}
header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store');
$page = <<<'HTML'
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>GelarBR - Usuários</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#eef2f6;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:#14233a}
header{background:#0f2a4a;color:#fff;padding:12px 16px;display:flex;gap:12px;align-items:center;flex-wrap:wrap}header b{font-size:1.1rem;margin-right:auto}header a{color:#cfe3ff;text-decoration:none;font-weight:600;font-size:.9rem}
main{max-width:760px;margin:0 auto;padding:16px}h2{font-size:1.05rem;margin:18px 0 8px;color:#0f2a4a}
.card{background:#fff;border-radius:12px;padding:14px;margin-bottom:10px;box-shadow:0 2px 10px rgba(20,35,58,.08)}
.linha{display:flex;gap:10px;align-items:center;flex-wrap:wrap}.nome{font-weight:700}.sub{color:#5b6b80;font-size:.85rem}.grow{margin-right:auto}
.tag{font-size:.75rem;font-weight:700;border-radius:20px;padding:3px 9px;background:#e1e7ef;color:#33465f}.tag.pend{background:#fff0d6;color:#8a5200}
button{border:0;border-radius:8px;padding:9px 12px;font-size:.88rem;font-weight:700;cursor:pointer;background:#0f2a4a;color:#fff}button.sec{background:#e1e7ef;color:#14233a}button.perigo{background:#b3261e}
label{display:block;font-size:.82rem;font-weight:600;margin:10px 0 4px}input,select{width:100%;padding:10px;border:1px solid #c5cfdb;border-radius:8px;font-size:1rem;background:#fff}
.grade{display:grid;grid-template-columns:1fr 1fr;gap:0 12px}@media(max-width:560px){.grade{grid-template-columns:1fr}}
#msg{min-height:1.3em;margin:10px 0;font-size:.92rem;font-weight:600}.ok{color:#1d7a4c}.erro{color:#b3261e}
#mod{position:fixed;top:0;right:0;bottom:0;left:0;background:rgba(15,42,74,.55);display:none;align-items:center;justify-content:center;padding:16px;z-index:50}
#mod .caixa{background:#fff;border-radius:14px;padding:18px;width:100%;max-width:420px}#mod h3{margin:0 0 4px}
.acoes{display:flex;gap:8px;margin-top:14px;flex-wrap:wrap}.res{margin-top:12px;padding:10px;background:#e8f5ee;border-radius:8px;font-size:.92rem;display:none}.res code{font-size:1.05rem;font-weight:800}
</style></head><body>
<header><b>Usuários do GelarBR</b><a href="migrar-portal.php">Trazer usuários do portal</a><a href="__HOME__">&larr; Voltar ao app</a></header>
<main><div id="msg"></div><div id="lista"></div>
<h2>Novo usuário</h2><div class="card"><div class="grade">
<div><label for="nU">Usuário (para entrar)</label><input id="nU" autocapitalize="none" autocomplete="off"></div>
<div><label for="nN">Nome</label><input id="nN" autocomplete="off"></div>
<div><label for="nP">Perfil</label><select id="nP"><option value="executor">Operação (orçamentos, lavagens e visitas)</option><option value="vendas">Administrativo (orçamentos, contratos, laudos, relatórios e recibos)</option><option value="admin">Administrador (tudo + usuários)</option></select></div>
<div><label for="nS">Senha provisória</label><input id="nS" autocomplete="off"></div></div>
<div class="acoes"><button class="sec" id="nG" type="button">Gerar senha</button><button id="nC" type="button">Criar usuário</button></div><div class="res" id="nR"></div></div></main>
<div id="mod"><div class="caixa"><h3 id="mT"></h3><p class="sub" id="mS"></p><label for="mP">Nova senha provisória</label><input id="mP" autocomplete="off">
<div class="acoes"><button class="sec" id="mG" type="button">Gerar senha</button><button id="mOk" type="button">Salvar senha</button><button class="sec" id="mX" type="button">Fechar</button></div><div class="res" id="mR"></div></div></div>
<script>
var PERFIL={admin:'Administrador',vendas:'Administrativo',executor:'Operação'},EU='',alvo='';
function $(i){return document.getElementById(i);}
function msg(t,ok){var m=$('msg');m.textContent=t;m.className=t?(ok?'ok':'erro'):'';}
function api(b){return fetch('usuarios.php',{method:'POST',headers:{'Content-Type':'application/json','X-GL':'1'},credentials:'same-origin',body:JSON.stringify(b)}).then(function(r){if(r.status===401){location.href='login.php';}return r.json().catch(function(){return {ok:false,erro:'Resposta inválida do servidor.'};});});}
function gerar(){var a='abcdefghjkmnpqrstuvwxyz23456789',o=[];for(var g=0;g<3;g++){var s='';for(var i=0;i<4;i++){s+=a.charAt(crypto.getRandomValues(new Uint32Array(1))[0]%a.length);}o.push(s);}return o.join('-');}
function el(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e;}
function render(lista){var L=$('lista');L.textContent='';lista.forEach(function(u){
 var c=el('div','card'),l=el('div','linha'),i=el('div','grow');i.appendChild(el('div','nome',u.nome));i.appendChild(el('div','sub','usuário: '+u.usuario));l.appendChild(i);
 l.appendChild(el('span','tag',PERFIL[u.perfil]||u.perfil));if(u.troca)l.appendChild(el('span','tag pend','senha provisória'));
 if(u.usuario!==EU){
  var b1=el('button','sec','Redefinir senha');b1.onclick=function(){abrir(u);};l.appendChild(b1);
  var sel=el('select');['executor','vendas','admin'].forEach(function(p){var o=el('option',null,PERFIL[p]);o.value=p;if(p===u.perfil)o.selected=true;sel.appendChild(o);});sel.style.width='auto';
  sel.onchange=function(){if(!confirm('Mudar o perfil de '+u.nome+' para '+PERFIL[sel.value]+'? Ele será desconectado e entra de novo.')){sel.value=u.perfil;return;}api({acao:'perfil',usuario:u.usuario,perfil:sel.value}).then(function(j){if(j.ok){EU=j.eu;render(j.usuarios);msg('Perfil de '+u.nome+' atualizado.',true);}else{msg(j.erro,false);sel.value=u.perfil;}});};
  l.appendChild(sel);
  var b2=el('button','perigo','Excluir');b2.onclick=function(){if(!confirm('Excluir o usuário '+u.nome+' ('+u.usuario+')? Ele perde o acesso na hora. Isso não pode ser desfeito.'))return;api({acao:'excluir',usuario:u.usuario}).then(function(j){if(j.ok){EU=j.eu;render(j.usuarios);msg('Usuário '+u.nome+' excluído.',true);}else msg(j.erro,false);});};l.appendChild(b2);
 }else l.appendChild(el('span','sub','(você)'));
 c.appendChild(l);L.appendChild(c);});}
function abrir(u){alvo=u;$('mT').textContent='Redefinir senha de '+u.nome;$('mS').textContent='Ele será obrigado a criar uma senha nova no próximo acesso e é desconectado agora.';$('mP').value=gerar();$('mR').style.display='none';$('mod').style.display='flex';}
$('mG').onclick=function(){$('mP').value=gerar();};
$('mX').onclick=function(){$('mod').style.display='none';};
$('mOk').onclick=function(){var s=$('mP').value;api({acao:'redefinir',usuario:alvo.usuario,senha:s}).then(function(j){var r=$('mR');if(j.ok){EU=j.eu;render(j.usuarios);r.style.display='block';r.textContent='';r.appendChild(document.createTextNode('Senha provisória de '+alvo.nome+': '));r.appendChild(el('code',null,s));r.appendChild(document.createTextNode('. Passe para ele; no primeiro acesso o sistema pede uma senha nova.'));}else{r.style.display='block';r.style.background='#fdeceb';r.textContent=j.erro;}});};
$('nG').onclick=function(){$('nS').value=gerar();};
$('nC').onclick=function(){var s=$('nS').value,n=$('nN').value,u=$('nU').value;api({acao:'criar',usuario:u,nome:n,perfil:$('nP').value,senha:s}).then(function(j){var r=$('nR');if(j.ok){EU=j.eu;render(j.usuarios);r.style.display='block';r.style.background='#e8f5ee';r.textContent='Usuário criado: '+u.toLowerCase()+' / senha provisória '+s+'. No primeiro acesso ele cria a senha dele.';$('nU').value='';$('nN').value='';$('nS').value='';}else{r.style.display='block';r.style.background='#fdeceb';r.textContent=j.erro;}});};
api({acao:'listar'}).then(function(j){if(j.ok){EU=j.eu;render(j.usuarios);}else msg(j.erro||'Não foi possível carregar.',false);});
</script></body></html>
HTML;
echo str_replace('__HOME__', $home, $page);
