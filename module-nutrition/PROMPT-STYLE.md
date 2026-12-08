# Prompt : appliquer le design du module Nutrition à vos pages

Mode d'emploi pour les étudiants :
1. Copiez dans votre module le fichier `Views/assets/css/style.css` (et `Views/assets/js/front.js` si vous voulez les animations).
2. Ouvrez votre assistant IA (Claude, ChatGPT…), joignez **style.css** (et la page à transformer), puis collez le prompt ci-dessous.
3. Remplacez les `[…]` par les informations de votre module.

---

## Le prompt (à copier-coller)

```
Tu es développeur front-end PHP/HTML/CSS/JS (sans framework, sans Tailwind, sans Bootstrap).
Je te joins `style.css`, la feuille de style du module « Nutrition » de la clinique MEDLINK.
Mets en forme mes pages [NOM DE MON MODULE : ex. rendez-vous, patients, pharmacie] avec EXACTEMENT ce design,
en réutilisant les classes existantes de style.css au lieu de réécrire du CSS.

## 1. Identité visuelle (ne rien changer)
- Style : landing page « food », claire, chaleureuse et aérée. Fond marbre blanc veiné (variable `--fo-marble`,
  appliquée sur `.fo-main`), cartes blanches/« verre » (fond blanc translucide + `backdrop-filter: blur`), grands rayons arrondis.
- Palette (variables :root, à utiliser toujours via var(--…)) :
  --fo-teal #ef5a1f (accent orange) · --fo-teal-dark #d1450f · --fo-teal-soft #fdeee6
  --fo-navy #231d19 (titres) · --fo-text #2a2521 · --fo-muted #6f675f · --fo-border #e7e2da · --fo-bg #f5f4f1
  --fo-radius 18px · --fo-shadow (ombre douce chaude) · --fo-sidebar 272px
- Polices (à mettre dans le <head>) :
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600;700&family=Playfair+Display:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  Titres : 'Playfair Display' (--fo-serif), gras. Texte : 'Open Sans' 15px, interligne 1.65.
- Icônes : Font Awesome 6 (`fas fa-…`). Boutons et pastilles = forme « pilule » (border-radius 999px).
- Une seule couleur d'accent (orange) ; le reste est neutre (blanc, beige, brun très foncé). Pas d'autres couleurs vives.

## 2. Structure de page à respecter
<body class="fo-body">
  <div class="fo-shell">                       ← grille : menu latéral + contenu
    <aside class="fo-sidebar" id="foSidebar">   ← logo (.fo-brand), titres (.fo-side-label), liens (.fo-nav a), note (.fo-side-note)
    <div class="fo-backdrop" data-sidebar-close></div>
    <div class="fo-main">                       ← fond marbre
      <header class="fo-topbar">…</header>      ← visible seulement sur mobile (burger [data-sidebar-toggle])
      <main id="contenu">
        <section class="fo-hero">…</section>    ← entête (facultatif)
        <section id="…" class="fo-section">     ← chaque bloc de page
          <div class="fo-container">
            <div class="fo-sechead fo-center">
              <span class="fo-eyebrow">Étape 1</span>
              <h2 class="fo-title">Titre de la section</h2>
              <p class="fo-lead">Texte d'introduction.</p>
            </div>
            … contenu …
          </div>
        </section>
      </main>
      <footer class="fo-footer">…</footer>
    </div>
  </div>

## 3. Composants disponibles (classes de style.css)
- Boutons : `.fo-btn .fo-btn-primary` (orange plein) et `.fo-btn .fo-btn-line` (contour sombre).
- Pastilles/boutons de choix : `.fo-pill` (+ `.is-selected`), dans `.fo-pills` / `.fo-picker`.
- Onglets soulignés : `.fo-tabs > .fo-tab` (+ `.is-active`), panneaux `.fo-group` (+ `.is-active`).
- Cartes : `.fo-meal` (carte « verre » avec halos pastel), listes `.fo-ings`, `.fo-chips`, `.fo-journal`.
- Assiette ronde pour une image : `.fo-plate > img` (image circulaire avec ombre).
- Étapes numérotées : `.fo-steps > .fo-step` + `.fo-step-icon`.
- Entête de section : `.fo-eyebrow`, `.fo-title`, `.fo-lead`, `.fo-sechead`, `.fo-center`.
- Apparition au défilement : ajouter `class="fo-reveal"` (+ `style="--i:0..3"` pour décaler) ; `front.js` ajoute `.is-in`.
- Messages vides : `.fo-empty`. Texte réservé aux lecteurs d'écran : `.fo-sr`.
Si un composant dont j'ai besoin n'existe pas (tableau, formulaire, badge…), crée-le dans un NOUVEAU fichier
`mon-module.css` en respectant les mêmes variables, rayons, ombres et la même pilule orange ;
n'édite pas style.css.

## 4. Règles
- Préfixe de mes nouvelles classes : `fo-` + nom du module (ex. `fo-rdv-`) pour éviter les conflits.
- Responsive obligatoire : tablette (≤ 900px) et mobile (≤ 640px) → menu latéral caché + burger, grilles en 1 colonne, aucun défilement horizontal.
- Accessibilité : un seul <h1>, labels sur les champs, `aria-*` sur onglets/boutons, focus visible (déjà géré),
  `prefers-reduced-motion` respecté.
- Sécurité PHP : toute valeur affichée passe par `htmlspecialchars` (fonction `e()` du projet) ; formulaires en POST.
- Pas de nouvelle bibliothèque JS/CSS. JavaScript natif uniquement ; la page doit rester utilisable sans JS.
- Texte de l'interface en français.

## 5. Ce que je veux en retour
1. Mes pages complètes (PHP/HTML) utilisant les classes ci-dessus.
2. Le CSS additionnel éventuel (fichier séparé), commenté.
3. La liste des fichiers à inclure dans <head> et avant </body> (style.css, front.js).
Ne réécris pas style.css. Explique brièvement tes choix de composants.

## Mes pages à mettre en forme
[Décris ici : nom du module, pages (liste, formulaire, détail…), champs et données à afficher, actions possibles.]
```

---

## Fichiers à fournir avec le prompt

| Fichier | Pourquoi |
|---|---|
| `Views/assets/css/style.css` | Tous les styles (variables, marbre, boutons, cartes…). Les lignes 1–~325 suffisent pour la base ; la partie « Assistant nutrition (chatbot) » est facultative. |
| `Views/assets/js/front.js` | Menu mobile, animations d'apparition, onglets, parallaxe. |
| `Views/Shared/header.php` | Exemple de `<head>`, de menu latéral et de barre du haut. |
| `Views/Shared/footer.php` | Exemple de pied de page. |
| `Views/assets/img/food/*.svg` | Ingrédients flottants décoratifs (facultatif). |

Astuce : si l'IA ne peut pas lire toute la feuille, donnez-lui seulement le bloc `:root { … }` (variables) et les sections
« Boutons », « Entête », « Choix de l'état de santé » — elle recréera le reste dans le même esprit.
