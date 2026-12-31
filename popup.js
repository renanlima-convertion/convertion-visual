(()=>{ const {__}=wp.i18n;
document.querySelectorAll('.cvx-popup').forEach(box=>{
 const dialog=document.createElement('dialog'),close=document.createElement('button');
 dialog.setAttribute('aria-label',__('Aviso','convertion-visual'));close.textContent=__('Fechar','convertion-visual');
 dialog.append(close,...box.childNodes);box.replaceWith(dialog);
 const previous=document.activeElement;
 close.onclick=()=>dialog.close();dialog.onclose=()=>previous?.focus();
 dialog.showModal();close.focus();
});

})();
