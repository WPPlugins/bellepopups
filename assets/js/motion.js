(function () {
 'use strict';
 const playing = new WeakMap();
 const transforms = {
  fade:'none', zoom:'scale(.78)', top:'translateY(-56px)', bottom:'translateY(56px)',
  left:'translateX(-72px)', right:'translateX(72px)'
 };
 window.bellePopupsMotion = function (popup, effect, duration, exit, done) {
  const prior = playing.get(popup);
  const css = getComputedStyle(popup);
  const current = {opacity:css.opacity,transform:css.transform};
  if(prior){
   prior.onfinish=prior.oncancel=null;
   prior.cancel();
   playing.delete(popup);
  }
  if(!popup.animate || !Object.hasOwnProperty.call(transforms,effect) ||
     window.matchMedia('(prefers-reduced-motion: reduce)').matches){
   if(done)done();
   return;
  }
  const away={opacity:0,transform:transforms[effect]};
  const rest={opacity:1,transform:'none'};
  const animation=popup.animate(exit?[done ? current : rest,away]:[away,rest],{
   duration:Math.min(1200,Math.max(100,Number(duration)||350)),
   easing:exit?'cubic-bezier(.45,0,.8,.45)':'cubic-bezier(.2,.8,.25,1)',fill:'forwards'
  });
  playing.set(popup,animation);
  animation.onfinish=animation.oncancel=function(){
   animation.onfinish=animation.oncancel=null;
   playing.delete(popup);
   if(done)done();
   animation.cancel();
  };
 };
})();

// Measure real line and button widths with the same fonts in the editor and on the page.
window.bellePopupsDesktopWidth = function (flow) {
 'use strict';
 var items = Array.from(flow.querySelectorAll('.bpc-item')).filter(function (item) {
  return item.classList.contains('bpc-text') || item.querySelector('.bpc-link');
 });
 if (!items.length) return 780;
 var original = items.map(function (item) {return item.style.width;});
 var widest = 0;
 try {
  items.forEach(function (item) {item.style.width = 'max-content';});
  items.forEach(function (item) {widest = Math.max(widest, item.offsetWidth);});
 } finally {
  items.forEach(function (item, index) {item.style.width = original[index];});
 }
 var css = getComputedStyle(flow);
 var pad = parseFloat(css.paddingLeft);
 if (!Number.isFinite(pad)) pad = 32;
 var content = widest + 6;
 if (flow.querySelector('.bpc-media') && css.flexDirection !== 'column' && flow.dataset.desktopSide !== 'stack') {
  var ratio = parseFloat(css.getPropertyValue('--bpc-ratio')) || 50;
  content = Math.max(content / (1 - ratio / 100), 12000 / ratio) + (parseFloat(css.columnGap) || 0);
 }
 return Math.min(780, Math.max(320, Math.ceil(content + 2 * pad)));
};
