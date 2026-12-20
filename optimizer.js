(()=>{'use strict';const workerUrl=new URL("decoder.js?v=1.0.4",document.currentScript.src), c=plioConfig, originals=new WeakMap();const msg=(ja,en)=>c.ja?ja:en;const fail=()=>new Error(msg('画像を安全に最適化できません。画像を変更してください。','Cannot safely optimize image. Choose another image.'));const image=f=>/\.(jpe?g|png|gif|webp|heic|heif)$/i.test(f.name);const heic=f=>/\.hei[cf]$/i.test(f.name);const jpeg=f=>/\.jpe?g$/i.test(f.name);const png=f=>/\.png$/i.test(f.name);const fields=form=>[...form.querySelectorAll('input[type=file]')].filter(x=>!x.disabled);const previews=new WeakMap();
function status(form,text,kind='progress',rows=[]){
 let el=form.querySelector('.plio-status');if(!el){el=document.createElement('div');el.className='plio-status';el.setAttribute('role','status');el.setAttribute('aria-live','polite');}
 const inputs=fields(form);const active=inputs.filter(x=>(originals.get(x)||[...x.files]).some(image));const input=active[active.length-1]||inputs[inputs.length-1];
 if(input){const wrap=input.closest('.wpcf7-form-control-wrap');const layout=input.closest('.kt-form-width');let anchor=wrap||input;if(layout){while(anchor.parentElement&&anchor.parentElement!==layout&&layout.contains(anchor.parentElement))anchor=anchor.parentElement;}else{const label=input.closest('label');const paragraph=input.closest('p');anchor=paragraph||label||anchor;}if(anchor.nextElementSibling!==el)anchor.after(el);}else if(!el.parentNode){const submit=form.querySelector('input[type="submit"],button[type="submit"]');if(submit)submit.before(el);else form.append(el);}
 for(const url of previews.get(form)||[])URL.revokeObjectURL(url);const urls=[];previews.set(form,urls);el.replaceChildren();el.dataset.state=kind;el.hidden=!text;
 if(!text)return;const heading=document.createElement('div');heading.className='plio-heading';heading.textContent=text;el.append(heading);
 if(!rows.length)return;let before=0,after=0;const list=document.createElement('div');list.className='plio-results';
 for(const [i,r] of rows.entries()){before+=r.source.size;after+=r.out.size;const row=document.createElement('div');row.className='plio-result';
 const img=document.createElement('img');img.className='plio-preview';img.alt=msg('画像','Image')+' '+(i+1);const url=URL.createObjectURL(r.out);urls.push(url);img.src=url;img.addEventListener('error',()=>{img.hidden=true;},{once:true});row.append(img);
 const label=document.createElement('span');label.textContent=`${msg('画像','Image')} ${i+1}: ${mb(r.source.size)} → ${mb(r.out.size)}`;row.append(label);list.append(row);}
 el.append(list);const total=document.createElement('div');total.className='plio-total';total.textContent=`${msg('合計','Total')}: ${mb(before)} → ${mb(after)}`;el.append(total);const rate=document.createElement('div');rate.textContent=`${msg('容量削減率','Size reduction')}: ${before?((1-after/before)*100).toFixed(1):'0.0'}%`;el.append(rate);
}
const mb=n=>(n/1000000).toFixed(3)+' MB';

function allowed(input,ext,mime){const a=input.accept.toLowerCase().split(',').map(x=>x.trim()).filter(Boolean);return !a.length||a.includes('.'+ext)||a.includes(mime)||a.includes('image/*')||(ext==='jpg'&&a.includes('.jpeg'));}
// Read dimensions before decoding JPEG/PNG; unknown formats are not decoded except native HEIC.
async function dimensions(f){const b=new Uint8Array(await f.slice(0,Math.min(f.size,1048576)).arrayBuffer());const d=new DataView(b.buffer);if(png(f)&&b.length>=24&&d.getUint32(0)===0x89504e47&&d.getUint32(4)===0x0d0a1a0a)return [d.getUint32(16),d.getUint32(20)];if(jpeg(f)&&b[0]===255&&b[1]===216){let p=2;while(p+8<b.length){if(b[p++]!==255)break;while(b[p]===255)p++;const m=b[p++];if(m===218||m===217)break;const n=d.getUint16(p);if(n<2||p+n>b.length)break;if([192,193,194,195,197,198,199,201,202,203,205,206,207].includes(m))return [d.getUint16(p+5),d.getUint16(p+3)];p+=n;}}return null;}
function bounded(promise,deadline,stage,dispose){return new Promise((resolve,reject)=>{let expired=false;const timer=setTimeout(()=>{expired=true;reject(new Error(stage+'：'+msg('処理時間を超過しました。','Timed out.')));},Math.max(0,deadline-Date.now()));Promise.resolve(promise).then(v=>{clearTimeout(timer);if(expired){if(dispose)dispose(v);return;}resolve(v);},e=>{clearTimeout(timer);if(!expired)reject(new Error(stage+'：'+(e?.message||String(e))));});});}
const encode=(canvas,type,q)=>new Promise((resolve,reject)=>canvas.toBlob(b=>b?resolve(b):reject(new Error(msg('画像エンコード結果が空です。','Empty encoder result.'))),type,q));
const pause=()=>new Promise(r=>setTimeout(r,0));
function checkTime(deadline){if(Date.now()>=deadline)throw new Error(msg('処理時間を超過しました。','Processing timed out.'));}
async function inspectImage(f){
 const bytes=await f.slice(0,4096).arrayBuffer();
 const d=new DataView(bytes), str=String.fromCharCode(...new Uint8Array(bytes));
 const mime=f.type.toLowerCase();
 if(heic(f)){
  const n=d.byteLength>=16?d.getUint32(0):0;
  const brands=[str.slice(8,12)];
  for(let i=16;i+4<=Math.min(n,str.length);i+=4)brands.push(str.slice(i,i+4));
  if(n>=16&&n<=f.size&&str.slice(4,8)==='ftyp'&&brands.some(b=>/^(hei[csxm]|mif1|msf1)$/.test(b))&&!brands.includes('avif')&&(!mime||/^(image\/hei[cf](-sequence)?|application\/octet-stream)$/.test(mime)))return;
 } else {
  const actual=str.startsWith('\xff\xd8\xff')?'jpeg':str.startsWith('\x89PNG\r\n\x1a\n')?'png':/^GIF8[79]a/.test(str)?'gif':str.startsWith('RIFF')&&str.slice(8,12)==='WEBP'?'webp':'';
  if(actual&&actual===f.name.split('.').pop().toLowerCase().replace(/^jpg$/,'jpeg')&&(!mime||mime==='image/'+actual||mime==='application/octet-stream'||(actual==='jpeg'&&mime==='image/jpg')))return;
 }
 throw new Error(msg('画像の形式と拡張子を確認してください。','Check the image format and extension.'));
}
async function decodePhoto(file,input,deadline){
 if(!allowed(input,'jpg','image/jpeg'))throw new Error(msg('この欄では変換後のJPEGを添付できません。','This field does not accept JPEG output.'));
 let worker;
 try {
  worker=new Worker(workerUrl);
  const result=await bounded(new Promise((resolve,reject)=>{
   worker.onmessage=e=>resolve(e.data);
   worker.onerror=reject;
   worker.postMessage({file,limit:Math.min(c.pixels,50000000)});
  }),deadline,'HEIC');
  if(result.bitmap)return result.bitmap;
 } catch {} finally {worker?.terminate();}
 throw new Error(msg('HEIC・HEIFを変換できません。小さい画像かJPEGを選んでください。','HEIC/HEIF conversion failed. Choose a smaller photo or JPEG.'));
}

async function optimize(f,input,target,deadline,progress){
 const started=Date.now(), report=t=>progress(t+` / ${((Date.now()-started)/1000).toFixed(1)}s`);
 report(msg('容量確認','Size check'));if(f.size>c.original||target<=0)throw fail();await inspectImage(f);if(!heic(f)&&f.size<=target)return f;
 if(!jpeg(f)&&!png(f)&&!heic(f))throw fail();
 const dim=heic(f)?[1,1]:await bounded(dimensions(f),deadline,msg('画像情報','Image header'));
 if(!dim||!dim[0]||!dim[1]||dim[0]*dim[1]>c.pixels)throw new Error(msg('画像の画素数または形式が処理範囲外です。','Unsupported dimensions or format.'));
 report(msg('画像の読み込み','Decoding image'));
 const bitmap=heic(f)?await decodePhoto(f,input,deadline):await bounded(createImageBitmap(f),deadline,msg('画像読み込み','Decode'),b=>b.close());
 const canvas=document.createElement('canvas');
 try{
 const max=Math.max(bitmap.width,bitmap.height);let type=png(f)?'image/png':'image/jpeg', fallback=false;
 let edge=Math.min(max,c.edge),floor=Math.min(edge,c.floor);const hardFloor=Math.min(edge,512);
 if(!allowed(input,png(f)?'png':'jpg',type))throw new Error(msg('出力形式が許可されていません。','Output format not allowed.'));
 while(true){
 checkTime(deadline);canvas.width=canvas.height=1;canvas.width=Math.max(1,Math.round(bitmap.width*edge/max));canvas.height=Math.max(1,Math.round(bitmap.height*edge/max));
 const ctx=canvas.getContext('2d');if(!ctx)throw new Error(msg('Canvasを確保できません。','Canvas unavailable.'));if(type==='image/jpeg'&&(png(f)||heic(f))){ctx.fillStyle='#fff';ctx.fillRect(0,0,canvas.width,canvas.height);}ctx.drawImage(bitmap,0,0,canvas.width,canvas.height);
 let last=0;
 for(const q of (type==='image/png'?[c.quality]:[...new Set(fallback?[c.minimum,60,40]:[c.quality,c.minimum])].sort((a,b)=>b-a))){
 checkTime(deadline);report(msg('圧縮中','Encoding')+` ${canvas.width}×${canvas.height}${type==='image/jpeg'?` / ${q}%`:''}`);await pause();
 const b=await bounded(encode(canvas,type,q/100),deadline,msg('画像圧縮','Encoding'));checkTime(deadline);
 if(b.type!==type)throw new Error(msg('画像形式の変換に失敗しました。','Unexpected encoded format.'));
 last=b.size;report(msg('圧縮結果','Encoded')+` ${(last/1000000).toFixed(3)} MB / ${(target/1000000).toFixed(3)} MB`);await pause();
 if(last<=target)return new File([b],f.name.replace(/\.[^.]+$/,type==='image/png'?'.png':'.jpg'),{type,lastModified:f.lastModified});
 }
 if(edge<=floor){
 if(!fallback){fallback=true;floor=hardFloor;if(type==='image/png'&&allowed(input,'jpg','image/jpeg'))type='image/jpeg';continue;}
 throw new Error(msg('容量上限に収められませんでした。別の画像を選択してください。','Cannot fit the size limit. Choose another image.'));
 }
 edge=Math.max(floor,Math.floor(edge*Math.min(.85,Math.sqrt(target/last)*.95)));canvas.width=canvas.height=1;await pause();
 }
 }finally{bitmap.close();canvas.width=canvas.height=1;}
}
const states=new WeakMap();
function state(form){if(!states.has(form))states.set(form,{revision:0,queue:Promise.resolve(),ready:false,pending:false});return states.get(form);}
function transfer(input,files){const dt=new DataTransfer();files.forEach(f=>dt.items.add(f));input.files=dt.files;}
async function prepare(form,st,rev){
 if(rev!==st.revision)return false;
 const snapshots=fields(form).map(x=>({x,source:originals.get(x)||[...x.files]}));
 let count=0,other=0,all=0;
 for(const s of snapshots)for(const f of s.source){all++;if(image(f))count++;else other+=f.size;}
 if(count>c.count||(c.files>0&&all>c.files))throw fail();
 const budget=Math.min(c.total,c.post-262144-other);if(budget<0)throw fail();
 const deadline=Date.now()+c.timeout*1000, outputs=[];let index=0;const report=[];const size=f=>(f.size/1000000).toFixed(3)+" MB";
 for(const s of snapshots){const target=Math.floor(Math.min(c.individual,c.upload,Number(s.x.dataset.plioLimit)||1048576,budget/Math.max(1,count)));const fs=[];for(const f of s.source){if(rev!==st.revision)return false;checkTime(deadline);if(image(f)){index++;const prefix=`${msg('画像','Image')} ${index}/${count} (${size(f)} → ${ (target/1000000).toFixed(3)} MB ${msg('以下','max')})`;const progress=stage=>{if(rev===st.revision)status(form,prefix+'：'+stage);};const out=await optimize(f,s.x,target,deadline,progress);fs.push(out);report.push({source:f,out});}else fs.push(f);}outputs.push(fs);}
 if(rev!==st.revision)return false;checkTime(deadline);
 // Construct all transfers before modifying inputs.
 const transfers=outputs.map((fs,i)=>{const current=[...snapshots[i].x.files];if(fs.length===current.length&&fs.every((f,j)=>f===current[j]))return null;const dt=new DataTransfer();fs.forEach(f=>dt.items.add(f));return dt;});
 transfers.forEach((dt,i)=>{if(dt)snapshots[i].x.files=dt.files;});
 for(let i=0;i<snapshots.length;i++){const actual=[...snapshots[i].x.files], expected=outputs[i];if(actual.length!==expected.length||actual.some((f,j)=>f.size!==expected[j].size||f.name!==expected[j].name||f.type!==expected[j].type))throw new Error(msg('圧縮済み画像を添付欄に設定できませんでした。','Could not install optimized attachment.'));}
 st.ready=true;status(form,count?msg('画像の確認・最適化が完了しました。','Images ready.'): '', 'success',report);
 // Notify CF7 and other listeners only after the optimized files are installed.
 for(const s of snapshots){const event=new Event('change',{bubbles:true});synthetic.add(event);s.x.dispatchEvent(event);}
 return true;
}
const synthetic=new WeakSet();
function schedule(form){const st=state(form),rev=++st.revision;st.ready=false;st.pending=true;status(form,msg('画像を確認・最適化しています…','Checking and optimizing images…'));st.queue=st.queue.catch(()=>{}).then(()=>prepare(form,st,rev)).catch(err=>{if(rev===st.revision){st.ready=false;status(form,err instanceof Error?err.message:fail().message,'error');}return false;}).finally(()=>{if(rev===st.revision)st.pending=false;});return st.queue;}
document.addEventListener('change',e=>{const x=e.target;if(synthetic.has(e)||!x.matches?.('.wpcf7 form input[type=file]'))return;const form=x.form;if(!form)return;const fs=[...x.files];const previous=originals.get(x)||[];if(!fs.some(image)&&!previous.some(image)){originals.delete(x);if(fields(form).some(y=>(originals.get(y)||[...y.files]).some(image)))schedule(form);return;}e.stopImmediatePropagation();originals.set(x,fs);if(fs.some(heic))x.value="";schedule(form);},true);
document.addEventListener('wpcf7submit',e=>{const form=e.target.closest('form')||e.target.querySelector('form');if(form)state(form).sending=false;});
document.addEventListener('reset',e=>{if(e.target.matches?.('.wpcf7 form')){const st=state(e.target);st.sending=false;st.revision++;st.ready=false;st.pending=false;fields(e.target).forEach(x=>originals.delete(x));status(e.target,'');}},true);
// Let CF7 handle the original submit event without redispatching it.
document.addEventListener('submit',e=>{const form=e.target;if(!form.matches?.('.wpcf7 form'))return;const st=state(form);if(!fields(form).some(x=>[...x.files,...(originals.get(x)||[])].some(image)))return;if(st.ready&&!st.pending&&!st.sending&&!fields(form).some(x=>[...x.files].some(heic))){st.sending=true;setTimeout(()=>{if(!form.classList.contains("submitting"))st.sending=false;},600);return;}if(st.sending){e.preventDefault();e.stopImmediatePropagation();return;}e.preventDefault();e.stopImmediatePropagation();if(st.pending){status(form,msg('画像処理中です。完了後にもう一度送信してください。','Images are processing. Submit again when ready.'));return;}if(st.revision===0){schedule(form);return;}status(form,msg('画像の最適化が完了していません。画像を選び直してください。','Images are not ready. Select them again.'),'error');},true);
})();
