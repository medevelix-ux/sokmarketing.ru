(function(){
  var d=document, root=d.documentElement;

  /* типограф: неразрывные пробелы после коротких слов, перед тире, в ценах */
  var SHORT=/(?<=^|[\s(«"„])(в|во|с|со|к|ко|у|о|об|на|по|за|из|от|до|для|без|под|при|над|про|и|а|но|не|ни|или|что|как|же|ли|бы|то|это|их|его|её|все|вы|мы|я)\s+/gi;
  function typo(s){
    s=s.replace(SHORT,function(m,b){return b+" "});
    return s.replace(/\s+—/g,' —').replace(/(\d)\s(\d{3})/g,'$1 $2').replace(/(\d)\s(₽|%)/g,'$1 $2').replace(/(от|до)\s(\d)/gi,'$1 $2');
  }
  (function walk(n){
    if(n.nodeType===3){var t=typo(n.nodeValue);if(t!==n.nodeValue)n.nodeValue=t;return}
    if(n.nodeType!==1||/^(SCRIPT|STYLE|SVG|TEXTAREA|INPUT)$/i.test(n.nodeName))return;
    for(var c=n.firstChild;c;c=c.nextSibling)walk(c);
  })(d.body);

  d.getElementById('yr').textContent=new Date().getFullYear();


  /* шапка */
  var top=d.getElementById('top');
  var totop=d.querySelector('.totop');
  function onScroll(){top.classList.toggle('is-scrolled',scrollY>40);totop.classList.toggle('on',scrollY>innerHeight*.8)}
  totop.addEventListener('click',function(e){e.preventDefault();scrollTo({top:0,behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});totop.blur()});
  addEventListener('scroll',onScroll,{passive:true});onScroll();

  var servicesMenu = document.querySelector('.services-menu');
  if (servicesMenu) {
    document.addEventListener('click', function(event) {
      if (!servicesMenu.contains(event.target) || event.target.closest('a')) servicesMenu.open = false;
    });
    document.addEventListener('keydown', function(event) {
      if (event.key === 'Escape' && servicesMenu.open) {
        servicesMenu.open = false;
        servicesMenu.querySelector('summary').focus();
      }
    });
  }
  /* мобильное меню */
  var burger=d.querySelector('.burger');
  function menu(open){d.body.classList.toggle('menu-open',open);burger.setAttribute('aria-expanded',open);d.body.style.overflow=open?'hidden':''}
  burger.addEventListener('click',function(){menu(!d.body.classList.contains('menu-open'))});
  d.querySelectorAll('.mnav a').forEach(function(a){a.addEventListener('click',function(){menu(false)})});
  addEventListener('keydown',function(e){if(e.key==='Escape')menu(false)});

  /* появление при прокрутке */
  root.classList.add("js");
  var els=d.querySelectorAll('[data-r]');
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}})},{rootMargin:'0px 0px -8% 0px',threshold:.08});
    els.forEach(function(el){io.observe(el)});
  }else els.forEach(function(el){el.classList.add('in')});

})();
