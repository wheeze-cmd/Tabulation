/* Public, read-only stage display. */
const scr=document.getElementById('screen'),ttl=document.getElementById('title');
const esc=s=>String(s??'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
let renderedMode='',renderedData='',previousReveal=null,winnerLayoutCount=0;

function celebrate(){
  if(window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
  const canvas=document.createElement('canvas'),ctx=canvas.getContext('2d');
  if(!ctx)return;
  canvas.className='confetti-layer';canvas.setAttribute('aria-hidden','true');document.body.appendChild(canvas);
  const ratio=Math.min(window.devicePixelRatio||1,2),colors=['#FFD700','#FFFFFF','#000098'];
  let width=window.innerWidth,height=window.innerHeight;
  const resize=()=>{width=window.innerWidth;height=window.innerHeight;canvas.width=width*ratio;canvas.height=height*ratio;canvas.style.width=width+'px';canvas.style.height=height+'px';ctx.setTransform(ratio,0,0,ratio,0,0);};
  resize();window.addEventListener('resize',resize);
  const particles=Array.from({length:90},()=>({
    x:Math.random()*width,y:-Math.random()*height*.35,
    vx:(Math.random()-.5)*2.2,vy:2+Math.random()*3,
    size:4+Math.random()*5,rotation:Math.random()*Math.PI,
    spin:(Math.random()-.5)*.12,color:colors[Math.floor(Math.random()*colors.length)]
  }));
  const started=performance.now(),duration=3200;
  function frame(now){
    const elapsed=now-started;ctx.clearRect(0,0,width,height);
    particles.forEach(p=>{
      p.x+=p.vx;p.y+=p.vy;p.rotation+=p.spin;
      ctx.save();ctx.translate(p.x,p.y);ctx.rotate(p.rotation);
      ctx.fillStyle=p.color;ctx.globalAlpha=Math.max(0,1-elapsed/duration);
      ctx.fillRect(-p.size/2,-p.size/2,p.size,p.size*.62);ctx.restore();
    });
    if(elapsed<duration)requestAnimationFrame(frame);
    else{window.removeEventListener('resize',resize);canvas.remove();}
  }
  requestAnimationFrame(frame);
}

function updateWinnerLayout(count){
  winnerLayoutCount=count;
  const compact=count>3;
  scr.classList.toggle('winners-visible',compact);
  if(!compact){
    ['--stage-header-height','--winner-columns','--winner-rows','--winner-scale'].forEach(property=>scr.style.removeProperty(property));
    return;
  }
  const header=document.querySelector('.stage header');
  if(header)scr.style.setProperty('--stage-header-height',header.getBoundingClientRect().height+'px');
  const width=Math.max(1,scr.clientWidth),height=Math.max(1,scr.clientHeight);
  const columns=Math.min(count,Math.max(1,Math.ceil(Math.sqrt(count*width/height))));
  scr.style.setProperty('--winner-columns',columns);
  scr.style.setProperty('--winner-rows',Math.ceil(count/columns));
  scr.style.setProperty('--winner-scale',Math.min(1,Math.sqrt(4/count)));
}

window.addEventListener('resize',()=>{if(winnerLayoutCount>3)updateWinnerLayout(winnerLayoutCount);});

function renderWinners(winners){
  const compact=winners.length>3;
  updateWinnerLayout(winners.length);
  scr.innerHTML='<div class="podium'+(compact?' tied-winners':'')+'">'+winners.map(w=>`<div class="r${Number(w.rank)}">
    <span class="place">${Number(w.rank)===1?'FIRST PLACE':Number(w.rank)===2?'SECOND PLACE':'THIRD PLACE'}</span>
    ${compact?'':`<img src="${esc(w.picture||'assets/logo.png?v=3')}" alt="${esc(w.name)} portrait">`}
    <b title="${esc(w.name)}">${esc(w.name)}</b><small title="Entry ${esc(w.no)} · ${esc(w.section||'No section')} · ${Number(w.score).toFixed(2)}">Entry ${esc(w.no)} &middot; ${esc(w.section||'No section')}<br><strong>${Number(w.score).toFixed(2)}</strong></small>
  </div>`).join('')+'</div>';
  renderedMode='winners';
}

function clearWinnerLayout(){updateWinnerLayout(0);}

function renderSportsPodium(winners){
  const compact=winners.length>3;
  const singleWinner=winners.length===1?' single-winner':'';
  return '<section class="sports-awards'+(compact?' tied-sports-awards':'')+'"><h2>Top 3 Teams</h2><div class="podium sports-podium'+(compact?' tied-winners':'')+singleWinner+'">'+winners.map(w=>{
    const rank=Number(w.rank),place=rank===1?'FIRST PLACE':rank===2?'SECOND PLACE':'THIRD PLACE';
    return `<div class="r${rank}">
      <span class="place">${place}</span><b>${esc(w.name)}</b>
      <span class="sports-medals">
        <i class="gold">Gold ${Number(w.gold)||0}</i>
        <i class="silver">Silver ${Number(w.silver)||0}</i>
        <i class="bronze">Bronze ${Number(w.bronze)||0}</i>
      </span>
      <small class="sports-points"><strong>${Number(w.points)||0}</strong> points</small>
    </div>`;
  }).join('')+'</div></section>';
}

function renderSportsStandings(medals){
  return '<section class="sports-full-standings"><h2>Full standings</h2><table class="sports-standings-table"><thead><tr><th>Rank</th><th>Team / section</th><th>Gold</th><th>Silver</th><th>Bronze</th><th>Points</th></tr></thead><tbody>'+
    medals.map((m,i)=>`<tr><td>${i+1}</td><td>${esc(m.contestant_name)}</td><td>${m.g||0}</td><td>${m.s||0}</td><td>${m.b||0}</td><td>${m.pts||0}</td></tr>`).join('')+
    '</tbody></table></section>';
}

async function tick(){
  try{
    const response=await fetch('api/status.php?event_id='+encodeURIComponent(scr.dataset.event));
    if(!response.ok)throw new Error('Stage display status could not be loaded.');
    const d=await response.json();
    if(!d.event){
      if(renderedMode!=='empty'){clearWinnerLayout();scr.innerHTML='<p class="wait">No event is live yet.</p>';renderedMode='empty';}
      return;
    }
    ttl.textContent=d.event.title;
    const revealed=!!d.event.reveal,wasRevealed=previousReveal===true;
    if(d.event.type==='Sports_Tournament'){
      const medals=d.medals||[],top3=d.top3||[],hasWinners=revealed&&top3.length>0;
      const signature=JSON.stringify([revealed,medals,top3]),mode=hasWinners?'sports-winners':'sports';
      if(renderedMode!==mode||renderedData!==signature){
        updateWinnerLayout(hasWinners?top3.length:0);
        scr.innerHTML=(hasWinners?renderSportsPodium(top3):'')+renderSportsStandings(medals);
        renderedMode=mode;renderedData=signature;
        if(hasWinners&&!wasRevealed)celebrate();
      }
      previousReveal=revealed;return;
    }
    if(revealed&&d.top3&&d.top3.length){
      const signature=JSON.stringify(d.top3.map(w=>[w.rank,w.no,w.name,w.section,w.picture,w.score]));
      if(renderedMode!=='winners'||renderedData!==signature){
        renderWinners(d.top3);renderedData=signature;
        if(!wasRevealed)celebrate();
      }
      previousReveal=revealed;return;
    }
    const signature=JSON.stringify(d.judges||[]);
    if(renderedMode!=='judges'||renderedData!==signature){
      clearWinnerLayout();
      scr.innerHTML='<table><thead><tr><th>Judge</th><th>Scores entered</th><th>Ballot</th></tr></thead><tbody>'+(d.judges||[]).map(j=>`<tr><td>${esc(j.full_name)}</td><td>${j.done} of ${j.needed}</td><td>${j.is_locked?'Finalized &#10003;':'Scoring&hellip;'}</td></tr>`).join('')+'</tbody></table>';
      renderedMode='judges';renderedData=signature;
    }
    previousReveal=revealed;
  }catch(e){}
}
tick();setInterval(tick,5000);
