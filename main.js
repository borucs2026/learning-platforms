// Client-side helpers (progressive enhancement only)

// 1a. Single-file inputs (e.g. profile photo): warn when the file is too large (data-max-mb, default 10 MB).
//     Inputs with data-avatar-preview="id" also show a live preview of the chosen image.
document.querySelectorAll('input[type="file"]:not([multiple])').forEach(input=>input.addEventListener('change',()=>{
  const f=input.files&&input.files[0];const max=Number(input.dataset.maxMb||10);
  if(f&&f.size>max*1024*1024){alert('File is larger than '+max+' MB. Please choose a smaller file.');input.value='';return;}
  const target=input.dataset.avatarPreview&&document.getElementById(input.dataset.avatarPreview);
  if(target&&f&&f.type.startsWith('image/')){target.innerHTML='';const img=document.createElement('img');img.className='avatar';img.width=96;img.height=96;img.alt='';img.src=URL.createObjectURL(f);target.appendChild(img);}
}));

// 1b. Multi-file inputs: shows the chosen files (name, size, preview link, remove button).
//     Picking again ADDS to the list. Max 10 files, 10 MB each, allowed types only.
(function(){
  const MAXN=10,MAXB=10*1024*1024,OK=['pdf','doc','docx','ppt','pptx','txt','html','htm','zip'];
  const ICON={pdf:'📕',doc:'📝',docx:'📝',ppt:'📊',pptx:'📊',txt:'📄',html:'🌐',htm:'🌐',zip:'📦'};
  const size=b=>b>=1048576?(b/1048576).toFixed(1)+' MB':b>=1024?Math.round(b/1024)+' KB':b+' B';
  const ext=n=>(n.split('.').pop()||'').toLowerCase();
  document.querySelectorAll('input[type="file"][multiple]').forEach(input=>{
    let files=[];
    const list=document.createElement('div');list.className='file-list';
    (input.closest('label')||input).insertAdjacentElement('afterend',list);
    function sync(){const dt=new DataTransfer();files.forEach(f=>dt.items.add(f));input.files=dt.files;}
    function render(){
      list.innerHTML='';
      files.forEach((f,i)=>{
        const row=document.createElement('div');row.className='file-item';
        const e=ext(f.name);
        const icon=document.createElement('span');icon.className='fi-icon';icon.textContent=ICON[e]||'📄';
        const name=document.createElement('span');name.className='fi-name';name.textContent=f.name;
        const sz=document.createElement('span');sz.className='fi-size';sz.textContent=size(f.size);
        const act=document.createElement('span');act.className='fi-actions';
        if(e==='pdf'||e==='txt'){const a=document.createElement('a');a.href=URL.createObjectURL(f);a.target='_blank';a.rel='noopener';a.className='btn btn-small btn-outline';a.textContent='Preview';act.appendChild(a);}
        else{const n=document.createElement('span');n.className='no-preview';n.textContent='No preview';act.appendChild(n);}
        const rm=document.createElement('button');rm.type='button';rm.className='btn btn-small btn-danger';rm.textContent='✕';rm.title='Remove this file';
        rm.addEventListener('click',()=>{files.splice(i,1);sync();render();});
        act.appendChild(rm);
        row.append(icon,name,sz,act);list.appendChild(row);
      });
      if(files.length){const c=document.createElement('small');c.className='file-count';c.textContent=files.length+' file'+(files.length>1?'s':'')+' selected';list.appendChild(c);}
    }
    input.addEventListener('change',()=>{
      const problems=[];
      Array.from(input.files).forEach(f=>{
        if(!OK.includes(ext(f.name))){problems.push(f.name+': file type not allowed.');return;}
        if(f.size>MAXB){problems.push(f.name+': larger than 10 MB.');return;}
        if(files.some(x=>x.name===f.name&&x.size===f.size))return;
        if(files.length>=MAXN){problems.push('Only '+MAXN+' files can be added at once.');return;}
        files.push(f);
      });
      if(problems.length)alert(Array.from(new Set(problems)).join('\n'));
      sync();render();
    });
  });
})();

// 2. Show messages sent back by login.php / register.php (?error=code or ?success=code)
const MESSAGES={
  invalid_login:'Email or password is incorrect.',
  invalid_input:'Please enter a valid name and email, and a password of at least 8 characters with a number.',
  invalid_id:'University ID must be digits only (at least 3).',
  password_mismatch:'Passwords do not match.',
  invalid_department:'Please choose your department, or type its name (letters and numbers only).',
  id_exists:'This university ID is already registered.',
  email_exists:'This email may already be registered.',
  login_required:'Please sign in first.',
  registered:'Account created. Please sign in.',
  loggedout:'You have signed out.'
};
const params=new URLSearchParams(location.search);
const box=document.getElementById('message');
if(box){
  const code=params.get('error')||params.get('success');
  if(code&&MESSAGES[code]){box.textContent=MESSAGES[code];box.classList.add(params.get('error')?'error':'success');}
}
