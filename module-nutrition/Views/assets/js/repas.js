// Le repas : on pince la cuillère, on prend une bouchée dans le bol, on ouvre la bouche et on l'apporte.
import { servedBowl, dishImage } from './plats.js?v=1';

const TAU = Math.PI * 2, S = 640, C = S / 2;
export const BITES = 5;
const LEVEL = [1, .9, .8, .68, .52, 0];              // rayon de la nourriture restante après chaque bouchée
const REST = { x: 880, y: 380, a: .13 }, HELD = { a: -.55, s: .82, grip: 70 };
const BOWL = { x: 455, y: 466, r: 220 };
const VIRTUAL = { x: 480, y: 128, w: 96 };           // bouche affichée quand on joue à la souris
const OUTER = [61, 146, 91, 181, 84, 17, 314, 405, 321, 375, 291, 409, 270, 269, 267, 0, 37, 39, 40, 185];
const INNER = [78, 95, 88, 178, 87, 14, 317, 402, 318, 324, 308, 415, 310, 311, 312, 13, 82, 81, 80, 191];
const OVAL = [10, 338, 297, 332, 284, 251, 389, 356, 454, 323, 361, 288, 397, 365, 379, 378, 400, 377, 152, 148, 176, 149, 150, 136, 172, 58, 132, 93, 234, 127, 162, 21, 54, 103, 67, 109];

const dist = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);
const ease = (t) => { t = Math.max(0, Math.min(1, t)); return t * t * (3 - 2 * t); };
const lerp = (a, b, t) => a + (b - a) * t;

/** Cuillère : (x, y) = milieu du manche à l'échelle 1 ; la tête est 130 px plus haut. */
export function drawSpoon(g, x, y, angle, scale = 1, load = null) {
  g.save(); g.translate(x, y); g.rotate(angle); g.scale(scale, scale);
  g.shadowColor = 'rgba(0,0,0,.45)'; g.shadowBlur = 16; g.shadowOffsetY = 9;
  const metal = g.createLinearGradient(-34, 0, 34, 0);
  metal.addColorStop(0, '#f7f5ee'); metal.addColorStop(.5, '#a9a69b'); metal.addColorStop(1, '#e6e3d9');
  g.fillStyle = metal;
  g.beginPath(); g.roundRect(-10, -86, 20, 290, 10); g.fill();
  g.beginPath(); g.ellipse(0, -130, 38, 56, 0, 0, TAU); g.fill();
  g.shadowColor = 'transparent';
  g.fillStyle = 'rgba(90,88,80,.35)'; g.beginPath(); g.ellipse(0, -126, 27, 43, 0, 0, TAU); g.fill();
  g.strokeStyle = 'rgba(255,255,255,.8)'; g.lineWidth = 3; g.beginPath(); g.ellipse(0, -130, 31, 49, 0, 3.4, 4.6); g.stroke();
  if (load) {   // la bouchée : un vrai morceau du plat, là où on a plongé la cuillère
    g.save(); g.shadowColor = 'rgba(0,0,0,.5)'; g.shadowBlur = 10; g.shadowOffsetY = 5;
    g.beginPath(); g.ellipse(0, -132, 31, 42, 0, 0, TAU); g.fillStyle = '#6b5a34'; g.fill(); g.shadowColor = 'transparent'; g.clip();
    g.drawImage(load.img, load.sx - 55, load.sy - 70, 110, 140, -35, -178, 70, 92);
    g.restore();
  }
  g.restore();
}

