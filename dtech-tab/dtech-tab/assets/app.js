/* Admin interactions: rubric validation, LRN validation, and live progress. */
(function(){
document.querySelectorAll('.notice.auto-dismiss').forEach(notice=>setTimeout(()=>notice.remove(),2000));
const passwordToggle=document.querySelector('[data-password-toggle]');
if(passwordToggle){
  const password=document.getElementById(passwordToggle.getAttribute('aria-controls'));
  if(password)passwordToggle.addEventListener('click',()=>{
    const show=password.type==='password';
    password.type=show?'text':'password';
    passwordToggle.setAttribute('aria-label',show?'Hide password':'Show password');
    passwordToggle.setAttribute('aria-pressed',String(show));
  });
}
const rows=document.getElementById('rows');
if(rows){
  const form=document.getElementById('rubric'),tot=document.getElementById('total'),msg=document.getElementById('totalmsg'),btn=document.getElementById('saverubric'),add=document.getElementById('addrow');
  let weightWarning='';
  const weights=()=>[...rows.querySelectorAll('.w')];
  const sum=()=>weights().reduce((a,i)=>a+(parseFloat(i.value)||0),0);
  function calc(){
    const s=Math.round(sum()*100)/100,over=s>100.00001,exact=Math.abs(s-100)<0.005;
    tot.textContent=s.toFixed(2)+'%';tot.className=over?'bad':(exact?'ok':'');
    msg.className=over||weightWarning?'bad':'';
    msg.textContent=weightWarning||(over?'Total exceeds 100%. Reduce the weights before saving.':(exact?'Ready to save.':(100-s).toFixed(2)+'% remaining.'));
    weights().forEach(input=>{
      const others=weights().filter(other=>other!==input).reduce((a,other)=>a+(parseFloat(other.value)||0),0);
      input.max=Math.max(1,100-others).toFixed(2);
    });
    if(add)add.disabled=form.dataset.locked==='1'||over||s>=99.995;
    if(btn)btn.disabled=form.dataset.locked==='1'||over||!exact;
  }
  rows.addEventListener('input',e=>{
    if(!e.target.classList.contains('w')){calc();return;}
    const input=e.target,otherTotal=weights().filter(other=>other!==input).reduce((a,other)=>a+(parseFloat(other.value)||0),0),available=Math.max(0,100-otherTotal),value=parseFloat(input.value);
    if(Number.isFinite(value)&&value>available+0.00001){
      if(available>=1){input.value=available.toFixed(2);weightWarning='Auto-adjusted to '+available.toFixed(2)+'% remaining.';}
      else{input.value='1.00';weightWarning='Reduce other weights to leave at least 1.00% for this criterion.';}
    }
    else weightWarning='';
    calc();
  });
  rows.addEventListener('click',e=>{if(e.target.classList.contains('rm')&&rows.rows.length>1){e.target.closest('tr').remove();weightWarning='';calc();}});
  add.onclick=()=>{
    const last=rows.rows[rows.rows.length-1],t=last.cloneNode(true);
    t.querySelectorAll('input').forEach(i=>{i.value=i.name==='max[]'?'100':(i.name==='portion[]'?last.querySelector('[name="portion[]"]').value:'');});
    rows.appendChild(t);weightWarning='';calc();t.querySelector('[name="cname[]"]').focus();
  };
  if(form.dataset.locked==='1')form.querySelectorAll('input,button').forEach(x=>x.disabled=true);
  calc();
}
const lrn=document.getElementById('lrn-input');
if(lrn){
  const message=document.getElementById('lrn-message');
  const validate=()=>{
    const invalid=lrn.value!==''&&!/^[0-9]+$/.test(lrn.value);
    const text='LRN must contain digits 0-9 only. Leading zeros are allowed.';
    lrn.setCustomValidity(invalid?text:'');
    message.textContent=invalid?text:'Keep leading zeros if present.';
    message.classList.toggle('error',invalid);
  };
  lrn.addEventListener('input',validate);
  lrn.addEventListener('blur',validate);
  document.getElementById('contestant-form').addEventListener('submit',e=>{validate();if(!lrn.checkValidity()){e.preventDefault();lrn.reportValidity();}});
}
const box=document.getElementById('progress');
if(box){
  const esc=s=>String(s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
  const postUrl=box.dataset.postUrl||`event.php?id=${box.dataset.event}`;
  async function poll(){try{const d=await (await fetch('api/status.php?event_id='+box.dataset.event)).json();
    box.innerHTML='<table><thead><tr><th>Judge</th><th>Progress</th><th>Ballot</th><th></th></tr></thead><tbody>'+(d.judges||[]).map(j=>{
      const p=j.needed?Math.round(100*j.done/j.needed):0;
      return `<tr><td>${esc(j.full_name)}</td><td><div class="bar-meter"><i style="width:${p}%"></i></div><small>${j.done} of ${j.needed} scores</small></td><td>${j.is_locked?'<span class="tag closed">Locked '+esc(j.locked_at||'')+'</span>':'<span class="tag">Scoring</span>'}</td>
      <td class="r">${j.is_locked?`<form method="post" action="${esc(postUrl)}"><input type="hidden" name="_t" value="${box.dataset.token}"><input type="hidden" name="a" value="unlock"><input type="hidden" name="jid" value="${j.judge_id}"><button class="link">Unlock ballot</button></form>`:''}</td></tr>`}).join('')+'</tbody></table>';
  }catch(e){}}
  poll();setInterval(poll,5000);
}
const med=document.getElementById('medals');
if(med){const load=async()=>{try{const d=await (await fetch('api/status.php?event_id='+med.dataset.event)).json();
  med.innerHTML='<table><thead><tr><th>Team</th><th>G</th><th>S</th><th>B</th><th>Pts</th></tr></thead><tbody>'+(d.medals||[]).map(m=>`<tr><td>${m.contestant_name.replace(/</g,'&lt;')}</td><td>${m.g||0}</td><td>${m.s||0}</td><td>${m.b||0}</td><td>${m.pts||0}</td></tr>`).join('')+'</tbody></table>';}catch(e){}};load();setInterval(load,5000);}
})();
