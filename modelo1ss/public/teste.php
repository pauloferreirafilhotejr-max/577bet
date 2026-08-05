<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Compartilhar para Liberar Cupons</title>
<style>
  :root{
    --bg:#0b0f1a;--card:#131b2b;--muted:#a9b4c6;--text:#e9eef6;--accent:#00e676;--line:#223150;
  }
  *{box-sizing:border-box}body{margin:0;background:radial-gradient(1200px 600px at 50% -10%,#1b2744 0%,var(--bg) 55%);color:var(--text);
    font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,"Helvetica Neue",Arial}
  .wrap{min-height:100dvh;display:grid;place-items:center;padding:24px}
  .card{width:100%;max-width:560px;background:linear-gradient(180deg,#162139 0%,var(--card) 100%);
    border:1px solid var(--line);border-radius:18px;padding:24px;box-shadow:0 10px 40px rgba(0,0,0,.35)}
  h1{margin:0 0 10px;font-weight:800}p{margin:8px 0;color:var(--muted);line-height:1.55}
  .btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;
    padding:14px 16px;border-radius:12px;border:1px solid var(--line);background:#0f1627;color:#eaf2ff;
    font-weight:700;text-decoration:none;cursor:pointer}
  .btn.whats{background:linear-gradient(180deg,#0fb66b,#059a5a);border-color:#0b8f59}
  .btn.primary{background:linear-gradient(180deg,#17c77f,#0ebc73);border-color:#0aa864}
  .grid{display:grid;gap:10px;grid-template-columns:1fr}
  .muted{color:var(--muted);font-size:13px}
  .hidden{display:none}
  .hr{height:1px;background:var(--line);margin:16px 0}
  /* “PAPE APP” (popup tipo app) */
  .sheet{position:fixed;inset:0;background:rgba(0,0,0,.55);display:none;align-items:flex-end;z-index:50}
  .sheet.open{display:flex}
  .sheet .panel{width:100%;max-width:640px;margin:0 auto;background:#0f1627;border-top-left-radius:18px;border-top-right-radius:18px;
    border:1px solid var(--line);padding:18px 18px 20px;box-shadow:0 -10px 40px rgba(0,0,0,.4)}
  .row{display:flex;gap:12px;flex-wrap:wrap}
  .badge{font-size:12px;padding:6px 10px;border-radius:999px;background:#0d1527;border:1px solid var(--line);color:#b8c5d8}
  /* “Tela de cupons” */
  .coupon{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 14px;border:1px dashed #345;
    border-radius:12px;background:#101a2d}
  code{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;background:#0f1627;padding:2px 6px;border-radius:6px;border:1px solid var(--line)}
</style>
</head>
<body>
<div class="wrap">
  <!-- TELA 1: Compartilhamento -->
  <main class="card" id="screen-share">
    <span class="badge">🎯 Passo 1</span>
    <h1>Compartilhe no WhatsApp</h1>
    <p>Para liberar seus <b>cupons</b>, compartilhe a mensagem com <b>5</b> contatos ou grupos no WhatsApp.</p>
    <div class="hr"></div>
    <div class="grid">
      <button class="btn whats" id="btn-open-sheet">🟢 Compartilhar agora</button>
      <button class="btn" id="btn-copy">📋 Copiar texto</button>
      <span class="muted">*Ao retornar do WhatsApp, a página muda automaticamente para a tela de cupons.</span>
    </div>
  </main>

  <!-- TELA 2: Cupons -->
  <main class="card hidden" id="screen-coupons">
    <span class="badge">🎉 Passo 2</span>
    <h1>Seus cupons estão liberados</h1>
    <p>Use os códigos abaixo na página do cassino para resgatar.</p>
    <div id="coupon-list" class="grid" style="margin-top:12px;"></div>
    <div class="hr"></div>
    <div class="row">
      <a class="btn primary" id="btn-go" href="#" target="_self">🎰 Ir para a roleta</a>
      <button class="btn" id="btn-copy-coupons">📋 Copiar todos</button>
    </div>
    <p class="muted">Dica: salve os códigos. Eles ficam guardados neste dispositivo.</p>
  </main>
</div>

<!-- PAPE APP (Popup tipo app) -->
<div class="sheet" id="sheet">
  <div class="panel">
    <div class="row" style="justify-content:space-between;align-items:center;margin-bottom:6px">
      <span class="badge">WhatsApp</span>
      <button class="btn" id="btn-close-sheet">✕ Fechar</button>
    </div>
    <h3 style="margin:8px 0 4px">Enviar mensagem</h3>
    <p class="muted" style="margin:0 0 10px">Toque em <b>Abrir WhatsApp</b>, selecione os contatos/grupos e envie.</p>
    <div class="grid">
      <a class="btn whats" id="btn-open-whatsapp" href="#" target="_blank" rel="noopener">🟢 Abrir WhatsApp</a>
      <button class="btn" id="btn-i-sent">✅ Já enviei</button>
    </div>
  </div>
</div>

<script>
  /************ CONFIG ************/
  const REQUIRED = 5; // quantidade “ideal” para instrução (não tem verificação real do WhatsApp)
  const REDIRECT_URL = "https://seu-cassino.com/roleta?from=coupons";
  const SHARE_TEXT = `🔥 Giro liberado no cassino! Entra pelo meu link e garante bônus:

👉 https://seu-cassino.com/convite
💸 PIX instantâneo • 🏧 Saque rápido • 🎁 Missões diárias

*Vai perder?*`;

  const COUPON_COUNT = 3;  // quantos cupons gerar
  const STORAGE_COUPONS = "coupons_v1";
  const STORAGE_UNLOCK  = "share_unlocked_v1";

  /************ ELEMENTOS ************/
  const sheet       = document.getElementById('sheet');
  const btnOpenSheet= document.getElementById('btn-open-sheet');
  const btnCloseSheet= document.getElementById('btn-close-sheet');
  const btnOpenWA   = document.getElementById('btn-open-whatsapp');
  const btnISent    = document.getElementById('btn-i-sent');
  const btnCopy     = document.getElementById('btn-copy');

  const screenShare = document.getElementById('screen-share');
  const screenCoupons = document.getElementById('screen-coupons');
  const listEl      = document.getElementById('coupon-list');
  const btnGo       = document.getElementById('btn-go');
  const btnCopyCoupons = document.getElementById('btn-copy-coupons');

  /************ HELPERS ************/
  const waLink = "https://wa.me/?text=" + encodeURIComponent(SHARE_TEXT);

  function openSheet(){ sheet.classList.add('open'); }
  function closeSheet(){ sheet.classList.remove('open'); }

  function randCode(len=10){
    const dict = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
    let s=""; for(let i=0;i<len;i++) s+=dict[Math.floor(Math.random()*dict.length)];
    return s;
  }

  function generateCoupons(n=COUPON_COUNT){
    const arr = Array.from({length:n}, ()=> "LB-" + randCode(6) + "-" + randCode(4));
    localStorage.setItem(STORAGE_COUPONS, JSON.stringify(arr));
    return arr;
  }
  function getCoupons(){
    try{ return JSON.parse(localStorage.getItem(STORAGE_COUPONS)||"[]"); }catch(e){return []}
  }
  function ensureCoupons(){
    let c = getCoupons();
    if(!c.length) c = generateCoupons(COUPON_COUNT);
    return c;
  }

  function showCoupons(){
    screenShare.classList.add('hidden');
    screenCoupons.classList.remove('hidden');
    const coupons = ensureCoupons();
    listEl.innerHTML = coupons.map(c => `
      <div class="coupon">
        <code>${c}</code>
        <button class="btn" data-code="${c}">Copiar</button>
      </div>
    `).join("");
    btnGo.href = REDIRECT_URL;

    // copiar individual
    listEl.querySelectorAll('button[data-code]').forEach(b=>{
      b.addEventListener('click', async ()=>{
        const code = b.getAttribute('data-code');
        try{ await navigator.clipboard.writeText(code); b.textContent="✅ Copiado"; setTimeout(()=>b.textContent="Copiar",1500);}catch(e){ alert(code); }
      });
    });
  }

  function unlockAndShow(){
    localStorage.setItem(STORAGE_UNLOCK, "1");
    showCoupons();
  }

  /************ FLUXO ************/
  // Se já desbloqueou antes
  if(localStorage.getItem(STORAGE_UNLOCK)==="1"){ showCoupons(); }

  btnOpenSheet.addEventListener('click', openSheet);
  btnCloseSheet.addEventListener('click', closeSheet);

  // Abrir WhatsApp de dentro do “pape app”
  btnOpenWA.addEventListener('click', ()=>{
    const win = window.open(waLink, "_blank", "noopener");
    // Quando o usuário voltar para a aba, pedimos uma confirmação rápida:
    const poll = setInterval(()=>{
      if(document.hasFocus()){
        clearInterval(poll);
        setTimeout(async ()=>{
          const ok = confirm("Você enviou a mensagem no WhatsApp?");
          if(ok){ closeSheet(); unlockAndShow(); }
        }, 200);
      }
    }, 600);
  });

  // Botão “já enviei” (caso o navegador bloqueie a abertura do WhatsApp)
  btnISent.addEventListener('click', ()=>{ closeSheet(); unlockAndShow(); });

  // Copiar mensagem (plano B)
  btnCopy.addEventListener('click', async ()=>{
    try{
      await navigator.clipboard.writeText(SHARE_TEXT + "\n\n" + window.location.href);
      btnCopy.textContent="✅ Texto copiado";
      setTimeout(()=>btnCopy.textContent="📋 Copiar texto", 1800);
    }catch(e){ alert("Copie manualmente:\n\n"+SHARE_TEXT); }
  });

  // Copiar todos os cupons
  btnCopyCoupons.addEventListener('click', async ()=>{
    const all = ensureCoupons().join("\n");
    try{ await navigator.clipboard.writeText(all); btnCopyCoupons.textContent="✅ Copiado"; setTimeout(()=>btnCopyCoupons.textContent="📋 Copiar todos",1500);}
    catch(e){ alert(all); }
  });
</script>
</body>
</html>
