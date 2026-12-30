<?php
/** Harpe en réalité augmentée : la caméra suit la main, l'index fait sonner les cordes. */
$lang = I18n::locale();
$T = [
  'fr' => ['eye'=>'MUSIQUE & DÉTENTE','title'=>'Jouez avec vos mains','lead'=>'Levez l\'index et passez-le à travers les cordes. Plus haut, le son est plus clair ; repliez le doigt pour passer sans jouer.',
           'tuning'=>'Accord','minor'=>'Mineur','hijaz'=>'Hijaz','major'=>'Majeur','start'=>'Activer la caméra','stop'=>'Couper la caméra','beat'=>'Ajouter un rythme','rec'=>'Enregistrer une boucle','recstop'=>'Terminer la boucle','clear'=>'Effacer la boucle',
           'idle'=>'Sans caméra, glissez la souris ou le doigt sur les cordes.','loading'=>'Préparation de la détection des mains…','ready'=>'Montrez votre main à la caméra.','seen'=>'Main détectée : passez l\'index sur les cordes.','nocam'=>'Caméra indisponible ou refusée. Vous pouvez jouer à la souris.','nolib'=>'La détection n\'a pas pu être chargée (connexion internet requise).',
           'privacy'=>'La vidéo reste sur votre appareil : rien n\'est enregistré ni envoyé.','low'=>'Graves','high'=>'Aigus'],
  'en' => ['eye'=>'MUSIC & RELAXATION','title'=>'Play it with your hands','lead'=>'Point your index finger and sweep it through the strings. Higher up sounds brighter; fold your finger to pass without playing.',
           'tuning'=>'Tuning','minor'=>'Minor','hijaz'=>'Hijaz','major'=>'Major','start'=>'Turn on the camera','stop'=>'Turn off the camera','beat'=>'Add a beat','rec'=>'Record a loop','recstop'=>'Finish the loop','clear'=>'Clear the loop',
           'idle'=>'Without a camera, drag the mouse or your finger across the strings.','loading'=>'Loading hand detection…','ready'=>'Show your hand to the camera.','seen'=>'Hand found: sweep your index finger through the strings.','nocam'=>'Camera unavailable or refused. You can play with the mouse.','nolib'=>'Hand detection could not load (internet connection required).',
           'privacy'=>'The video never leaves your device: nothing is recorded or sent.','low'=>'Low notes','high'=>'High notes'],
  'ar' => ['eye'=>'موسيقى واسترخاء','title'=>'اعزف بيديك','lead'=>'ارفع سبابتك ومرّرها عبر الأوتار. كلما ارتفعت صار الصوت أصفى، واثنِ إصبعك للمرور دون عزف.',
           'tuning'=>'المقام','minor'=>'صغير','hijaz'=>'حجاز','major'=>'كبير','start'=>'تشغيل الكاميرا','stop'=>'إيقاف الكاميرا','beat'=>'إضافة إيقاع','rec'=>'تسجيل حلقة','recstop'=>'إنهاء الحلقة','clear'=>'مسح الحلقة',
           'idle'=>'دون كاميرا، مرّر الفأرة أو إصبعك على الأوتار.','loading'=>'جارٍ تحضير التعرف على اليد…','ready'=>'أظهر يدك أمام الكاميرا.','seen'=>'تم رصد اليد: مرّر سبابتك على الأوتار.','nocam'=>'الكاميرا غير متاحة أو مرفوضة. يمكنك العزف بالفأرة.','nolib'=>'تعذّر تحميل التعرف على اليد (يلزم اتصال بالإنترنت).',
           'privacy'=>'يبقى الفيديو على جهازك: لا يُسجَّل ولا يُرسل.','low'=>'نغمات منخفضة','high'=>'نغمات عالية'],
][$lang] ?? null;
?>
<section class="harpe" id="harpe" data-mlc-end aria-label="<?= e($T['title']) ?>" data-t="<?= e(json_encode($T, JSON_UNESCAPED_UNICODE)) ?>">
  <div class="harpe-stage">
    <canvas class="harpe-canvas" width="960" height="720"></canvas>
    <video class="harpe-video" playsinline muted hidden></video>
    <span class="harpe-tag harpe-low"><?= e($T['low']) ?></span>
    <span class="harpe-tag harpe-high"><?= e($T['high']) ?></span>
  </div>
  <div class="harpe-panel">
    <p class="eyebrow"><?= e($T['eye']) ?></p>
    <h2><?= e($T['title']) ?></h2>
    <p><?= e($T['lead']) ?></p>
    <div class="harpe-row" role="group" aria-label="<?= e($T['tuning']) ?>">
      <strong><?= e($T['tuning']) ?></strong>
      <button type="button" class="harpe-opt" data-scale="minor" aria-pressed="false"><?= e($T['minor']) ?></button>
      <button type="button" class="harpe-opt" data-scale="hijaz" aria-pressed="true"><?= e($T['hijaz']) ?></button>
      <button type="button" class="harpe-opt" data-scale="major" aria-pressed="false"><?= e($T['major']) ?></button>
    </div>
    <div class="harpe-row">
      <button type="button" class="harpe-opt" data-act="beat" aria-pressed="false"><?= e($T['beat']) ?></button>
      <button type="button" class="harpe-opt" data-act="loop" aria-pressed="false"><?= e($T['rec']) ?></button>
    </div>
    <button type="button" class="harpe-cam" data-act="cam"><?= e($T['start']) ?></button>
    <p class="harpe-status" role="status"><?= e($T['idle']) ?></p>
    <small><?= e($T['privacy']) ?></small>
  </div>
</section>
<link rel="stylesheet" href="Views/assets/css/harpe.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/harpe.css') ?>">
<script type="module" src="Views/assets/js/harpe.js?v=<?= (int)@filemtime(__DIR__ . '/../assets/js/harpe.js') ?>"></script>
