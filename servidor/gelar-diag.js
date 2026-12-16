/* GelarBR - Diagnóstico para o técnico no cliente (tela clicável: aparelho, marca, sintoma) */
(function(){
  if (window.glDiagAbrir) return;
  var U = window.GELAR_USER || {};
  var DATA = null, LOADING = false;
  var ST = {tipo:'', marca:'', outra:'', modelo:'', btu:'', amb:'', cat:'', q:'', sel:null, feito:{}, apLabel:''};
  var MARCAS = ['Samsung','LG','Midea','Springer','Carrier','Gree','Elgin','Philco','Consul','Daikin','Electrolux','TCL','Fujitsu'];
  var TIPOS = [['split','Split'],['janela','Janela'],['portatil','Portátil']];
  var SINON = {
    'pinga':'agua vaza gotejando goteira dreno','goteira':'agua pinga vaza dreno','vaza':'agua pinga vazamento dreno','vazando':'agua pinga vazamento',
    'barulho':'ruido vibracao batida','barulhento':'ruido vibracao','ruido':'barulho vibracao',
    'gelo':'congelando congelada serpentina','congelando':'gelo serpentina','congelado':'gelo serpentina',
    'desarma':'disjuntor desliga protetor','disjuntor':'desarma quadro','cai':'desarma disjuntor',
    'fraco':'pouco baixo','quente':'aquece esquenta calor','esquenta':'quente calor',
    'cheiro':'odor mofo esgoto','fedor':'cheiro odor mofo','mofo':'cheiro odor',
    'liga':'partida','nao-liga':'morto painel','morto':'painel apagado nao liga','apagado':'painel display morto',
    'gas':'carga vazamento refrigerante','refrigerante':'gas carga','controle':'remoto comando receptor',
    'placa':'eletronica comando','display':'painel codigo erro','erro':'codigo display placa','codigo':'erro display',
    'inverter':'inverter compressor rotacao','compressor':'partida capacitor termico','capacitor':'compressor partida',
    'ventilador':'ventilacao helice motor','helice':'ventilador motor','turbina':'ventilador motor evaporadora'
  };
  function fold(s){ return String(s==null?'':s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,''); }
  function esc(s){ return String(s==null?'':s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];}); }
  function mem(k,v){ try{ if(v===undefined) return localStorage.getItem('gld_'+k); localStorage.setItem('gld_'+k,v);}catch(e){ return null; } }

  var CSS = '#gld{position:fixed;inset:0;z-index:9999;background:#eef2f8;display:none;flex-direction:column;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:#14233a}'+
    '#gld *{box-sizing:border-box}'+
    '#gld .top{background:#0f2a4a;color:#fff;padding:12px 14px;display:flex;align-items:center;gap:10px;flex:0 0 auto}'+
    '#gld .top b{font-size:1.1rem;flex:1}#gld .top button{background:#ffffff22;color:#fff;border:0;border-radius:10px;padding:10px 14px;font-size:1rem;font-weight:700}'+
    '#gld .body{flex:1;overflow:auto;padding:14px;-webkit-overflow-scrolling:touch}'+
    '#gld h3{margin:16px 0 8px;font-size:.95rem;color:#0f2a4a;text-transform:uppercase;letter-spacing:.03em}'+
    '#gld .chips{display:flex;flex-wrap:wrap;gap:8px}'+
    '#gld .chip{border:2px solid #c9d4e4;background:#fff;color:#14233a;border-radius:12px;padding:13px 16px;font-size:1rem;font-weight:700;min-height:48px}'+
    '#gld .chip.on{background:#0f6cbd;border-color:#0f6cbd;color:#fff}'+
    '#gld .big{display:block;width:100%;text-align:left;border:2px solid #c9d4e4;background:#fff;border-radius:14px;padding:14px;margin:0 0 8px;font-size:1.02rem;color:#14233a}'+
    '#gld .big small{display:block;color:#5b6b80;font-weight:400;margin-top:3px;font-size:.85rem}'+
    '#gld .big.alvo{border-color:#0f6cbd}'+
    '#gld input,#gld select{width:100%;padding:14px;border:2px solid #c9d4e4;border-radius:12px;font-size:1.05rem;background:#fff}'+
    '#gld .row2{display:flex;gap:8px}#gld .row2>*{flex:1}'+
    '#gld .ctx{background:#fff;border-radius:12px;padding:10px 12px;font-size:.92rem;margin-bottom:10px;border-left:5px solid #0f6cbd}'+
    '#gld .tag{display:inline-block;font-size:.72rem;font-weight:800;border-radius:6px;padding:3px 7px;margin-left:6px;vertical-align:middle}'+
    '#gld .t2{background:#fde7d3;color:#b34700}#gld .t1{background:#e1e7ef;color:#33465f}#gld .t0{background:#eef2f8;color:#6b7a90;border:1px solid #c9d4e4}'+
    '#gld .card{background:#fff;border-radius:14px;padding:14px;margin-bottom:12px;box-shadow:0 1px 3px #0001}'+
    '#gld .cause{display:flex;gap:10px;align-items:flex-start;padding:10px 0;border-top:1px solid #e6ebf3}#gld .cause:first-of-type{border-top:0}'+
    '#gld .num{flex:0 0 30px;height:30px;border-radius:8px;background:#0f2a4a;color:#fff;font-weight:800;display:flex;align-items:center;justify-content:center}'+
    '#gld .vstep{display:flex;gap:10px;padding:10px;border:2px solid #c9d4e4;border-radius:12px;margin-bottom:8px;background:#fff;width:100%;text-align:left;font-size:1rem;color:#14233a}'+
    '#gld .vstep .bx{flex:0 0 30px;height:30px;border-radius:8px;border:2px solid #9fb0c7;display:flex;align-items:center;justify-content:center;font-weight:900;color:#fff}'+
    '#gld .vstep.ok{background:#e8f6ec;border-color:#2e9e57}#gld .vstep.ok .bx{background:#2e9e57;border-color:#2e9e57}'+
    '#gld .vstep.no{background:#fdecec;border-color:#d63b3b}#gld .vstep.no .bx{background:#d63b3b;border-color:#d63b3b}'+
    '#gld .vstep em{display:block;font-style:normal;color:#2e6b44;font-size:.9rem;margin-top:3px}'+
    '#gld .se{border:2px solid #c9d4e4;border-radius:12px;padding:12px;margin-bottom:8px;background:#fff}#gld .se b{display:block}#gld .se span{display:block;margin-top:5px;color:#0f6cbd;font-weight:700}'+
    '#gld .warn{background:#f08a1c;color:#fff;border-radius:14px;padding:14px;margin:12px 0}#gld .warn b{display:block;margin-bottom:4px}'+
    '#gld .act{display:flex;gap:8px;margin:12px 0 4px}#gld .act button{flex:1;padding:14px;border-radius:12px;border:0;font-size:1rem;font-weight:800;background:#0f6cbd;color:#fff}'+
    '#gld .act button.sec{background:#fff;color:#0f2a4a;border:2px solid #c9d4e4}'+
    '#gld .nota{color:#5b6b80;font-size:.82rem;margin:10px 0}'+
    '#gld a.lnk{display:block;padding:14px;border-radius:12px;background:#fff;border:2px solid #c9d4e4;margin-bottom:8px;color:#0f6cbd;font-weight:800;text-decoration:none}';

  function ensureUI(){
    if (document.getElementById('gld')) return;
    var st=document.createElement('style'); st.textContent=CSS; document.head.appendChild(st);
    var d=document.createElement('div'); d.id='gld';
    d.innerHTML='<div class="top"><button type="button" id="gldBack">&larr; Voltar</button><b id="gldTit">Diagnóstico</b><button type="button" id="gldX">Fechar</button></div><div class="body" id="gldBody"></div>';
    document.body.appendChild(d);
    document.getElementById('gldX').addEventListener('click', fechar);
    document.getElementById('gldBack').addEventListener('click', voltar);
    d.addEventListener('click', onClick);
    d.addEventListener('input', onInput);
  }
  function fechar(){ var d=document.getElementById('gld'); if(d) d.style.display='none'; document.body.style.overflow=''; }
  var VIEW='home';
  function voltar(){ if (VIEW==='diag'){ ST.sel=null; ST.feito={}; VIEW='home'; render(); } else if (VIEW==='codigos'){ VIEW='home'; render(); } else fechar(); }

  function carregar(cb){
    if (DATA) return cb();
    if (LOADING) return;
    LOADING=true;
    fetch('diag.php',{credentials:'same-origin'}).then(function(r){ return r.json(); }).then(function(j){
      if (!j || !j.itens) throw new Error('dados');
      DATA=j; LOADING=false; cb();
    }).catch(function(){ LOADING=false; var b=document.getElementById('gldBody'); if(b) b.innerHTML='<div class="card">Não consegui carregar os diagnósticos. Verifique a internet e tente de novo.</div>'; });
  }
  function aparelhos(){
    var out=[];
    try {
      if (typeof CT!=='undefined' && CT.list) CT.list.forEach(function(c){
        (c.unids||[]).forEach(function(u,ui){ (u.aps||[]).forEach(function(a,ai){
          out.push({ct:c.nome, un:u.nome||('Unidade '+(ui+1)), amb:a.amb||'', marca:a.marca||'', modelo:a.modelo||'', btu:a.btu||'', gas:a.gas||'', desc:a.desc||''});
        }); });
      });
    } catch(e){}
    return out;
  }
  function ctxTxt(){
    var m = ST.marca==='Outra' ? (ST.outra||'Outra marca') : ST.marca;
    var p=[]; if (ST.apLabel) p.push(ST.apLabel); if (m) p.push(m); if (ST.modelo) p.push(ST.modelo); if (ST.btu) p.push(ST.btu+' BTU');
    return p.join(' · ');
  }

  /* busca: pontua título, subtítulo, causas e verificações; aceita sinônimos */
  function termos(q){
    var base=fold(q).split(/[^a-z0-9]+/).filter(function(t){return t.length>1;});
    var ext=base.slice();
    base.forEach(function(t){ if (SINON[t]) ext=ext.concat(fold(SINON[t]).split(' ')); });
    return {base:base, ext:ext};
  }
  function indexar(){
    if (DATA._ix) return;
    DATA.itens.forEach(function(it){
      it._t=fold(it.t+' '+it.cat); it._s=fold(it.s||''); it._c=fold((it.c||[]).map(function(x){return x[0];}).join(' '));
      it._v=fold((it.v||[]).map(function(x){return x[0]+' '+x[1];}).join(' ')+' '+(it.sis||'')+' '+(it.fe||''));
    });
    DATA._ix=true;
  }
  function buscar(){
    indexar();
    var lista=DATA.itens.filter(function(it){ return !ST.tipo || it.tp===ST.tipo; });
    var tr=termos(ST.q);
    if (!tr.base.length) return lista.map(function(it){ return {it:it,sc:0}; });
    var res=[];
    lista.forEach(function(it){
      var sc=0, hit=0;
      tr.ext.forEach(function(t,i){
        var peso = i<tr.base.length ? 1 : .5;
        var h=0;
        if (it._t.indexOf(t)>=0) h+=6; if (it._s.indexOf(t)>=0) h+=3; if (it._c.indexOf(t)>=0) h+=2; if (it._v.indexOf(t)>=0) h+=1;
        if (h && i<tr.base.length) hit++;
        sc+=h*peso;
      });
      if (sc>0) res.push({it:it,sc:sc+hit*2});
    });
    res.sort(function(a,b){ return b.sc-a.sc; });
    return res;
  }

  function chips(lista, atual, acao){
    return '<div class="chips">'+lista.map(function(x){ var v=Array.isArray(x)?x[0]:x, l=Array.isArray(x)?x[1]:x; return '<button type="button" class="chip'+(atual===v?' on':'')+'" data-a="'+acao+'" data-v="'+esc(v)+'">'+esc(l)+'</button>'; }).join('')+'</div>';
  }
  function tipoNome(tp){ return tp==='split'?'Split':(tp==='janela'?'Janela':'Portátil'); }

  function renderHome(){
    var h='';
    var aps=aparelhos();
    if (aps.length){
      h+='<h3>1. Aparelho do cliente (opcional)</h3>';
      h+='<select id="gldAp"><option value="">Escolher aparelho cadastrado...</option>'+aps.map(function(a,i){ return '<option value="'+i+'">'+esc(a.ct+' — '+a.amb+' ('+(a.marca||'sem marca')+' '+(a.btu||'')+')')+'</option>'; }).join('')+'</select>';
      if (ST.apLabel) h+='<div class="ctx" style="margin-top:8px">'+esc(ctxTxt())+'</div>';
    }
    h+='<h3>'+(aps.length?'2':'1')+'. Tipo de aparelho</h3>'+chips(TIPOS, ST.tipo, 'tipo');
    h+='<h3>'+(aps.length?'3':'2')+'. Marca</h3>'+chips(MARCAS.concat(['Outra']), ST.marca, 'marca');
    if (ST.marca==='Outra') h+='<div style="margin-top:8px"><input id="gldOutra" placeholder="Qual marca?" value="'+esc(ST.outra)+'"></div>';
    h+='<div class="row2" style="margin-top:8px"><input id="gldMod" placeholder="Modelo (opcional)" value="'+esc(ST.modelo)+'"><input id="gldBtu" inputmode="numeric" placeholder="BTU (opcional)" value="'+esc(ST.btu)+'"></div>';
    h+='<h3>'+(aps.length?'4':'3')+'. O que está acontecendo?</h3>';
    h+='<input id="gldQ" type="search" placeholder="Escreva aqui (ex.: pinga água, não gela, barulho)" value="'+esc(ST.q)+'" autocomplete="off">';
    var cats=[]; DATA.itens.forEach(function(it){ if ((!ST.tipo||it.tp===ST.tipo) && cats.indexOf(it.cat)<0) cats.push(it.cat); });
    if (!ST.q) h+='<div style="margin-top:10px">'+chips([['', 'Todos']].concat(cats.map(function(c){return [c,c];})), ST.cat, 'cat')+'</div>';
    var res=buscar();
    if (!ST.q && ST.cat) res=res.filter(function(r){ return r.it.cat===ST.cat; });
    h+='<div style="margin-top:12px" id="gldRes">'+listaHtml(res)+'</div>';
    h+='<h3>Código de erro no display?</h3><button type="button" class="big" data-a="codigos">Ver códigos de erro por marca<small>Abre as tabelas de código da marca escolhida</small></button>';
    h+='<div class="nota">Conteúdo baseado no material de diagnósticos da Gelar BR. Confirme no manual do modelo antes de trocar qualquer peça.</div>';
    return h;
  }
  function listaHtml(res){
    if (!res.length) return '<div class="card">Nada encontrado. Tente outras palavras (ex.: "gelo", "ruído", "não liga") ou escolha o tipo acima.</div>';
    var max=ST.q?30:200;
    return res.slice(0,max).map(function(r){ var it=r.it; return '<button type="button" class="big" data-a="abrir" data-v="'+esc(it.id)+'"><b>'+esc(it.t)+'</b><small>'+esc(tipoNome(it.tp))+' · '+esc(it.cat)+' · '+esc(it.id)+(it.s?' — '+esc(it.s):'')+'</small></button>'; }).join('');
  }
  function tagF(f){ return f===2?'<span class="tag t2">MUITO COMUM</span>':(f===1?'<span class="tag t1">COMUM</span>':'<span class="tag t0">MENOS COMUM</span>'); }
  function porId(id){ for (var i=0;i<DATA.itens.length;i++) if (DATA.itens[i].id===id) return DATA.itens[i]; return null; }

  function renderDiag(){
    var it=ST.sel; var h='';
    var cx=ctxTxt(); if (cx) h+='<div class="ctx">'+esc(cx)+'</div>';
    h+='<div class="card"><div style="font-size:1.35rem;font-weight:900;color:#0f2a4a">'+esc(it.t)+'</div>';
    if (it.s) h+='<div style="margin-top:4px;color:#33465f">'+esc(it.s)+'</div>';
    h+='<div style="margin-top:8px;font-size:.85rem;color:#5b6b80">'+esc(tipoNome(it.tp))+' · '+esc(it.id)+(it.sis?' · Sistema: '+esc(it.sis):'')+(it.fe?' · Ferramenta: '+esc(it.fe):'')+'</div></div>';
    h+='<h3>Causas mais prováveis</h3><div class="card">'+(it.c||[]).map(function(c,i){ return '<div class="cause"><div class="num">'+(i+1)+'</div><div>'+esc(c[0])+tagF(c[1])+'</div></div>'; }).join('')+'</div>';
    h+='<h3>Verificações na ordem <span style="text-transform:none;font-weight:400;color:#5b6b80">(toque: 1× ok, 2× falhou)</span></h3>';
    h+=(it.v||[]).map(function(v,i){ var s=ST.feito[it.id+':'+i]||''; return '<button type="button" class="vstep '+s+'" data-a="passo" data-v="'+i+'"><span class="bx">'+(s==='ok'?'✓':(s==='no'?'✕':''))+'</span><span>'+esc(v[0])+(v[1]?'<em>'+esc(v[1])+'</em>':'')+'</span></button>'; }).join('');
    if ((it.n||[]).length){ h+='<h3>Próximo passo</h3>'+it.n.map(function(n){ return '<div class="se"><b>'+esc(n[0])+'</b><span>→ '+esc(n[1])+'</span></div>'; }).join(''); }
    if (it.w) h+='<div class="warn"><b>ANTES DE TROCAR A PEÇA</b>'+esc(it.w)+'</div>';
    h+='<div class="nota">Desligue a alimentação antes de qualquer verificação interna.</div>';
    h+='<div class="act"><button type="button" data-a="copiar">Copiar resumo (WhatsApp)</button><button type="button" class="sec" data-a="voltar">Outro sintoma</button></div>';
    var par=DATA.itens.filter(function(x){ return x.cat===it.cat && x.tp===it.tp && x.id!==it.id; }).slice(0,6);
    if (par.length){ h+='<h3>Parecidos ('+esc(it.cat)+')</h3>'+par.map(function(x){ return '<button type="button" class="big" data-a="abrir" data-v="'+esc(x.id)+'"><b>'+esc(x.t)+'</b><small>'+esc(x.id)+'</small></button>'; }).join(''); }
    return h;
  }
  var CODIGOS = [
    ['Samsung','https://ushl.samsung.com/br/support/home-appliances/codigos-de-erro-no-seu-ar-condicionado-samsung','Tabela oficial Samsung Brasil'],
    ['LG','https://www.lg.com/br/suporte/','Suporte LG Brasil'],
    ['Midea','https://webarcondicionado.com.br/codigo-erro-ar-condicionado-midea','Midea (vale também para Springer e Carrier da linha Midea)'],
    ['Springer','https://webarcondicionado.com.br/codigo-erro-ar-condicionado-midea','Springer (linha Midea)'],
    ['Carrier','https://webarcondicionado.com.br/codigo-erro-ar-condicionado-midea','Carrier (linha Midea)'],
    ['Gree','https://webarcondicionado.com.br/codigo-erro-ar-condicionado-gree','Gree'],
    ['Elgin','https://webarcondicionado.com.br/codigo-erro-ar-condicionado-elgin','Elgin'],
    ['Philco','https://webarcondicionado.com.br/codigo-erro-ar-condicionado-philco','Philco'],
    ['Consul','https://webarcondicionado.com.br/codigo-erro-ar-condicionado-consul','Consul'],
    ['Daikin','https://webarcondicionado.com.br/codigo-erro-ar-condicionado-daikin','Daikin'],
    ['Electrolux','https://webarcondicionado.com.br/codigo-erro-ar-condicionado-electrolux','Electrolux'],
    ['TCL','https://webarcondicionado.com.br/codigo-erro-ar-condicionado-tcl','TCL'],
    ['Fujitsu','https://webarcondicionado.com.br/codigo-erro-ar-condicionado-fujitsu','Fujitsu']
  ];
  function renderCodigos(){
    var h='<div class="card">Toque na marca para abrir a tabela de códigos de erro dela. As páginas abrem em outra aba; para voltar ao app, feche a aba.</div>';
    var m=ST.marca;
    var lista=CODIGOS.slice();
    if (m && m!=='Outra'){ lista.sort(function(a,b){ return (a[0]===m?0:1)-(b[0]===m?0:1); }); }
    h+=lista.map(function(c){ return '<a class="lnk" target="_blank" rel="noopener" href="'+esc(c[1])+'">'+esc(c[0])+(c[0]===m?' (marca escolhida)':'')+'<small style="display:block;color:#5b6b80;font-weight:400">'+esc(c[2])+'</small></a>'; }).join('');
    h+='<div class="nota">Os códigos mudam conforme o modelo. Use o do modelo exato impresso na etiqueta.</div>';
    return h;
  }
  function render(){
    var b=document.getElementById('gldBody'), t=document.getElementById('gldTit'); if(!b) return;
    var keep = b.scrollTop;
    if (VIEW==='diag' && ST.sel){ t.textContent='Diagnóstico'; b.innerHTML=renderDiag(); }
    else if (VIEW==='codigos'){ t.textContent='Códigos de erro'; b.innerHTML=renderCodigos(); }
    else { t.textContent='Diagnóstico'; b.innerHTML=renderHome(); }
    if (VIEW!=='diag' || keep) b.scrollTop = (VIEW==='home')?keep:0;
    var q=document.getElementById('gldQ'); if (q && ST._foco){ q.focus(); try{ q.setSelectionRange(q.value.length,q.value.length);}catch(e){} }
    ST._foco=false;
  }
  function onInput(e){
    var t=e.target;
    if (t.id==='gldQ'){ ST.q=t.value; var res=buscar(); if(!ST.q&&ST.cat) res=res.filter(function(r){return r.it.cat===ST.cat;}); document.getElementById('gldRes').innerHTML=listaHtml(res); mem('q',ST.q);
      var ch=document.querySelectorAll('#gld [data-a="cat"]'); }
    else if (t.id==='gldOutra') ST.outra=t.value;
    else if (t.id==='gldMod') ST.modelo=t.value;
    else if (t.id==='gldBtu') ST.btu=t.value;
  }
  function onChange(e){
    if (e.target.id==='gldAp'){
      var i=e.target.value; if(i==='') { ST.apLabel=''; render(); return; }
      var a=aparelhos()[+i]; if(!a) return;
      ST.apLabel=a.ct+' — '+a.amb; ST.modelo=a.modelo; ST.btu=a.btu; ST.amb=a.amb;
      var mc=MARCAS.filter(function(m){ return fold(m)===fold(a.marca); })[0];
      if (mc){ ST.marca=mc; ST.outra=''; } else if (a.marca){ ST.marca='Outra'; ST.outra=a.marca; }
      var d=fold((a.desc||'')); ST.tipo = /janela/.test(d)?'janela':(/port[aá]til/.test(d)?'portatil':'split');
      ST.cat=''; render();
    }
  }
  function onClick(e){
    var el=e.target.closest('[data-a]'); if(!el) return;
    var a=el.getAttribute('data-a'), v=el.getAttribute('data-v');
    if (a==='tipo'){ ST.tipo = (ST.tipo===v)?'':v; ST.cat=''; render(); }
    else if (a==='marca'){ ST.marca = (ST.marca===v)?'':v; mem('marca',ST.marca); render(); }
    else if (a==='cat'){ ST.cat=v; render(); }
    else if (a==='abrir'){ ST.sel=porId(v); ST.feito={}; VIEW='diag'; render(); document.getElementById('gldBody').scrollTop=0; }
    else if (a==='passo'){ var k=ST.sel.id+':'+v, s=ST.feito[k]||''; ST.feito[k]= s===''?'ok':(s==='ok'?'no':''); render(); }
    else if (a==='voltar'){ voltar(); }
    else if (a==='codigos'){ VIEW='codigos'; render(); document.getElementById('gldBody').scrollTop=0; }
    else if (a==='copiar'){ copiar(el); }
  }
  function copiar(btn){
    var it=ST.sel; if(!it) return;
    var L=[]; var cx=ctxTxt(); if (cx) L.push('Aparelho: '+cx);
    L.push('Problema: '+it.t+' ('+it.id+')');
    L.push('Causas prováveis:'); (it.c||[]).forEach(function(c,i){ L.push((i+1)+'. '+c[0]); });
    var fe=[]; (it.v||[]).forEach(function(v,i){ var s=ST.feito[it.id+':'+i]; if (s) fe.push((s==='ok'?'[ok] ':'[falhou] ')+v[0]); });
    if (fe.length){ L.push('Verificações feitas:'); fe=fe.map(function(x){return '- '+x;}); L=L.concat(fe); }
    var txt=L.join('\n');
    function ok(){ btn.textContent='Copiado!'; setTimeout(function(){ btn.textContent='Copiar resumo (WhatsApp)'; },1800); }
    try { navigator.clipboard.writeText(txt).then(ok,function(){ prompt('Copie o resumo:',txt); }); } catch(err){ prompt('Copie o resumo:',txt); }
  }
  window.glDiagAbrir = function(){
    ensureUI();
    var d=document.getElementById('gld'); d.style.display='flex'; document.body.style.overflow='hidden';
    d.removeEventListener('change', onChange); d.addEventListener('change', onChange);
    if (!ST.marca){ var m=mem('marca'); if (m) ST.marca=m; }
    VIEW='home'; ST.sel=null;
    document.getElementById('gldBody').innerHTML='<div class="card">Carregando...</div>';
    var go=function(){ carregar(function(){ render(); }); };
    try { if (typeof ctApi==='function' && typeof CT!=='undefined' && !(CT.list&&CT.list.length)) ctApi({acao:'listar'}).then(go,go); else go(); } catch(e){ go(); }
  };
  /* atalho na barra azul para todos os perfis */
  var bar=document.getElementById('glBar');
  if (bar && !document.getElementById('glDiagLink')){
    var a=document.createElement('a'); a.id='glDiagLink'; a.href='#'; a.textContent='Diagnóstico';
    a.style.cssText='color:#fff;text-decoration:underline;cursor:pointer';
    a.addEventListener('click', function(ev){ ev.preventDefault(); window.glDiagAbrir(); });
    bar.appendChild(a);
  }
})();
