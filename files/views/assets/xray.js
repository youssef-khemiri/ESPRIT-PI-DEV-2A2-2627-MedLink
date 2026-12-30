// Radioscopie interactive : une bande suit le curseur sur l'écran et fait apparaître les organes en mouvement.
// Coordonnées : celles de l'image de l'écran (1024 × 618) ; la gauche de l'image est la droite du patient.
const W = 1024, H = 618, TAU = Math.PI * 2;
const layer = () => { const c = document.createElement('canvas'); c.width = W; c.height = H; return c; };
const organs = layer(), o = organs.getContext('2d');

function fill(path, x, y, r, inner, outer) {
  const g = o.createRadialGradient(x, y, 4, x, y, r); g.addColorStop(0, inner); g.addColorStop(1, outer);
  o.fillStyle = g; o.fill(path);
}
function around(x, y, sx, sy, draw) { o.save(); o.translate(x, y); o.scale(sx, sy); o.translate(-x, -y); draw(); o.restore(); }
function tube(d, width, color, light) {
  const p = new Path2D(d); o.lineCap = o.lineJoin = 'round';
  o.strokeStyle = color; o.lineWidth = width; o.stroke(p);
  o.strokeStyle = light; o.lineWidth = width * .32; o.stroke(p);
}
// Arbre bronchique (et vaisseaux) : dessiné une seule fois, toujours le même.
let seed = 11;
const rnd = () => (seed = (seed * 16807) % 2147483647) / 2147483647;
function branch(list, x, y, a, len, w) {
  if (w < .7) return;
  const nx = x + Math.cos(a) * len, ny = y + Math.sin(a) * len;
  list.push([x, y, x + Math.cos(a - .2) * len * .5, y + Math.sin(a - .2) * len * .5, nx, ny, w]);
  branch(list, nx, ny, a - .35 - rnd() * .45, len * .8, w * .68);
  branch(list, nx, ny, a + .3 + rnd() * .45, len * .76, w * .66);
}
const tree = [[], []];
branch(tree[0], 420, 282, Math.PI * 1.02, 52, 8); branch(tree[0], 420, 282, Math.PI * .68, 56, 8); branch(tree[0], 420, 282, Math.PI * 1.34, 52, 7);
branch(tree[1], 548, 282, -.02, 52, 8); branch(tree[1], 548, 282, Math.PI * .33, 56, 8); branch(tree[1], 548, 282, -Math.PI * .34, 52, 7);

const LUNGS = [
  new Path2D('M425 70C345 62 270 150 235 250C200 350 205 440 222 505C270 468 345 462 405 495C440 440 452 350 448 250C446 160 448 90 425 70Z'),
  new Path2D('M540 74C625 66 705 155 742 255C778 355 775 445 758 512C715 480 660 475 625 500C640 430 590 385 548 352C522 300 515 190 520 120C522 92 526 78 540 74Z'),
];
const LOBES = [['M228 300C290 300 370 275 448 225', 'M212 415C290 385 370 380 447 345'], ['M752 300C690 340 620 420 600 470']];

function lungs(breath) {
  [0, 1].forEach((side) => around(side ? 560 : 420, 150, 1 + breath * .045, 1 + breath * .06, () => {
    o.globalAlpha = .82; fill(LUNGS[side], side ? 650 : 325, 300, 260, '#e59a9c', '#6e3448'); o.globalAlpha = 1;
    o.save(); o.clip(LUNGS[side]);
    o.strokeStyle = 'rgba(255,214,214,.45)'; o.lineWidth = 2.5; LOBES[side].forEach((d) => o.stroke(new Path2D(d)));
    o.lineCap = 'round';
    tree[side].forEach(([x1, y1, cx, cy, x2, y2, w]) => { o.strokeStyle = 'rgba(214,240,246,.78)'; o.lineWidth = w; o.beginPath(); o.moveTo(x1, y1); o.quadraticCurveTo(cx, cy, x2, y2); o.stroke(); });
    o.restore();
    o.strokeStyle = 'rgba(255,200,200,.7)'; o.lineWidth = 2; o.stroke(LUNGS[side]);
  }));
  // Trachée et ses anneaux, puis les deux bronches
  tube('M480 0L482 232', 26, '#8fb8bf', 'rgba(20,40,48,.55)');
  o.strokeStyle = 'rgba(232,250,252,.85)'; o.lineWidth = 3;
  for (let y = 12; y < 225; y += 17) { o.beginPath(); o.ellipse(481, y, 13, 4, 0, 0, Math.PI); o.stroke(); }
  tube('M482 232Q462 262 420 282', 17, '#8fb8bf', 'rgba(230,250,255,.5)');
  tube('M482 232Q505 265 548 282', 17, '#8fb8bf', 'rgba(230,250,255,.5)');
}

