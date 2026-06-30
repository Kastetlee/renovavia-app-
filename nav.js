(function(){
    function initNav(){
        var navEl=document.getElementById('navLinks');
        if(!navEl||navEl.hasAttribute('data-nav-loaded'))return;
        var page=window.location.pathname.split('/').pop()||'index.html';
        var xhr=new XMLHttpRequest();
        xhr.open('GET','/nav.html?_='+Date.now(),true);
        xhr.onload=function(){
            if(xhr.status!==200)return;
            navEl.innerHTML=xhr.responseText;
            navEl.setAttribute('data-nav-loaded','1');
            navEl.querySelectorAll('a[href]').forEach(function(a){
                var h=a.getAttribute('href').split('?')[0].split('#')[0];
                if(h===page)a.classList.add('active');
            });
            var burger=document.querySelector('.nav-burger');
            if(burger)burger.setAttribute('aria-expanded','false');
            var btn=navEl.querySelector('.nav-more-btn');
            if(btn)btn.addEventListener('click',function(e){
                e.stopPropagation();
                var dd=this.parentNode.querySelector('.nav-dropdown');
                if(dd)dd.classList.toggle('open');
                var exp=this.getAttribute('aria-expanded')==='true'?'false':'true';
                this.setAttribute('aria-expanded',exp);
            });
            var themeBtn=navEl.querySelector('#themeToggle');
            if(themeBtn&&window.initTheme)window.initTheme();
            if(window.applyTranslations)window.applyTranslations();
        };
        xhr.send();
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initNav);
    else initNav();
})();
