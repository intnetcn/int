/* sethome.js - one-click set homepage (IE only; others show a hint) */
(function(){
  var a = document.getElementById('qh_sethome');
  if(!a){ return; }
  var tip = document.createElement('div');
  tip.id = 'qhtoast';
  document.body.appendChild(tip);
  var timer = null;
  function toast(msg){
    tip.innerHTML = msg;
    tip.style.opacity = '1';
    if(timer){ clearTimeout(timer); }
    timer = setTimeout(function(){ tip.style.opacity = '0'; }, 2600);
  }
  a.onclick = function(){
    var url = location.href.split('#')[0];
    var done = false;
    try{
      if(document.all){
        a.style.behavior = 'url(#default#homepage)';
        a.setHomePage(url);
        done = true;
      }
    }catch(e){ done = false; }
    if(!done){
      try{
        if(window.sidebar && window.sidebar.addPanel){
          window.sidebar.addPanel(url, document.title, '');
          done = true;
        }
      }catch(e){ done = false; }
    }
    toast(done ? '\u5df2\u628a\u672c\u7ad9\u8bbe\u4e3a\u9996\u9875' : '\u5f53\u524d\u6d4f\u89c8\u5668\u4e0d\u652f\u6301\u4e00\u952e\u8bbe\u7f6e\uff0c\u8bf7\u6309 Ctrl+D \u6536\u85cf\uff0c\u6216\u5728\u6d4f\u89c8\u5668\u8bbe\u7f6e\u91cc\u624b\u52a8\u586b\u5165\u672c\u7ad9\u5730\u5740');
    return false;
  };
})();
