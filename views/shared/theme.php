<?php
/** Thème commun à tout le site : à appeler juste avant </head>. */
if (!function_exists('medlink_theme')) {
    function medlink_theme($backOffice = false)
    {
        $views = str_replace('\\', '/', dirname(__DIR__));
        $doc = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        $url = $doc !== '' && stripos($views, $doc) === 0 ? substr($views, strlen($doc)) : '';
        $v = fn($file) => $url . '/assets/' . $file . '?v=' . (int) @filemtime($views . '/assets/' . $file);
        // Back office : palette bleu nuit, pour le distinguer du site (vert).
        if ($backOffice) {
            echo '<script>document.documentElement.classList.add("mlk-bo")</script>' . "\n";
        }
        echo '<link rel="stylesheet" href="' . htmlspecialchars($v('medlink-theme.css')) . '">' . "\n";
        echo '<script src="' . htmlspecialchars($v('medlink-dark.js')) . '"></script>' . "\n";
        echo '<script src="' . htmlspecialchars($v('medlink-tunisie.js')) . '"></script>' . "\n";
        echo '<script src="' . htmlspecialchars($v('medlink-3d.js')) . '" defer></script>' . "\n";
        echo '<script src="' . htmlspecialchars($v('medlink-circle.js')) . '" defer></script>' . "\n";
    }
}