function abdomen(breath, t) {
  const down = breath * 14;
  o.save(); o.translate(0, down);
  const liver = new Path2D('M205 540C235 500 320 490 400 505C450 515 505 540 540 570C470 575 430 600 370 625L215 625C195 600 195 570 205 540Z');
  fill(liver, 310, 545, 220, '#b9644a', '#5a241c');
  o.strokeStyle = 'rgba(255,190,160,.6)'; o.lineWidth = 2; o.stroke(liver); o.stroke(new Path2D('M395 508Q385 560 370 622'));
  const wave = Math.sin(t * 1.7) * 6;   // l'estomac se contracte doucement
  const stomach = new Path2D(`M575 510C625 ${492 + wave} 715 515 722 565C726 ${610 - wave} 680 640 620 632C575 625 540 605 535 585C575 590 ${610 + wave} 578 600 556C588 540 570 530 575 510Z`);
  fill(stomach, 660, 550, 110, '#e0b274', '#7c4f2a');
  o.strokeStyle = 'rgba(255,225,180,.65)'; o.stroke(stomach); o.stroke(new Path2D('M600 535Q660 545 690 590M590 570Q640 580 650 615'));
  tube('M492 300Q500 440 545 500Q565 512 578 514', 13, '#a8756a', 'rgba(255,215,200,.45)');   // œsophage
  // Diaphragme
  tube('M205 505C260 460 370 462 455 505Q480 514 505 505C590 462 710 468 775 515', 6, '#c97a6a', 'rgba(255,220,210,.6)');
  o.restore();
}

// Pulsation « poum-tac » : oreillettes puis ventricules.
const bump = (x, c, w) => Math.exp(-(((x - c) / w) ** 2));
function heart(t) {
  const u = (t * 72 / 60) % 1, atria = bump(u, .08, .05), ventricle = bump(u, .24, .07) + .35 * bump(u, .46, .05);
  // Gros vaisseaux
  tube('M448 130L452 320', 26, '#4a5fa8', 'rgba(160,190,255,.55)');                                      // veine cave
  tube('M497 350C478 270 498 222 540 222C582 224 590 268 572 310L545 470', 30 + ventricle * 3, '#b8322c', 'rgba(255,165,150,.65)');   // aorte
  tube('M510 226L500 180M538 222L542 165M562 228L585 185', 12, '#b8322c', 'rgba(255,165,150,.55)');
  tube('M545 355Q540 285 585 280M548 300Q520 278 470 282', 22, '#5a6fb8', 'rgba(185,205,255,.6)');      // artère pulmonaire
  o.save(); o.shadowColor = `rgba(255,70,60,${.35 + .6 * ventricle})`; o.shadowBlur = 18 + 30 * ventricle;
  around(455, 355, 1 - atria * .07, 1 - atria * .07, () => {          // oreillette droite
    const p = new Path2D('M430 318C460 298 492 322 488 362C486 395 468 420 440 418C408 405 402 345 430 318Z');
    fill(p, 440, 345, 90, '#c2514a', '#6d1a1e');
  });
  around(520, 390, 1 - ventricle * .085, 1 - ventricle * .065, () => {   // ventricules
    const p = new Path2D('M460 345C500 305 575 318 610 362C645 410 640 475 600 492C545 505 470 462 450 425C438 398 442 365 460 345Z');
    fill(p, 510, 370, 170, '#e2574a', '#7a1418');
    o.shadowBlur = 0; o.strokeStyle = 'rgba(255,170,150,.75)'; o.lineWidth = 2; o.stroke(p);
    o.lineCap = 'round';
    ['M520 335Q545 390 590 475', 'M520 335Q490 390 505 445', 'M540 372Q575 382 615 410', 'M533 360Q540 410 530 455', 'M560 420Q585 430 605 462', 'M497 385Q475 395 462 420'].forEach((d, i) => {
      o.strokeStyle = 'rgba(255,205,185,.8)'; o.lineWidth = i < 2 ? 4 : 2.4; o.stroke(new Path2D(d));
    });
    o.fillStyle = 'rgba(255,255,255,.2)'; o.beginPath(); o.ellipse(495, 362, 30, 16, -.6, 0, TAU); o.fill();
  });
  o.restore();
  return ventricle;
}

