/* Judge scorecard: validated debounced auto-save */
(function(){
const card=document.getElementById('card'),st=document.getElementById('savestate'),fin=document.getElementById('finalize');
const progressCount=document.getElementById('score-progress-count'),progressBar=document.getElementById('score-progress-bar');
const H={'Content-Type':'application/json','X-CSRF':card.dataset.token},timers={},saveQueues={};let pending=0,finalizing=false;
function total(tr){let t=0;tr.querySelectorAll('input').forEach(i=>{const v=parseFloat(i.value);if(!isNaN(v))t+=v/i.dataset.max*i.dataset.w;});tr.querySelector('.tot').textContent=t.toFixed(2);}
function state(c,t){st.className='saved '+c;st.textContent=t;}
function cellKey(i){return i.dataset.k+':'+i.closest('tr').dataset.c;}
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
   const inputs=[...card.querySelectorAll('tbody input')],filled=inputs.filter(i=>i.value.trim()!==''&&!i.classList.contains('bad')&&!i.classList.contains('save-failed')).length,totalCount=parseInt(card.dataset.scoreTotal,10)||0;
   if(progressCount)progressCount.textContent=filled+' / '+totalCount+' scores entered';
   if(progressBar){progressBar.style.width=(totalCount?Math.round(filled/totalCount*100):0)+'%';progressBar.parentElement.setAttribute('aria-valuenow',filled);}
}
function validateAll(){
   let invalid=0,empty=0;
   card.querySelectorAll('tbody input:not(:disabled)').forEach(i=>{const m=validate(i);if(m){invalid++;if(i.value.trim()==='')empty++;}});
   const queued=Object.keys(timers).length>0;
   const failed=card.querySelectorAll('tbody input.save-failed').length;
   fin.disabled=card.dataset.locked==='1'||invalid>0||failed>0||pending>0||queued||finalizing;
   if(invalid){
      const missing=empty?empty+' score'+(empty===1?'':'s')+' remaining':'';
      const invalidText=invalid>empty?(empty?' · ':'')+(invalid-empty)+' invalid':'';
      state('fail',missing+invalidText);
   }else if(failed)state('fail',failed+' score save failed. Edit the score to retry.');
   else if(pending||queued)state('busy','Saving scores...');
   else state('',card.dataset.locked==='1'?'Ballot locked':'All scores saved');
   updateProgress();
   return invalid===0&&failed===0;
}
async function save(i){const tr=i.closest('tr'),key=cellKey(i),raw=i.value;pending++;state('busy','Saving…');
  const previous=saveQueues[key]||Promise.resolve();
  const request=previous.then(async()=>{const r=await fetch('api/save_score.php',{method:'POST',headers:H,body:JSON.stringify({event_id:card.dataset.event,contestant_id:tr.dataset.c,criteria_id:i.dataset.k,raw_score:raw})});
    const d=await r.json();if(!d.ok)throw new Error(d.error);});
  const queue=request.then(()=>undefined,()=>undefined);saveQueues[key]=queue;
  let error=null;
  try{await request;if(i.value===raw){i.classList.remove('bad','save-failed');}}
  catch(e){error=e;}
  finally{pending--;if(saveQueues[key]===queue)delete saveQueues[key];if(error&&i.value===raw)i.classList.add('save-failed');validateAll();if(error&&i.value===raw)state('fail','Not saved: '+error.message);}}
card.querySelectorAll('tbody tr').forEach(total);
card.addEventListener('input',e=>{const i=e.target;if(i.tagName!=='INPUT')return;total(i.closest('tr'));
   const key=cellKey(i);clearTimeout(timers[key]);delete timers[key];
   const msg=validate(i);if(msg&&i.value.trim()!==''){validateAll();return;}
   i.classList.remove('bad','save-failed');state('busy','Saving…');timers[key]=setTimeout(()=>{delete timers[key];save(i);},600);validateAll();});
validateAll();
fin.addEventListener('click',async()=>{if(finalizing)return;if(pending||Object.keys(timers).length)return alert('Wait for all score changes to save before finalizing.');
  if(!validateAll())return alert('Fix all invalid or missing scores before finalizing.');
  if(!confirm('Finalize and lock your ballot? You will not be able to edit scores afterwards.'))return;
  finalizing=true;fin.disabled=true;const inputs=[...card.querySelectorAll('tbody input:not(:disabled)')];inputs.forEach(i=>i.disabled=true);
  let lockError=null;
  try{const r=await fetch('api/lock.php',{method:'POST',headers:H,body:JSON.stringify({event_id:card.dataset.event})});const d=await r.json();
    if(!r.ok||!d.ok)throw new Error(d.error||'Could not lock the ballot.');location.reload();}
  catch(e){lockError=e;alert(e.message);}
  finally{inputs.forEach(i=>i.disabled=false);finalizing=false;validateAll();if(lockError)state('fail',lockError.message);}});
})();
