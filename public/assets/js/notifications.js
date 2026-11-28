(()=>{
    const bell=document.querySelector('[data-notification-bell]');
    const badge=bell?.querySelector('[data-notification-count]');
    if(!bell||!badge)return;

    let checking=false;
    const refresh=async()=>{
        if(checking||document.visibilityState!=='visible')return;
        checking=true;
        try{
            const response=await fetch(bell.dataset.countUrl||'/notifikasi/belum-dibaca',{
                cache:'no-store',credentials:'same-origin',headers:{Accept:'application/json'}
            });
            if(!response.ok)return;
            const data=await response.json();
            const count=Math.max(0,Number.parseInt(data.count,10)||0);
            badge.textContent=count>99?'99+':String(count);
            badge.hidden=count===0;
            bell.classList.toggle('has-unread',count>0);
            bell.setAttribute('aria-label',count?`Notifikasi, ${count} belum dibaca`:'Notifikasi');
            bell.title=count?`${count} notifikasi belum dibaca`:'Notifikasi';
        }catch{
            // Keep the server-rendered count when a temporary network error occurs.
        }finally{
            checking=false;
        }
    };

    const timer=window.setInterval(refresh,15000);
    document.addEventListener('visibilitychange',()=>{
        if(document.visibilityState==='visible')refresh();
    });
    window.addEventListener('pagehide',()=>window.clearInterval(timer),{once:true});
})();
