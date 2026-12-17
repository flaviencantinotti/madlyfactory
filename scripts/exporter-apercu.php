<?php
/**
 * Aperçu statique de l'accueil, pour le montrer sans serveur PHP (GitHub Pages, par exemple).
 *
 * Usage : php scripts/exporter-apercu.php <dossier-de-sortie> [adresse-du-site] [adresse-publique]
 *   dossier-de-sortie : créé ou vidé, avec index.html et les fichiers qu'il utilise
 *   adresse-du-site   : le site local, par défaut http://localhost/madly-factory
 *   adresse-publique  : l'adresse où l'aperçu sera publié, pour les balises de partage (facultatif)
 *
 * Le site doit tourner pendant l'export. Rien n'est modifié sur le site : la page est lue comme un visiteur,
 * ses fichiers (feuilles de style, scripts, polices, images) sont copiés, et les adresses sont rendues relatives.
 * Le formulaire de devis n'envoie rien dans l'aperçu : il affiche un message de démonstration.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$sortie = rtrim(str_replace('\\', '/', $argv[1] ?? ''), '/');
$site = rtrim($argv[2] ?? 'http://localhost/madly-factory', '/');
$public = rtrim($argv[3] ?? '', '/');
if ($sortie === '') {
    fwrite(STDERR, "Usage : php scripts/exporter-apercu.php <dossier-de-sortie> [adresse-du-site] [adresse-publique]\n");
    exit(2);
}

function lire(string $url): ?string
{
    $contexte = stream_context_create(['http' => ['timeout' => 60, 'ignore_errors' => true, 'header' => "Accept-Encoding: identity\r\n"]]);
    $corps = @file_get_contents($url, false, $contexte);
    $code = 0;
    foreach ($http_response_header ?? [] as $ligne) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $ligne, $m)) {
            $code = (int) $m[1];
        }
    }

    return ($corps !== false && $code >= 200 && $code < 300) ? $corps : null;
}

function ecrire(string $chemin, string $contenu): void
{
    $dossier = dirname($chemin);
    if (!is_dir($dossier)) {
        mkdir($dossier, 0777, true);
    }
    file_put_contents($chemin, $contenu);
}

/** Chemin relatif de $cible vu depuis le fichier $depuis (tous deux relatifs à la racine de l'aperçu). */
function relatif(string $depuis, string $cible): string
{
    $a = array_filter(explode('/', dirname($depuis)), fn ($p) => $p !== '' && $p !== '.');
    $b = explode('/', $cible);
    while ($a && $b && reset($a) === reset($b) && count($b) > 1) {
        array_shift($a);
        array_shift($b);
    }

    return str_repeat('../', count($a)) . implode('/', $b);
}

/** Chemin d'un fichier du site (sans requête ni ancre), ou null si l'adresse n'en désigne pas un. */
function chemin_fichier(string $url, string $site): ?string
{
    $url = html_entity_decode($url, ENT_QUOTES);
    if (strpos($url, $site . '/') !== 0) {
        return null;
    }
    $reste = preg_replace('/[?#].*$/', '', substr($url, strlen($site) + 1));
    if ($reste === '' || substr($reste, -1) === '/' || !preg_match('/\.[a-z0-9]{2,5}$/i', $reste)) {
        return null;
    }
    if (preg_match('#^(wp-json|xmlrpc|wp-login|wp-admin|feed|wp-comments)#', $reste)) {
        return null;
    }

    return $reste;
}

function nettoyer_dossier(string $dossier): void
{
    if (!is_dir($dossier)) {
        return;
    }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dossier, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }
}

$html = lire($site . '/');
if ($html === null) {
    fwrite(STDERR, "Impossible de lire $site/ : le site tourne-t-il ?\n");
    exit(1);
}

nettoyer_dossier($sortie);

// 1. Adresses de fichiers présentes dans la page.
$trouvees = [];
if (preg_match_all('/\b(?:href|src|poster|content|data-[a-z-]+)=("|\')([^"\']*)\1/i', $html, $m)) {
    $trouvees = array_merge($trouvees, $m[2]);
}
if (preg_match_all('/\bsrcset=("|\')([^"\']*)\1/i', $html, $m)) {
    foreach ($m[2] as $jeu) {
        foreach (explode(',', $jeu) as $element) {
            $trouvees[] = preg_split('/\s+/', trim($element))[0];
        }
    }
}
if (preg_match_all('/url\(\s*(["\']?)([^)"\']+)\1\s*\)/i', $html, $m)) {
    $trouvees = array_merge($trouvees, $m[2]);
}

