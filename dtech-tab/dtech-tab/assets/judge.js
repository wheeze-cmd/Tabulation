/* Judge scorecard: validated debounced auto-save */
(function(){
const card=document.getElementById('card'),st=document.getElementById('savestate'),fin=document.getElementById('finalize');
const progressCount=document.getElementById('score-progress-count'),progressBar=document.getElementById('score-progress-bar');
const H={'Content-Type':'application/json','X-CSRF':card.dataset.token},timers={};let pending=0;
function total(tr){let t=0;tr.querySelectorAll('input').forEach(i=>{const v=parseFloat(i.value);if(!isNaN(v))t+=v/i.dataset.max*i.dataset.w;});tr.querySelector('.tot').textContent=t.toFixed(2);}
function state(c,t){st.className='saved '+c;st.textContent=t;}
function validate(i){
   const raw=i.value.trim(),max=parseFloat(i.dataset.max),v=parseFloat(raw);
   let msg='';
   if(raw==='')msg='This score is required.';
   else if(!/^(?:\d+(?:\.\d*)?|\.\d+)$/.test(raw)||!Number.isFinite(v))msg='Enter a valid decimal number.';
   else if(v<0||v>max)msg='Score must be from 0 to '+max+'.';
   i.classList.toggle('bad',!!msg&&raw!=='');i.classList.toggle('score-empty',!!msg&&raw==='');
   i.setAttribute('aria-invalid',msg?'true':'false');i.title=msg;
   return msg;
}
function updateProgress(){
   const inputs=[...card.querySelectorAll('tbody input')],filled=inputs.filter(i=>i.value.trim()!==''&&!i.classList.contains('bad')).length,totalCount=parseInt(card.dataset.scoreTotal,10)||0;
   if(progressCount)progressCount.textContent=filled+' / '+totalCount+' scores entered';
   if(progressBar){progressBar.style.width=(totalCount?Math.round(filled/totalCount*100):0)+'%';progressBar.parentElement.setAttribute('aria-valuenow',filled);}
}
function validateAll(){
   let invalid=0,empty=0;
   card.querySelectorAll('tbody input:not(:disabled)').forEach(i=>{const m=validate(i);if(m){invalid++;if(i.value.trim()==='')empty++;}});
   fin.disabled=card.dataset.locked==='1'||invalid>0||pending>0;
   if(invalid){
      const missing=empty?empty+' score'+(empty===1?'':'s')+' remaining':'';
      const invalidText=invalid>empty?(empty?' · ':'')+(invalid-empty)+' invalid':'';
      state('fail',missing+invalidText);
   }else if(pending)state('busy','Saving scores...');
   else state('',card.dataset.locked==='1'?'Ballot locked':'All scores saved');
   updateProgress();
   return invalid===0;
}
async function save(i){const tr=i.closest('tr');pending++;state('busy','Saving…');
  try{const r=await fetch('api/save_score.php',{method:'POST',headers:H,body:JSON.stringify({event_id:card.dataset.event,contestant_id:tr.dataset.c,criteria_id:i.dataset.k,raw_score:i.value})});
    const d=await r.json();if(!d.ok)throw new Error(d.error);i.classList.remove('bad');pending--;validateAll();}
  catch(e){pending--;i.classList.add('bad');validateAll();state('fail','Not saved: '+e.message);}}
card.querySelectorAll('tbody tr').forEach(total);
card.addEventListener('input',e=>{const i=e.target;if(i.tagName!=='INPUT')return;total(i.closest('tr'));
   const msg=validate(i);validateAll();if(msg&&i.value.trim()!=='')return;
   i.classList.remove('bad');state('busy','Saving…');clearTimeout(timers[i.dataset.k+i.closest('tr').dataset.c]);timers[i.dataset.k+i.closest('tr').dataset.c]=setTimeout(()=>save(i),600);});
validateAll();
fin.addEventListener('click',async()=>{if(pending||!validateAll())return alert('Fix all invalid or missing scores before finalizing.');
  if(!confirm('Finalize and lock your ballot? You will not be able to edit scores afterwards.'))return;
  const d=await (await fetch('api/lock.php',{method:'POST',headers:H,body:JSON.stringify({event_id:card.dataset.event})})).json();
  if(d.ok)location.reload();else alert(d.error||'Could not lock the ballot.');});
})();
