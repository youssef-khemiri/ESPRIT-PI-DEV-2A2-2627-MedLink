<?php /* Boutons FR / AR / EN et cloche des Back Office. La traduction est faite par views/assets/i18n.js. */ ?>
<style>
  .ml-bo-tools { display: inline-flex; align-items: center; gap: 10px; }
  .ml-bo-lang { display: inline-flex; gap: 2px; padding: 3px; border-radius: 999px; background: #eef0ee; border: 1px solid #dfe3e0; direction: ltr; }
  .ml-bo-lang button { border: 0; background: transparent; border-radius: 999px; padding: 5px 12px; font: 700 12px/1.2 Inter, sans-serif; color: #526163; cursor: pointer; }
  .ml-bo-lang button.active { background: #52857e; color: #fff; }
  .ml-bo-bell { position: relative; }
  .ml-bo-bell summary { list-style: none; position: relative; width: 36px; height: 36px; border-radius: 50%; border: 1px solid #dfe3e0; background: #eef0ee; color: #233327; display: grid; place-items: center; cursor: pointer; }
  .ml-bo-bell summary::-webkit-details-marker { display: none; }
  .ml-bo-bell b { position: absolute; top: -5px; inset-inline-end: -5px; min-width: 17px; height: 17px; border-radius: 999px; background: #c8d3b6; color: #233327; font: 700 10px/17px Inter, sans-serif; text-align: center; }
  .ml-bo-bell p { position: absolute; inset-inline-end: 0; top: 44px; z-index: 50; margin: 0; white-space: nowrap; padding: 12px 16px; border-radius: 12px; background: #fff; border: 1px solid #dfe3e0; box-shadow: 0 10px 24px rgba(35, 51, 39,.14); font-size: 13px; color: #233327; }
</style>
<span class="ml-bo-tools">
  <span class="ml-bo-lang" role="group" aria-label="Choix de la langue">
    <button type="button" class="active">FR</button>
    <button type="button">AR</button>
    <button type="button">EN</button>
  </span>
  <details class="ml-bo-bell">
    <summary aria-label="Notifications" title="Notifications"><i class="fas fa-bell" aria-hidden="true"></i><b>0</b></summary>
    <p>Aucune notification</p>
  </details>
</span>
