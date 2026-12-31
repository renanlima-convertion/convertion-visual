document.querySelectorAll('.cvx-popup').forEach(box=>{
 const dialog=document.createElement('dialog'),close=document.createElement('button');
 dialog.setAttribute('aria-label','Aviso');close.textContent='Fechar';
 dialog.append(close,...box.childNodes);box.replaceWith(dialog);
 const previous=document.activeElement;
 close.onclick=()=>dialog.close();dialog.onclose=()=>previous?.focus();
 dialog.showModal();close.focus();
});
