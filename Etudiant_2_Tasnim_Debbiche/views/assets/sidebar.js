// Barre latérale commune : un clic sur « Nutrition » déroule ou replie ses pages (sans quitter la page).
document.addEventListener('click', function (e) {
  var toggle = e.target.closest && e.target.closest('[data-group-toggle]');
  if (!toggle) return;
  var group = toggle.closest('[data-group]');
  var panel = group && group.querySelector('.sidebar-sub');
  if (!panel) return;
  e.preventDefault();
  var open = panel.hasAttribute('hidden');
  if (open) panel.removeAttribute('hidden'); else panel.setAttribute('hidden', '');
  toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  group.classList.toggle('is-open', open);
});
