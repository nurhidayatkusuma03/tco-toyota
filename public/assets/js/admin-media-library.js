(() => {
  const upload=document.querySelector('#media-upload-dialog'),open=document.querySelector('#media-open-upload'),edit=document.querySelector('#media-edit-dialog');
  if(!upload||!open)return;
  open.addEventListener('click',()=>upload.showModal());
  upload.querySelectorAll('[data-dialog-close]').forEach(b=>b.addEventListener('click',()=>upload.close()));
  edit?.addEventListener('cancel',e=>{e.preventDefault();location.href=edit.querySelector('a.media-dialog-close').href;});edit?.showModal();
  const drop=upload.querySelector('[data-library-drop]'),input=drop.querySelector('input'),status=document.querySelector('#media-upload-files');
  window.TCOMediaPicker?.attachDrop(drop,input,files=>{
    status.textContent=files.length?files.length+' gambar dipilih: '+files.map(f=>f.name).join(', '):'';
    input.setCustomValidity(files.length>10?'Maksimal 10 gambar.':files.some(f=>f.size>5*1024*1024)?'Setiap gambar maksimal 5 MB.':'');
  });
  const checks=[...document.querySelectorAll('.media-card-check')],selectAll=document.querySelector('#media-select-all'),count=document.querySelector('#media-selected'),remove=document.querySelector('#media-bulk-delete');
  function sync(){const n=checks.filter(x=>x.checked).length;count.textContent=n+' dipilih';remove.disabled=n===0||!window.TCODialog;selectAll.checked=checks.length>0&&n===checks.length;selectAll.indeterminate=n>0&&n<checks.length;selectAll.disabled=!checks.length;}
  checks.forEach(c=>c.addEventListener('change',sync));selectAll.addEventListener('change',()=>{checks.forEach(c=>c.checked=selectAll.checked);sync();});
  const bulk=document.querySelector('#media-bulk-form');
  bulk.addEventListener('submit',event=>{
    const total=checks.filter(c=>c.checked).length;
    if(!total){event.preventDefault();return;}
    bulk.dataset.confirm='Hapus '+total+' gambar?';
    bulk.dataset.detail='Gambar terpilih akan dihapus permanen. Gambar yang masih digunakan tetap dilindungi.';
  });
  sync();
})();