export function createMeal(n, { onText, onBite, onDone }) {
  const dish = dishImage(n), layer = document.createElement('canvas');
  layer.width = layer.height = S;
  const l = layer.getContext('2d'), holes = [], born = performance.now();
  let bites = 0, held = false, grip = null, load = null, dipped = null, changed = 0, chewUntil = 0;
  let face = null, faceAt = -1e9, openAt = -1e9, armed = true, camera = false, said = '', doneAt = 0;

  const bowl = (now) => { const t = ease((now - born) / 700); return { x: lerp(480, BOWL.x, t), y: lerp(360, BOWL.y, t), r: lerp(318, BOWL.r, t) }; };
  const head = () => {
    if (!held) return { x: REST.x + 130 * Math.sin(REST.a), y: REST.y - 130 * Math.cos(REST.a) };
    const d = (130 + HELD.grip) * HELD.s;
    return { x: grip.x + d * Math.sin(HELD.a), y: grip.y - d * Math.cos(HELD.a) };
  };
  const mouth = (now) => (face && now - faceAt < 2500 ? face : camera ? null : VIRTUAL);

  function text(now) {
    if (bites >= BITES) return 'Bravo, vous mangez sainement !';
    if (now < chewUntil) return 'Miam… savourez !';
    if (!held) return 'Pincez la cuillère pour la prendre';
    if (!load) return 'Plongez la cuillère dans le bol';
    if (!mouth(now)) return 'Montrez votre visage à la caméra';
    if (camera && !armed) return 'Fermez la bouche un instant';
    return 'Ouvrez la bouche et approchez la cuillère';
  }

  function update(now) {
    if (held && bites < BITES && now >= chewUntil) {
      const p = head(), b = bowl(now), m = mouth(now), zone = m ? Math.max(62, m.w * .75) : 0;
      if (!load) {
        const surface = b.r * .875 * LEVEL[bites];
        if (now - born > 700 && dist(p, b) < Math.max(34, surface) && (!m || camera || dist(p, m) > zone * 1.3)) {
          const k = 250 / (b.r * .875);
          dipped = { x: p.x, y: p.y };
          load = { img: dish, sx: C + (p.x - b.x) * k, sy: C + (p.y - b.y) * k };
          holes.push({ x: load.sx, y: load.sy, r: 62 });
          changed = now;
          onBite('scoop');
        }
      } else if (m && dist(p, m) < zone && dist(p, dipped) > 45) {
        const open = camera ? armed && now - openAt < 1200 : true;
        if (open) {
          load = null; bites++; armed = false; changed = now; chewUntil = now + 1300;
          onBite('eat', bites);
          if (bites >= BITES) { doneAt = now; held = false; onDone(); }
        }
      }
    }
    const t = text(now);
    if (t !== said) { said = t; onText(t, bites); }
  }

  // Ce qu'il reste dans le bol : le niveau baisse et les traces de cuillère restent.
  function food(now) {
    const scooped = bites + (load ? 1 : 0), t = ease((now - changed) / 450);
    const level = lerp(LEVEL[Math.max(0, scooped - 1)], LEVEL[scooped], scooped ? t : 1);
    l.globalCompositeOperation = 'source-over'; l.clearRect(0, 0, S, S);
    if (level <= .01) return null;
    l.drawImage(dish, 0, 0);
    l.globalCompositeOperation = 'destination-in'; l.beginPath();
    for (let i = 0; i <= 60; i++) {
      const a = i * TAU / 60, r = 250 * level * (level < 1 ? 1 + .05 * Math.sin(a * 7 + scooped) + .035 * Math.sin(a * 13) : 1);
      l[i ? 'lineTo' : 'moveTo'](C + Math.cos(a) * r, C + Math.sin(a) * r);
    }
    l.fill();
    l.globalCompositeOperation = 'destination-out';
    holes.forEach((h) => { [[0, 0, 1], [.7, .25, .62], [-.55, .5, .55]].forEach(([dx, dy, k]) => { l.beginPath(); l.arc(h.x + dx * h.r, h.y + dy * h.r, h.r * k, 0, TAU); l.fill(); }); });
    return layer;
  }

  function drawMouth(g, now) {
    const m = mouth(now);
    if (!m || bites >= BITES) return;
    const ready = !!load && now >= chewUntil, isOpen = camera || face ? now - openAt < 300 : ready && dist(head(), m) < 170;
    g.save(); g.globalCompositeOperation = 'lighter'; g.shadowColor = 'rgba(126,232,224,.9)'; g.shadowBlur = 12; g.lineJoin = 'round';
    const path = (pts) => { g.beginPath(); pts.forEach((p, i) => g[i ? 'lineTo' : 'moveTo'](p.x, p.y)); g.closePath(); };
    if (face && m === face) {
      g.strokeStyle = 'rgba(126,232,224,.28)'; g.lineWidth = 1.5; path(face.oval); g.stroke();
      g.strokeStyle = 'rgba(126,232,224,.95)'; g.lineWidth = 3; path(face.outer); g.fillStyle = 'rgba(126,232,224,.18)'; g.fill(); g.stroke();
      path(face.inner); g.fillStyle = isOpen ? 'rgba(255,214,140,.55)' : 'rgba(0,0,0,0)'; g.fill(); g.stroke();
    } else {
      const h = isOpen ? 30 : 7;
      g.strokeStyle = 'rgba(126,232,224,.95)'; g.lineWidth = 4; g.fillStyle = 'rgba(126,232,224,.2)';
      g.beginPath(); g.moveTo(m.x - 48, m.y); g.bezierCurveTo(m.x - 22, m.y - h - 14, m.x - 6, m.y - h - 2, m.x, m.y - h + 2);
      g.bezierCurveTo(m.x + 6, m.y - h - 2, m.x + 22, m.y - h - 14, m.x + 48, m.y); g.bezierCurveTo(m.x + 24, m.y + h + 18, m.x - 24, m.y + h + 18, m.x - 48, m.y); g.fill(); g.stroke();
    }
    if (ready) {   // cible
      g.strokeStyle = `rgba(255,214,140,${.45 + .4 * Math.sin(now / 180)})`; g.lineWidth = 3; g.setLineDash([9, 9]); g.lineDashOffset = -now / 30;
      g.beginPath(); g.arc(m.x, m.y, Math.max(62, m.w * .75), 0, TAU); g.stroke();
    }
    g.restore();
  }

  function banner(g, t, y, size, width) {
    g.font = `600 ${size}px Geist, sans-serif`; g.textAlign = 'center'; g.textBaseline = 'middle';
    const w = width || g.measureText(t).width + 44;
    g.fillStyle = 'rgba(15,17,13,.88)'; g.beginPath(); g.roundRect(480 - w / 2, y - size, w, size * 2, size); g.fill();
    g.fillStyle = '#f0e5c8'; g.fillText(t, 480, y + 1); g.textBaseline = 'alphabetic';
  }

  return {
    get bites() { return bites; },
    /** Pincement (ou clic) : attrape la cuillère si on touche son manche. */
    grab(p) {
      if (held || bites >= BITES) return false;
      const dx = -Math.sin(REST.a), dy = Math.cos(REST.a);                 // axe du manche
      const t = Math.max(-190, Math.min(200, (p.x - REST.x) * dx + (p.y - REST.y) * dy));
      if (Math.hypot(p.x - REST.x - dx * t, p.y - REST.y - dy * t) > 70) return false;
      held = true; grip = { x: p.x, y: p.y };
      return true;
    },
    move(p) { if (held) grip = { x: p.x, y: p.y }; },
    release() { if (held && load) { holes.pop(); load = null; } held = false; },   // la bouchée retourne dans le bol
    setCamera(on) { camera = on; if (!on) face = null; },
    /** Points du visage déjà convertis dans la scène, ou null. */
    setFace(pts) {
      if (!pts) return;
      const now = performance.now(), top = pts[13], bottom = pts[14], left = pts[61], right = pts[291];
      const width = dist(left, right) || 1, ratio = dist(top, bottom) / width;
      face = { x: (top.x + bottom.x) / 2, y: (top.y + bottom.y) / 2, w: width, outer: OUTER.map((i) => pts[i]), inner: INNER.map((i) => pts[i]), oval: OVAL.map((i) => pts[i]) };
      faceAt = now; camera = true;
      if (ratio > .26) openAt = now; else if (ratio < .14) { armed = true; }
    },
    draw(g, now) {
      update(now);
      const b = bowl(now);
      servedBowl(g, n, b.x, b.y, b.r, 0);
      const size = b.r * .875 * S / 250, rest = food(now);
      g.save(); g.beginPath(); g.arc(b.x, b.y, b.r * .875, 0, TAU); g.clip();
      if (bites || load) {   // traces laissées sur la céramique
        g.globalAlpha = .05; g.drawImage(dish, b.x - size / 2, b.y - size / 2, size, size); g.globalAlpha = 1;
      }
      if (rest) { g.shadowColor = 'rgba(40,24,4,.6)'; g.shadowBlur = 16; g.shadowOffsetY = 7; g.drawImage(rest, b.x - size / 2, b.y - size / 2, size, size); }
      else for (let i = 0; i < 26; i++) {   // quelques miettes dans le bol vide
        const a = i * 2.4, r = b.r * .6 * Math.sqrt((i + .5) / 26);
        g.drawImage(dish, C + Math.cos(a) * 160 - 9, C + Math.sin(a) * 160 - 7, 18, 14, b.x + Math.cos(a * 1.7) * r, b.y + Math.sin(a * 1.7) * r, 9, 7);
      }
      g.restore();
      drawMouth(g, now);
      if (held) drawSpoon(g, grip.x + HELD.grip * HELD.s * Math.sin(HELD.a), grip.y - HELD.grip * HELD.s * Math.cos(HELD.a), HELD.a, HELD.s, load);
      else drawSpoon(g, REST.x, REST.y, REST.a);
      if (bites < BITES) {
        banner(g, said, 36, 22);
        for (let i = 0; i < BITES; i++) { g.fillStyle = i < bites ? '#d9b36a' : 'rgba(240,229,200,.25)'; g.beginPath(); g.arc(432 + i * 24, 76, 7, 0, TAU); g.fill(); }
      } else {
        const t = ease((now - doneAt) / 600);
        g.save(); g.globalAlpha = t; g.translate(0, (1 - t) * 30);
        banner(g, 'Bravo, vous mangez sainement !', 290, 40, 700);
        banner(g, 'Votre corps vous remercie.', 376, 24);
        g.restore();
      }
    },
  };
}