$fichiers = []; // adresse brute => chemin relatif
foreach (array_unique($trouvees) as $brute) {
    $chemin = chemin_fichier($brute, $site);
    if ($chemin !== null) {
        $fichiers[$brute] = $chemin;
    }
}

// 2. Téléchargement, avec lecture des feuilles de style pour y trouver polices et images.
$faits = [];
$manquants = [];
$file = array_values(array_unique($fichiers));
while ($file) {
    $chemin = array_shift($file);
    if (isset($faits[$chemin])) {
        continue;
    }
    $faits[$chemin] = true;
    $contenu = lire($site . '/' . $chemin);
    if ($contenu === null) {
        $manquants[] = $chemin;
        continue;
    }
    if (preg_match('/\.css$/i', $chemin)) {
        $contenu = preg_replace_callback('/url\(\s*(["\']?)([^)"\']+)\1\s*\)/i', function ($r) use ($site, $chemin, &$file) {
            $ref = html_entity_decode($r[2], ENT_QUOTES);
            if (strpos($ref, 'data:') === 0 || $ref === '') {
                return $r[0];
            }
            if (preg_match('#^https?://#i', $ref)) {
                $cible = chemin_fichier($ref, $site);
                if ($cible === null) {
                    return $r[0];
                }
                $file[] = $cible;

                return 'url("' . relatif($chemin, $cible) . '")';
            }
            $absolu = $site . '/' . dirname($chemin) . '/' . preg_replace('/[?#].*$/', '', $ref);
            $absolu = preg_replace('#/[^/]+/\.\./#', '/', $absolu);
            $cible = chemin_fichier($absolu, $site);
            if ($cible !== null) {
                $file[] = $cible;
            }

            return $r[0];
        }, $contenu);
    }
    ecrire($sortie . '/' . $chemin, $contenu);
}

// 3. Réécriture de la page.
$page = $html;
uksort($fichiers, fn ($a, $b) => strlen($b) <=> strlen($a));
foreach ($fichiers as $brute => $chemin) {
    $page = str_replace($brute, $chemin, $page);
}

// Liens techniques inutiles dans un aperçu.
$page = preg_replace('#<link[^>]+(?:wp-json|xmlrpc|EditURI|pingback|shortlink|rel=["\']alternate["\'])[^>]*>\s*#i', '', $page);

// Le formulaire n'envoie rien : il affiche un message.
$page = preg_replace('#(<form[^>]*\baction=)(["\'])[^"\']*admin-post\.php[^"\']*\2#i', '$1$2#devis$2', $page);

// Adresses restantes : l'adresse publique si elle est connue, sinon la page elle-même.
$cible = $public !== '' ? $public . '/' : './';
$page = str_replace([$site . '/', str_replace('/', '\/', $site) . '\/'], [$cible, str_replace('/', '\/', $cible)], $page);
$page = str_replace([$site, str_replace('/', '\/', $site)], [rtrim($cible, '/') === '.' ? '.' : rtrim($cible, '/'), rtrim($cible, '/') === '.' ? '.' : str_replace('/', '\/', rtrim($cible, '/'))], $page);

$demo = <<<'JS'
<script>
(function () {
  var champ = document.getElementById('mf-nom');
  var formulaire = champ && champ.closest('form');
  if (!formulaire) { return; }
  formulaire.addEventListener('submit', function (e) {
    e.preventDefault();
    var avant = formulaire.parentNode.querySelector('.mf-devis-message');
    if (avant) { avant.remove(); }
    var message = document.createElement('p');
    message.className = 'mf-devis-message';
    message.setAttribute('role', 'status');
    message.textContent = "Version de démonstration : l'envoi des demandes est désactivé.";
    formulaire.parentNode.insertBefore(message, formulaire);
  });
})();
</script>
JS;
$page = preg_replace('#</body>#i', $demo . "\n</body>", $page, 1);

ecrire($sortie . '/index.html', $page);
ecrire($sortie . '/.nojekyll', '');
ecrire($sortie . '/robots.txt', "User-agent: *\nDisallow: /\n");

// 4. Bilan.
$octets = 0;
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sortie, FilesystemIterator::SKIP_DOTS)) as $f) {
    $octets += $f->getSize();
}
echo count($faits) - count($manquants) . ' fichiers copiés, ' . round($octets / 1024) . " Ko au total\n";
foreach ($manquants as $m) {
    echo "Introuvable : $m\n";
}
$reste = preg_match_all('#https?://localhost[^"\'\s)<]*#i', $page, $r) ? array_unique($r[0]) : [];
foreach ($reste as $u) {
    echo "Adresse locale restante dans la page : $u\n";
}
echo "Aperçu écrit dans $sortie/index.html\n";
