/* GelarBR - login, perfis e fotos fixas por aparelho (camada sobre o app base) */
(function(){
  var U = window.GELAR_USER || {};
  var PERFIL = {admin:'Administrador', vendas:'Vendas e atendimento', executor:'Executor'};
  var isTec = /[?&]tecnico/.test(location.search);
  var HOME = /index-novo\.php$/.test(location.pathname) ? 'index-novo.php' : './';
  function esc(s){ return String(s==null?'':s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];}); }
  function irLogin(){ location.href = 'login.php' + (isTec ? '?next=tecnico' : ''); }

  /* sessão expirada: volta para o login */
  var _fetch = window.fetch;
  window.fetch = function(){
    return _fetch.apply(this, arguments).then(function(r){ if (r && r.status === 401) irLogin(); return r; });
  };

  /* estilos */
  var st = document.createElement('style');
  st.textContent =
    '#glBar{display:flex;flex-wrap:wrap;gap:6px 14px;align-items:center;justify-content:flex-end;padding:6px 12px;background:#0f2a4a;color:#fff;font:600 .82rem system-ui,sans-serif}' +
    '#glBar span{margin-right:auto;opacity:.9}#glBar a{color:#cfe3ff;text-decoration:none;padding:4px 2px}' +
    '.ap-card.gp-red{border:2px solid var(--bad,#b3261e)!important;background:#fff1f1!important}' +
    '.gp-falta{margin:6px 0;padding:6px 8px;border-radius:7px;background:#b3261e;color:#fff;font-weight:700;font-size:.85rem}' +
    '.tfbtn.miss{border-color:var(--bad,#b3261e)!important;color:var(--bad,#b3261e)!important;font-weight:700}';
  document.head.appendChild(st);

  /* barra do usuário */
  var bar = document.createElement('div'); bar.id = 'glBar';
  var links = '';
  if (U.perfil === 'admin' || (U.perfil === 'executor' && isTec)) links += isTec ? '<a href="' + HOME + '">Orçamentos</a>' : '<a href="' + HOME + '?tecnico">Visita técnica</a>';
  if (U.perfil === 'admin') links += '<a href="usuarios.php">Usuários</a>';
  links += '<a href="login.php?troca=1">Trocar senha</a><a href="#" id="glSair">Sair</a>';
  bar.innerHTML = '<span>' + esc(U.nome) + ' · ' + esc(PERFIL[U.perfil] || U.perfil) + '</span>' + links;
  document.body.insertBefore(bar, document.body.firstChild);
  document.getElementById('glSair').addEventListener('click', function(e){
    e.preventDefault();
    _fetch('login.php', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({acao:'sair'})}).then(function(){ location.href = 'login.php'; });
  });

  /* regras de tela por perfil (o servidor também bloqueia) */
  var css = '';
  if (U.perfil !== 'admin') css += '#ctSave,#ctDel,#ctNew,#ctTecLink{display:none!important}';
  if (U.perfil === 'executor') css += 'label:has(#cValor),label:has(#cDoc){display:none!important}';
  if (css) { var s2 = document.createElement('style'); s2.textContent = css; document.head.appendChild(s2); }
  if (U.perfil === 'vendas' && isTec) { location.replace(HOME); return; }
  /* Executor: só Orçamento detalhado, Orçamento por aproximação e Visita técnica */
  if (U.perfil === 'executor' && !isTec) {
    var tabs = document.getElementById('modeTabs');
    if (tabs) {
      ['lav', 'laudo', 'contr', 'relat'].forEach(function(m){ var b = tabs.querySelector('[data-mode="' + m + '"]'); if (b) b.remove(); });
      var abrirTec = function(){
        setMode('tec');
        ctApi({acao: 'listar'}).then(function(){
          tFill();
          if (CT.list.length === 1) { document.getElementById('tCt').value = CT.list[0].id; tLoad(); }
        }).catch(function(err){ tMsg(err.message, true); });
      };
      var bt = document.createElement('button'); bt.type = 'button'; bt.dataset.mode = 'tec'; bt.textContent = 'Visita técnica';
      bt.addEventListener('click', abrirTec); tabs.appendChild(bt);
      /* Tabela de lavagem para mostrar ao cliente (só preços) */
      var PRECOS = [['9 e 12 mil BTU', 'R$ 250'], ['18, 24 e 30 mil BTU', 'R$ 350'], ['Acima de 30 mil BTU (piso-teto)', 'R$ 450'], ['Cassete', 'R$ 490']];
      var abrirTabela = function(){
        var ov = document.getElementById('glTabela');
        if (!ov) {
          ov = document.createElement('div'); ov.id = 'glTabela';
          ov.style.cssText = 'position:fixed;top:0;right:0;bottom:0;left:0;z-index:99999;background:#eef2f6;overflow:auto;display:flex;align-items:flex-start;justify-content:center;padding:20px 14px;font-family:system-ui,-apple-system,sans-serif';
          ov.innerHTML = '<div style="width:100%;max-width:520px;background:#fff;border-radius:16px;box-shadow:0 8px 28px rgba(20,35,58,.16);overflow:hidden">' +
            '<div style="background:#0f2a4a;color:#fff;padding:22px 18px;text-align:center"><div style="font-size:1.7rem;font-weight:800">GelarBR</div><div style="opacity:.85;font-size:.95rem">Solução em Climatização</div></div>' +
            '<div style="padding:20px 18px 8px"><h2 style="margin:0 0 4px;font-size:1.25rem;color:#0f2a4a">Lavagem e higienização de ar-condicionado</h2><p style="margin:0 0 12px;color:#5b6b80;font-size:.9rem">Valor por aparelho</p>' +
            '<table style="width:100%;border-collapse:collapse;font-size:1.05rem">' + PRECOS.map(function(p){
              return '<tr style="border-top:1px solid #e1e7ef"><td style="padding:16px 4px;color:#14233a">' + p[0] + '</td><td style="padding:16px 4px;text-align:right;font-weight:800;font-size:1.3rem;color:#0f2a4a">' + p[1] + '</td></tr>';
            }).join('') + '</table></div>' +
            '<div style="padding:10px 18px 18px"><button type="button" id="glTabelaFechar" style="width:100%;padding:13px;border:0;border-radius:10px;background:#0f2a4a;color:#fff;font-size:1rem;font-weight:700;cursor:pointer">Fechar</button></div></div>';
          document.body.appendChild(ov);
          document.getElementById('glTabelaFechar').addEventListener('click', function(){ ov.style.display = 'none'; });
        }
        ov.style.display = 'flex';
      };
      var bl = document.createElement('button'); bl.type = 'button'; bl.textContent = 'Tabela de lavagem';
      bl.addEventListener('click', abrirTabela); tabs.appendChild(bl);
      var bd = document.createElement('button'); bd.type = 'button'; bd.textContent = 'Diagnóstico';
      bd.addEventListener('click', function(){ if (window.glDiagAbrir) window.glDiagAbrir(); });
      tabs.appendChild(bd);
      if (!window.glDiagAbrir && !document.getElementById('glDiagJs')) { var sc = document.createElement('script'); sc.id = 'glDiagJs'; sc.src = 'gelar-diag.js'; document.head.appendChild(sc); }
      var cl = document.body.classList;
      var modo = cl.contains('mode-tec') ? 'tec' : (cl.contains('mode-valor') ? 'valor' : (cl.contains('mode-laudo') || cl.contains('mode-relat') || cl.contains('mode-lav') || cl.contains('mode-contr') ? 'outro' : 'full'));
      if (modo === 'tec') abrirTec(); else if (modo === 'outro') setMode('full');
      else document.querySelectorAll('#modeTabs button').forEach(function(b){ b.classList.toggle('on', b.dataset.mode === modo); });
    }
  }


  /* ---- fotos fixas por aparelho: ambiente, ar e etiqueta ---- */
  var FT = [
    ['amb','fotoAmb','Foto do ambiente','do ambiente'],
    ['ap','fotoAp','Foto do ar','do ar'],
    ['etq','fotoEtq','Foto da etiqueta','da etiqueta']
  ];
  function apOf(k){ var p = k.split(':'); return (TEC.c.unids[+p[0]] || {aps:[]}).aps[+p[1]] || {}; }
  function fotoDe(k, x, t){ return ((x && x.fotos) || {})[t[0]] || apOf(k)[t[1]] || ''; }
  function dadosDe(k, x){
    var a = apOf(k), d = {};
    ['amb','marca','modelo','btu','gas'].forEach(function(f){ d[f] = (x && typeof x['d_' + f] === 'string') ? x['d_' + f] : (a[f] || ''); });
    return d;
  }
  function falta(k, x){
    var l = FT.filter(function(t){ return !fotoDe(k, x, t); }).map(function(t){ return 'foto ' + t[3]; });
    var d = dadosDe(k, x);
    if (!String(d.amb).trim() || !String(d.marca).trim() || !String(d.btu).trim()) l.push('dados (ambiente, marca, BTU)');
    return l;
  }
  var GP = {outra: {}, open: {}};
  var COMUNS = ['Samsung', 'LG', 'Midea', 'Springer', 'Carrier', 'Gree', 'Elgin', 'Philco', 'Consul', 'Daikin', 'Electrolux', 'TCL', 'Fujitsu'];
  function marcasLista(atual){
    var vis = {}, lista = [];
    function add(m){ m = String(m == null ? '' : m).trim(); if (!m) return; var key = m.toLowerCase(); if (vis[key]) return; vis[key] = 1; lista.push(m); }
    COMUNS.forEach(add);
    var n0 = lista.length, extra = [];
    try {
      (CT.list || []).forEach(function(c){ (c.unids || []).forEach(function(u){ (u.aps || []).forEach(function(a){ extra.push(a.marca); }); }); });
      if (TEC.v && TEC.v.itens) Object.keys(TEC.v.itens).forEach(function(kk){ extra.push(TEC.v.itens[kk].d_marca); });
    } catch (_) {}
    extra.push(atual);
    extra.forEach(add);
    var novos = lista.slice(n0).sort(function(a, b){ return a.localeCompare(b); });
    return lista.slice(0, n0).concat(novos);
  }
  function marcasHtml(k, atual){
    var sel = String(atual || '').trim().toLowerCase(), lista = marcasLista(atual), outra = !!GP.outra[k];
    var h = '<div class="lbl">Marca<div class="tchips">' + lista.map(function(m){
      return '<button type="button" class="tchip' + (m.toLowerCase() === sel ? ' on' : '') + '" data-tbr="' + esc(m) + '" data-tk="' + k + '">' + esc(m) + '</button>';
    }).join('') + '<button type="button" class="tchip' + (outra ? ' on' : '') + '" data-tbr="__outra__" data-tk="' + k + '">+ Outra marca</button></div>';
    if (outra) h += '<input type="text" placeholder="Digite a marca" data-tk="' + k + '" data-tf="d_marca" value="' + esc(atual) + '">';
    return h + '</div>';
  }
  function dadosHtml(k, x){
    var d = dadosDe(k, x), incompleto = !String(d.amb).trim() || !String(d.marca).trim() || !String(d.btu).trim();
    var inp = function(f, rot){ return '<label class="lbl">' + rot + '<input type="text"' + (f === 'btu' ? ' inputmode="numeric"' : '') + ' data-tk="' + k + '" data-tf="d_' + f + '" value="' + esc(d[f]) + '"></label>'; };
    return '<details class="gp-dados"' + ((incompleto || GP.open[k]) ? ' open' : '') + '><summary>Dados do aparelho' + (incompleto ? ' (preencher)' : '') + '</summary>' +
      inp('amb', 'Ambiente (onde o ar está instalado)') + marcasHtml(k, d.marca) + inp('modelo', 'Modelo') + inp('btu', 'Capacidade (BTU)') + inp('gas', 'Gás') + '</details>';
  }
  function okReal(k){ var x = TEC.v.itens[k]; return !!(x && x.done && !falta(k, x).length); }

  window.tFotosHtml = function(k, x, bad){
    var f = x.fotos || {}, th = [], h = '<div class="tfotos">';
    FT.forEach(function(t){
      var n = fotoDe(k, x, t), has = !!n;
      h += '<button type="button" class="tfbtn' + (has ? ' has' : ' miss') + '" data-tfoto="' + t[0] + '" data-tk="' + k + '">' + (has ? '✓ ' : '+ ') + t[2] + '</button>';
      if (has) th.push([t[0], n, t[3].replace('do ', '').replace('da ', ''), !!f[t[0]], -1]);
    });
    if (bad) h += '<button type="button" class="tfbtn' + ((f.prob || []).length ? ' has' : '') + '" data-tfoto="prob" data-tk="' + k + '">+ Foto do problema' + ((f.prob || []).length ? ' (' + f.prob.length + ')' : '') + '</button>';
    h += '</div>';
    (f.prob || []).forEach(function(n, i){ th.push(['prob', n, 'Problema', true, i]); });
    if (th.length) {
      h += '<div class="tthumbs">' + th.map(function(a){
        return '<div class="tthumb"><img src="' + fotoUrl(a[1]) + '" alt=""><small>' + esc(a[2]) + '</small>' +
          (a[3] ? '<button type="button" data-tfdel="' + a[0] + ':' + a[4] + '" data-tk="' + k + '">×</button>' : '') + '</div>';
      }).join('') + '</div>';
    }
    return h;
  };

  var _tCard = window.tCard;
  window.tCard = function(ui, ai){
    var h = _tCard(ui, ai), k = ui + ':' + ai, x = TEC.v.itens[k] || {}, fl = falta(k, x);
    if (fl.length) h = h.replace('class="ap-card"', 'class="ap-card gp-red"');
    return h.replace('<div class="tbtns">', (fl.length ? '<div class="gp-falta">Faltam: ' + fl.join(', ') + '</div>' : '') + dadosHtml(k, x) + '<div class="tbtns">');
  };

  window.tCount = function(){
    var n = 0, t = 0;
    TEC.c.unids.forEach(function(u, ui){ u.aps.forEach(function(a, ai){ t++; if (okReal(ui + ':' + ai)) n++; }); });
    return [n, t];
  };
  var _tProgress = window.tProgress;
  window.tProgress = function(){
    _tProgress();
    if (!TEC.c) return;
    TEC.c.unids.forEach(function(u, ui){
      var el = document.getElementById('tsum-' + ui), det = document.getElementById('tu-' + ui);
      var f = u.aps.filter(function(a, ai){ return !okReal(ui + ':' + ai); }).length;
      if (el) { el.textContent = f ? 'faltam ' + f + ' de ' + u.aps.length : '✓ completo'; el.style.color = f ? 'var(--bad)' : '#1d7a4c'; el.style.fontWeight = '700'; }
      if (det) det.style.border = '2px solid ' + (f ? 'var(--bad)' : '#1d7a4c');
    });
  };

  /* bloqueia OK / Lavado sem as 3 fotos e o "Tudo OK" sem foto */
  document.addEventListener('click', function(e){
    if (typeof TEC === 'undefined' || !TEC.c || !document.body.classList.contains('mode-tec')) return;
    var all = e.target.closest('[data-tall]');
    if (all) {
      e.stopImmediatePropagation(); e.preventDefault();
      tPush();
      var pr = all.dataset.tall.split(':'), act = pr[0], ui = +pr[1], sem = 0;
      TEC.c.unids[ui].aps.forEach(function(a, ai){
        var k = ui + ':' + ai, x = tItem(k)[0];
        if (falta(k, x).length) { sem++; return; }
        x.sit = act === 'ok' ? 'Manutenção OK' : 'Higienização realizada'; x.done = true;
      });
      tSaveLocal(); tRender();
      var d = document.getElementById('tu-' + ui); if (d) d.open = true;
      if (sem) toast(sem + ' aparelho(s) incompletos (foto ou dados) ficaram em vermelho. Complete para dar o OK.', true);
      return;
    }
    var b = e.target.closest('[data-tact]');
    if (b && (b.dataset.tact === 'ok' || b.dataset.tact === 'lav')) {
      var k2 = b.dataset.tk, x2 = TEC.v.itens[k2] || {};
      var atual = !x2.done ? '' : (x2.sit === 'Manutenção OK' ? 'ok' : (x2.sit === 'Higienização realizada' ? 'lav' : 'bad'));
      var fl = falta(k2, x2);
      if (atual !== b.dataset.tact && fl.length) {
        e.stopImmediatePropagation(); e.preventDefault();
        toast('Faltam: ' + fl.join(', ') + '. Complete antes de dar o OK.', true);
        var p2 = k2.split(':'), el = document.getElementById('tc-' + p2[0] + '-' + p2[1]);
        if (el) el.scrollIntoView({block:'center', behavior:'smooth'});
      }
    }
  }, true);

  /* guarda a foto da etiqueta no cadastro do aparelho ao salvar a visita */
  var _ctApi = window.ctApi;
  window.ctApi = function(body){
    try {
      if (body && body.acao === 'salvar' && body.contrato && body.contrato.visita && body.contrato.visita.itens) {
        var c = body.contrato;
        Object.keys(c.visita.itens).forEach(function(k){
          var x = c.visita.itens[k], p = k.split(':');
          var a = c.unids && c.unids[+p[0]] && c.unids[+p[0]].aps[+p[1]];
          if (a && x && x.fotos && x.fotos.etq) a.fotoEtq = x.fotos.etq;
          ['amb','marca','modelo','btu','gas'].forEach(function(f){ if (a && x && typeof x['d_' + f] === 'string') a[f] = x['d_' + f].trim(); });
        });
      }
    } catch (_) {}
    return _ctApi.apply(this, arguments);
  };

  /* escolha da marca por botões (marcas comuns + as já usadas + "Outra marca") */
  document.addEventListener('click', function(e){
    var c = e.target.closest('[data-tbr]');
    if (!c || typeof TEC === 'undefined' || !TEC.c) return;
    e.stopImmediatePropagation(); e.preventDefault();
    var k = c.dataset.tk, it = tItem(k), x = it[0], v = c.dataset.tbr;
    tPush(); GP.open[k] = true;
    if (v === '__outra__') { GP.outra[k] = true; x.d_marca = ''; }
    else { GP.outra[k] = false; x.d_marca = (String(dadosDe(k, x).marca).trim().toLowerCase() === v.toLowerCase()) ? '' : v; }
    var el = document.getElementById('tc-' + it[1] + '-' + it[2]); if (el) el.outerHTML = tCard(it[1], it[2]);
    tSaveLocal(); tProgress();
  }, true);

  /* relatório do mês: avisa quando há aparelho sem OK ou sem foto */
  var rel = document.getElementById('ctRel');
  if (rel) rel.addEventListener('click', function(e){
    try {
      var c = ctRead(), mes = document.getElementById('ctMes').value;
      var vis = (c.visita && c.visita.mes === mes) ? c.visita : null, pend = 0;
      (c.unids || []).forEach(function(u, ui){ (u.aps || []).forEach(function(a, ai){
        var x = (vis && vis.itens && vis.itens[ui + ':' + ai]) || {}, f = x.fotos || {};
        var fotos = (f.amb || a.fotoAmb) && (f.ap || a.fotoAp) && (f.etq || a.fotoEtq);
        if (!(x.done && fotos)) pend++;
      }); });
      if (pend && !confirm(pend + ' aparelho(s) ainda estão em vermelho (sem OK ou sem foto) neste mês. Gerar o relatório assim mesmo?')) { e.stopImmediatePropagation(); e.preventDefault(); }
    } catch (_) {}
  }, true);
})();

/* glDiagLoader: carrega o Diagnóstico para todos os perfis */
(function(){ function ld(){ try { if (!window.glDiagAbrir && !document.getElementById('glDiagJs')) { var sc = document.createElement('script'); sc.id = 'glDiagJs'; sc.src = 'gelar-diag.js'; document.body.appendChild(sc); } } catch(e){} } if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function(){ setTimeout(ld, 400); }); else setTimeout(ld, 400); })();