function tag(c, text, x, y, tx, ty, alpha) {
  if (alpha < .05) return;
  c.globalAlpha = alpha; c.strokeStyle = '#f0e5c8'; c.lineWidth = 1.5;
  c.beginPath(); c.arc(x, y, 4, 0, TAU); c.moveTo(x, y); c.lineTo(tx, ty); c.stroke();
  c.font = '500 19px "Geist Mono", monospace';
  const w = c.measureText(text).width + 16, left = tx < x ? tx - w : tx;
  c.fillStyle = 'rgba(5,12,12,.82)'; c.fillRect(left, ty - 14, w, 28);
  c.fillStyle = '#f0e5c8'; c.textBaseline = 'middle'; c.fillText(text, left + 8, ty + 1); c.textBaseline = 'alphabetic';
  c.globalAlpha = 1;
}

/** Dessine la radioscopie sur l'écran : photo déjà peinte dans c, lineY = curseur, k = présence (0 à 1). */
export function scope(c, photo, lineY, k, t) {
  const HALF = 165, breath = (1 - Math.cos(t * TAU / 4.2)) / 2;
  o.globalCompositeOperation = 'source-over'; o.globalAlpha = 1; o.clearRect(0, 0, W, H);
  // Fond assombri, puis organes, puis les os de la vraie radio par-dessus
  o.drawImage(photo, 0, 0); o.fillStyle = 'rgba(2,10,12,.62)'; o.fillRect(0, 0, W, H);
  abdomen(breath, t); lungs(breath); const beat = heart(t);
  o.globalCompositeOperation = 'screen'; o.globalAlpha = .34; o.drawImage(photo, 0, 0); o.globalAlpha = 1;
  // Seule la bande autour du curseur est visible, avec des bords fondus
  o.globalCompositeOperation = 'destination-in';
  const m = o.createLinearGradient(0, lineY - HALF, 0, lineY + HALF);
  m.addColorStop(0, 'rgba(0,0,0,0)'); m.addColorStop(.24, '#000'); m.addColorStop(.76, '#000'); m.addColorStop(1, 'rgba(0,0,0,0)');
  o.fillStyle = m; o.fillRect(0, 0, W, H);
  o.globalCompositeOperation = 'source-over';
  c.globalAlpha = k; c.drawImage(organs, 0, 0); c.globalAlpha = 1;

  // La ligne de balayage, tenue par le curseur
  c.save(); c.shadowColor = '#9fe8dc'; c.shadowBlur = 18; c.fillStyle = `rgba(190,255,244,${.55 + .4 * k})`; c.fillRect(0, lineY - 1.5, W, 3); c.restore();

  const near = (y) => k * Math.max(0, Math.min(1, (HALF * .85 - Math.abs(y - lineY)) / 45));
  tag(c, 'TRACHÉE', 481, 120, 640, 100, near(120));
  tag(c, 'POUMON DROIT', 300, 250, 235, 205, near(250));
  tag(c, 'POUMON GAUCHE', 690, 270, 800, 225, near(270));
  tag(c, 'CŒUR · 72 BPM', 585, 420, 760, 390, near(410));
  tag(c, 'DIAPHRAGME', 300, 470 + breath * 14, 120, 440, near(475));
  tag(c, 'FOIE', 300, 560 + breath * 14, 130, 580, near(550));
  tag(c, 'ESTOMAC', 680, 570 + breath * 14, 830, 540, near(565));
  if (near(400) > .05) {   // témoin du battement
    c.globalAlpha = near(400); c.fillStyle = '#ff6b5e'; c.beginPath(); c.arc(970, 40, 7 + beat * 7, 0, TAU); c.fill(); c.globalAlpha = 1;
  }
}
