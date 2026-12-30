// MEDLINK — le cercle des photos qui défilent est au même endroit dans tous les modules (écrans larges).
if (!('onpagereveal' in window)) document.documentElement.classList.add('mlk-fade');
(function () {
  var SEL = '.fo-plate-hero, .fo-plate-wrap > .fo-plate, .mk-plate, .accueil-circle, .hero-circle-showcase, .fo-hero-circle';
  var TOP = 290;          // distance entre le haut de la page et le haut du cercle
  var CENTER = 0.735;     // centre du cercle, en fraction de la largeur (inversé en arabe)

  function offset(el) {   // position dans la page, sans tenir compte des animations (transform)
    var x = 0, y = 0;
    for (; el; el = el.offsetParent) { x += el.offsetLeft; y += el.offsetTop; }
    return { x: x, y: y };
  }
  function start() {
    var circle = document.querySelector(SEL);
    if (!circle) return;
    // La colonne entière se déplace, pour que la légende et les boutons suivent le cercle.
    var column = circle.parentElement;
    if (column.classList.contains('accueil-circle-wrap')) column = column.parentElement;
    var row = column.parentElement;   // la marge sous la rangée repousse tout ce qui suit
    function place() {
      if (window.innerWidth < 992) { column.style.translate = ''; row.style.marginBottom = ''; return; }
      var at = offset(circle), width = document.documentElement.clientWidth;
      var share = document.documentElement.dir === 'rtl' ? 1 - CENTER : CENTER;
      var dx = Math.round(width * share - (at.x + circle.offsetWidth / 2)), dy = Math.round(TOP - at.y);
      column.style.translate = dx + 'px ' + dy + 'px';
      row.style.marginBottom = dy > 0 ? dy + 'px' : '';
    }
    place();
    window.addEventListener('load', place);
    window.addEventListener('resize', place);
    if (window.ResizeObserver) new ResizeObserver(function () { requestAnimationFrame(place); }).observe(document.body);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
