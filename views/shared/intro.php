<?php
/**
 * Intro vidéo de l'accueil : à la fin, le logo de la vidéo vient se poser à la place du logo de l'en-tête.
 * Jouée une fois par session ; ?intro=1 la rejoue. À inclure juste après <body>.
 */
// Copie allégée (720p, 30 images/s, 2 Mo) de medlink-intro.mp4 : la version 1080p60 saccadait.
$introSrc = BASE_URL . '/views/assets/medlink-intro-720.mp4?v=' . (int) @filemtime(__DIR__ . '/../assets/medlink-intro-720.mp4');
?>
<div id="mlk-intro" role="dialog" aria-label="Animation d'introduction MEDLINK">
  <video muted playsinline preload="auto" src="<?= htmlspecialchars($introSrc, ENT_QUOTES, 'UTF-8') ?>"></video>
  <button type="button">Passer</button>
</div>
<style>
  #mlk-intro { position: fixed; inset: 0; z-index: 2147483000; }
  #mlk-intro::before { content: ""; position: absolute; inset: 0; background: #0f110d; transition: opacity .9s ease; }
  #mlk-intro video { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: contain; transition: opacity .5s ease; }
  #mlk-intro button { position: absolute; right: 24px; bottom: 24px; padding: 10px 20px; border: 1px solid rgba(201, 212, 184, .4); border-radius: 999px; background: rgba(15, 17, 13, .6); color: #f0e5c8; font: 500 14px 'Geist', system-ui, sans-serif; cursor: pointer; }
  #mlk-intro.is-landing { pointer-events: none; }
  #mlk-intro.is-landing::before, #mlk-intro.is-landing video, #mlk-intro.is-landing button { opacity: 0; }
  #mlk-intro img { position: fixed; margin: 0; max-width: none; transform-origin: 0 0; }
</style>
<script>
(function () {
  var intro = document.getElementById('mlk-intro');
  var forced = /[?&]intro=1/.test(location.search), seen = false;
  try { seen = sessionStorage.getItem('mlk.intro') === '1'; } catch (e) {}
  if (!forced && (seen || matchMedia('(prefers-reduced-motion: reduce)').matches)) { intro.remove(); return; }
  try { sessionStorage.setItem('mlk.intro', '1'); } catch (e) {}

  var video = intro.querySelector('video'), root = document.documentElement, done = false;
  root.style.overflow = 'hidden';
  window.scrollTo(0, 0);
  function close() { root.style.overflow = ''; intro.remove(); }

  function land() {
    if (done) return;
    done = true;
    var target = document.querySelector('#mlc-header .mlc-logo img');
    var to = target && target.getBoundingClientRect();
    if (!to || !to.width || !video.videoWidth) { intro.classList.add('is-landing'); setTimeout(close, 900); return; }

    /* Où se trouve le logo sur la dernière image de la vidéo (icône : centre 500,540 en 1920x1080). */
    var box = video.getBoundingClientRect(), k = Math.min(box.width / 1920, box.height / 1080);
    var ox = box.left + (box.width - 1920 * k) / 2, oy = box.top + (box.height - 1080 * k) / 2;
    var width = 352 * k, height = width * to.height / to.width;
    var from = { x: ox + 500 * k - width * .493, y: oy + 540 * k - height * .377 };

    var logo = target.cloneNode();
    logo.removeAttribute('class');
    logo.alt = '';
    logo.style.cssText = 'left:' + to.left + 'px;top:' + to.top + 'px;width:' + to.width + 'px;height:' + to.height + 'px;filter:' + getComputedStyle(target).filter;
    intro.appendChild(logo);
    target.style.visibility = 'hidden';
    intro.classList.add('is-landing');
    var flight = logo.animate([
      { transform: 'translate(' + (from.x - to.left) + 'px,' + (from.y - to.top) + 'px) scale(' + (width / to.width) + ')' },
      { transform: 'none' }
    ], { duration: 1300, easing: 'cubic-bezier(.65,0,.25,1)', fill: 'both' });
    var arrive = function () { target.style.visibility = ''; close(); };
    flight.onfinish = arrive;
    setTimeout(arrive, 1800);
  }

  intro.querySelector('button').addEventListener('click', function () { video.pause(); done = true; close(); });
  video.addEventListener('ended', land);
  video.addEventListener('error', close);
  /* La lecture attend que la page soit chargée : sinon les deux se disputent le processeur et la vidéo saccade. */
  var started = false;
  function start() {
    if (started || done) return;
    started = true;
    var playing = video.play();
    if (playing) playing.catch(close);
    /* Filet de sécurité : ne jamais laisser le site masqué. */
    setTimeout(function () { if (!done && (video.paused || video.currentTime < .1)) close(); }, 6000);
  }
  if (document.readyState === 'complete') start();
  else addEventListener('load', function () { setTimeout(start, 200); });
  setTimeout(start, 3500);
})();
</script>
