<?php
/**
 * Contrôle de référencement d'une page, sans WordPress : on lit la page comme un robot.
 *
 *   php scripts/controle-seo.php http://localhost/madly-factory/
 *   php scripts/controle-seo.php https://www.example.fr/
 *   php scripts/controle-seo.php <page> <racine du site>   (si WordPress n'est pas à la racine)
 *
 * [OK] conforme, [!!] à regarder, [KO] à corriger. Le code de sortie est 1 s'il y a au moins un [KO].
 */
if (PHP_SAPI !== 'cli') {
    exit;
}

$url = $argv[1] ?? '';
if (!preg_match('#^https?://#', $url)) {
    fwrite(STDERR, "Usage : php scripts/controle-seo.php <adresse de la page>\n");
    exit(2);
}
$hote = parse_url($url, PHP_URL_HOST);
$local = in_array($hote, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($hote, '.localhost') || str_ends_with($hote, '.test');
// Racine du site : la racine du domaine, ou son premier dossier en local (WordPress installé dans un sous-dossier).
$racine = $argv[2] ?? preg_replace('#^(https?://[^/]+)(/[^/]+)?.*$#', $local ? '$1$2' : '$1', $url);
$racine = rtrim($racine, '/');

$ok = $alerte = $ko = 0;
function verdict(string $niveau, string $texte): void
{
    global $ok, $alerte, $ko;
    ${['OK' => 'ok', '!!' => 'alerte', 'KO' => 'ko'][$niveau]}++;
    echo "[$niveau] $texte\n";
}
function controle(bool $reussi, string $texte, string $echec = '', bool $bloquant = true): void
{
    verdict($reussi ? 'OK' : ($bloquant ? 'KO' : '!!'), $reussi || $echec === '' ? $texte : "$texte : $echec");
}
function titre(string $nom): void
{
    echo "\n== $nom\n";
}
function lire(string $adresse, bool $gzip = true): array
{
    $contexte = stream_context_create(['http' => [
        'header' => "User-Agent: controle-seo\r\n" . ($gzip ? "Accept-Encoding: gzip\r\n" : ''),
        'ignore_errors' => true,
        'follow_location' => 0,
        'timeout' => 40,
    ]]);
    $corps = @file_get_contents($adresse, false, $contexte);
    $entetes = $http_response_header ?? [];
    $code = isset($entetes[0]) && preg_match('#\s(\d{3})\s#', $entetes[0], $m) ? (int) $m[1] : 0;
    $h = [];
    foreach ($entetes as $ligne) {
        if (strpos($ligne, ':') !== false) {
            [$cle, $valeur] = explode(':', $ligne, 2);
            $h[strtolower(trim($cle))] = trim($valeur);
        }
    }
    if (($h['content-encoding'] ?? '') === 'gzip' && $corps !== false) {
        $corps = gzdecode($corps);
    }

    return ['code' => $code, 'corps' => (string) $corps, 'h' => $h];
}
function texte(string $html): string
{
    return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8')));
}

$page = lire($url);
$brut = lire($url, false);
$html = $page['corps'];
echo "Page contrôlée : $url\n";

titre('Réponse du serveur');
controle($page['code'] === 200, 'Code 200', 'code ' . $page['code']);
controle(isset($page['h']['content-encoding']), 'Page compressée (gzip)', 'pas de compression : page plus lourde', false);
controle(!$local ? str_starts_with($url, 'https://') : true, $local ? 'HTTPS : non exigé en local' : 'Adresse en HTTPS', 'la page est servie en clair');
controle(isset($page['h']['x-content-type-options']), 'En-tête de sécurité X-Content-Type-Options', '', false);
$poids = strlen($html);
controle($poids < 150000, 'HTML de ' . round($poids / 1024) . ' Ko', 'plus de 150 Ko', false);

titre('Balises de la page');
preg_match('#<head.*?</head>#s', $html, $m);
$tete = $m[0] ?? '';
$balise = static function (string $motif) use ($tete): string {
    return preg_match($motif, $tete, $m) ? html_entity_decode($m[1], ENT_QUOTES, 'UTF-8') : '';
};
controle((bool) preg_match('#<html[^>]+lang="fr#', $html), 'Langue de la page : français', 'attribut lang absent ou différent');
controle(str_contains($tete, 'name="viewport"'), 'Balise viewport');
controle(str_contains(strtolower($tete), 'charset'), 'Encodage déclaré');

$titre_page = $balise('#<title[^>]*>(.*?)</title>#s');
$n = mb_strlen($titre_page);
controle($n >= 30 && $n <= 65, "Titre de $n caractères : « $titre_page »", 'entre 30 et 65 caractères attendus');
$description = $balise('#<meta[^>]+name=["\']description["\'][^>]+content="([^"]*)"#');
$n = mb_strlen($description);
controle($n >= 70 && $n <= 165, "Description de $n caractères", 'entre 70 et 165 caractères attendus');
controle(substr_count($tete, '<title') === 1, 'Une seule balise title', 'plusieurs balises title');

$canonique = $balise('#<link[^>]+rel=["\']canonical["\'][^>]+href="([^"]*)"#');
controle($canonique !== '', 'Adresse canonique : ' . $canonique, 'absente');
if ($canonique !== '') {
    $meme = rtrim(preg_replace('#^https?://#', '', $canonique), '/') === rtrim(preg_replace('#^https?://#', '', $url), '/');
    controle($meme, 'La canonique est la page elle-même', 'elle pointe ailleurs : ' . $canonique, false);
}
$robots = preg_match('#<meta[^>]+name=["\']robots["\'][^>]+content=["\']([^"\']*)#', $tete, $r) ? $r[1] : '';
if (str_contains($robots, 'noindex')) {
    verdict($local ? '!!' : 'KO', 'Page en noindex' . ($local ? ' (normal en local, à retirer à la mise en ligne)' : ' : Google ne la gardera pas'));
} else {
    verdict('OK', 'Page indexable');
}

titre('Partage (Open Graph et cartes)');
foreach (['og:title', 'og:description', 'og:url', 'og:type', 'og:locale', 'og:image'] as $p) {
    controle($balise('#<meta[^>]+property="' . $p . '"[^>]+content="([^"]*)"#') !== '', "Balise $p", 'absente');
}
controle($balise('#<meta[^>]+name="twitter:card"[^>]+content="([^"]*)"#') !== '', 'Carte Twitter / X');
$image = $balise('#<meta[^>]+property="og:image"[^>]+content="([^"]*)"#');
if ($image !== '') {
    $fichier = lire($image, false);
    controle($fichier['code'] === 200, 'Image de partage accessible', 'code ' . $fichier['code']);
    $dim = @getimagesizefromstring($fichier['corps']);
    controle($dim && $dim[0] >= 1200 && $dim[1] >= 630, 'Image de partage d\'au moins 1200 x 630' . ($dim ? " ({$dim[0]} x {$dim[1]})" : ''), 'trop petite ou illisible');
    controle($balise('#<meta[^>]+property="og:image:alt"[^>]+content="([^"]*)"#') !== '', 'Texte alternatif de l\'image de partage', 'absent', false);
}

titre('Icônes');
preg_match_all('#<link[^>]+rel=["\'](?:shortcut )?(icon|apple-touch-icon)["\'][^>]*>#', $tete, $icones, PREG_SET_ORDER);
$types = array_column($icones, 1);
controle(in_array('icon', $types, true), 'Icône du site (favicon)', 'absente');
controle(in_array('apple-touch-icon', $types, true), 'Icône pour l\'écran d\'accueil des téléphones', 'absente', false);
foreach ($icones as $ic) {
    if (preg_match('#href=["\']([^"\']+)#', $ic[0], $h)) {
        $l = lire(str_starts_with($h[1], 'http') ? $h[1] : $racine . $h[1], false);
        controle($l['code'] === 200, 'Fichier d\'icône accessible : ' . basename($h[1]), 'code ' . $l['code']);
    }
}

titre('Données structurées');
preg_match_all('#<script[^>]+application/ld\+json[^>]*>(.*?)</script>#s', $html, $blocs);
$entites = [];
foreach ($blocs[1] as $i => $json) {
    $d = json_decode($json, true);
    controle(json_last_error() === JSON_ERROR_NONE, 'Bloc JSON-LD ' . ($i + 1) . ' valide', json_last_error_msg());
    foreach (($d['@graph'] ?? [$d]) as $e) {
        if (is_array($e)) {
            $entites[] = $e;
        }
    }
}
$par_type = [];
foreach ($entites as $e) {
    foreach ((array) ($e['@type'] ?? []) as $t) {
        $par_type[$t][] = $e;
    }
}
controle(isset($par_type['WebSite']), 'WebSite déclaré', '', false);
controle(!isset($par_type['WebSite'][0]['potentialAction']), 'Pas de boîte de recherche déclarée (le site n\'en a pas)', 'SearchAction présente', false);
$entreprise = $par_type['LocalBusiness'][0] ?? null;
controle($entreprise !== null, 'Entreprise locale (LocalBusiness) déclarée', 'absente');
if ($entreprise) {
    foreach (['name', 'url', 'telephone', 'email', 'image', 'description', 'areaServed', 'makesOffer'] as $c) {
        controle(!empty($entreprise[$c]), "LocalBusiness : champ $c", 'vide', in_array($c, ['name', 'url'], true));
    }
    controle(!empty($entreprise['address']), 'LocalBusiness : adresse', 'absente : à renseigner quand elle sera connue', false);
    $ids = array_filter(array_column($entites, '@id'));
    controle(count($ids) === count(array_unique($ids)), 'Chaque entité a un identifiant unique', 'doublon d\'identifiant');
}
if (isset($par_type['FAQPage'])) {
    $questions = count($par_type['FAQPage'][0]['mainEntity'] ?? []);
    $visibles = preg_match_all('#<details[\s>]#', $html);
    controle($questions === $visibles && $questions > 0, "FAQ : $questions questions déclarées, $visibles affichées", 'écart entre données et page');
}

titre('Titres');
preg_match_all('#<h([1-6])[^>]*>(.*?)</h\1>#s', $html, $titres, PREG_SET_ORDER);
$niveaux = array_map(fn ($t) => (int) $t[1], $titres);
$h1 = array_values(array_filter($titres, fn ($t) => $t[1] === '1'));
controle(count($h1) === 1, 'Un seul h1 : « ' . ($h1 ? mb_substr(texte($h1[0][2]), 0, 60) : '') . ' »', count($h1) . ' h1');
$saut = false;
for ($i = 1; $i < count($niveaux); $i++) {
    if ($niveaux[$i] > $niveaux[$i - 1] + 1) {
        $saut = true;
    }
}
controle(!$saut, 'Hiérarchie des titres sans saut de niveau', 'un titre saute un niveau');
controle(count(array_filter($titres, fn ($t) => texte($t[2]) === '')) === 0, 'Aucun titre vide', 'titre vide');

titre('Images');
preg_match_all('#<img[^>]*>#', $html, $images);
$sans_alt = $sans_dim = $alt_long = $priorites = 0;
$vus_alt = [];
foreach ($images[0] as $img) {
    if (!preg_match('#\salt=("[^"]*"|\'[^\']*\')#', $img, $a)) {
        $sans_alt++;
    } elseif (mb_strlen(trim($a[1], '"\'')) > 125) {
        $alt_long++;
    }
    if (!preg_match('#\swidth="\d+"#', $img) || !preg_match('#\sheight="\d+"#', $img)) {
        $sans_dim++;
    }
    if (str_contains($img, 'fetchpriority="high"')) {
        $priorites++;
    }
}
$total = count($images[0]);
controle($sans_alt === 0, "$total images, toutes avec un attribut alt", "$sans_alt sans attribut alt");
controle($alt_long === 0, 'Textes alternatifs de 125 caractères au plus', "$alt_long trop longs", false);
controle($sans_dim === 0, 'Dimensions déclarées (pas de saut de mise en page)', "$sans_dim sans largeur ou hauteur", false);
controle($priorites <= 1, 'Une seule image prioritaire', "$priorites images prioritaires", false);

titre('Liens');
preg_match_all('#<a\s([^>]*)>(.*?)</a>#s', $html, $liens, PREG_SET_ORDER);
$vides = $sans_rel = $dehors = 0;
foreach ($liens as $l) {
    $nom = texte($l[2]);
    if ($nom === '' && !preg_match('#aria-label="[^"]+"#', $l[1]) && !preg_match('#<img[^>]+alt="[^"]+"#', $l[2])) {
        $vides++;
    }
    if (preg_match('#target="_blank"#', $l[1]) && !preg_match('#rel="[^"]*noopener#', $l[1])) {
        $sans_rel++;
    }
    if (preg_match('#href="(https?://[^"]+)"#', $l[1], $h) && parse_url($h[1], PHP_URL_HOST) !== $hote) {
        $dehors++;
    }
}
controle($vides === 0, count($liens) . ' liens, tous avec un nom lisible', "$vides sans texte ni libellé");
controle($sans_rel === 0, 'Liens externes ouverts dans un nouvel onglet protégés (noopener)', "$sans_rel sans rel=\"noopener\"");
echo "     (liens vers d'autres sites : $dehors)\n";
controle(str_contains($html, 'href="tel:'), 'Numéro de téléphone cliquable', 'aucun lien tel:', false);

titre('Contenu');
$corps = preg_replace('#<(script|style|noscript|svg)\b.*?</\1>#s', ' ', $html);
$visible = texte($corps);
$mots = preg_match_all('/\p{L}[\p{L}\'’-]*/u', $visible);
controle($mots >= 300, "$mots mots de texte", 'moins de 300 mots', false);
foreach (['photobooth', 'borne photo', 'Doubs', 'Haute-Saône', 'Besançon', 'mariage', 'anniversaire', 'devis'] as $terme) {
    controle(mb_stripos($visible, $terme) !== false, "Le texte contient « $terme »", 'absent', false);
}
controle(preg_match('#<main[\s>]#', $html) === 1, 'Zone principale (main)');
controle(preg_match('#<nav[\s>]#', $html) === 1, 'Menu de navigation (nav)');

titre('Ressources de tiers');
preg_match_all('#(?:src|href)=["\'](https?://[^"\']+)#', $html, $res);
$externes = [];
foreach ($res[1] as $u) {
    $x = parse_url($u, PHP_URL_HOST);
    if ($x && $x !== $hote && !in_array($x, ['www.instagram.com', 'www.facebook.com', 'schema.org', 'www.w3.org'], true)) {
        $externes[$x] = true;
    }
}
controle(!$externes, 'Aucune ressource chargée depuis un autre site', implode(', ', array_keys($externes)), false);
if (!$local) {
    controle(!preg_match('#(?:src|href)=["\']http://#', $html), 'Aucune ressource en HTTP (contenu mixte)', 'ressource en http://');
}

titre('Fichiers du site');
$plan = lire($racine . '/sitemap.xml', false);
controle($plan['code'] === 200 && str_contains($plan['corps'], '<urlset'), 'Plan du site (sitemap.xml)', 'code ' . $plan['code'], false);
if ($plan['code'] === 200) {
    preg_match_all('#<loc>([^<]+)</loc>#', $plan['corps'], $locs);
    controle(in_array(rtrim($url, '/') . '/', $locs[1], true) || in_array($url, $locs[1], true), 'La page est dans le plan du site', 'absente du plan', false);
    $exemple = array_filter($locs[1], fn ($u) => str_contains($u, 'bonjour-tout-le-monde') || str_contains($u, 'hello-world'));
    controle(!$exemple, 'Aucun contenu d\'exemple dans le plan du site', implode(', ', $exemple));
}
$robots_txt = lire($racine . '/robots.txt', false);
if ($robots_txt['code'] === 200) {
    controle(str_contains($robots_txt['corps'], 'Sitemap:'), 'robots.txt déclare le plan du site', 'ligne Sitemap absente', false);
    controle(!preg_match('#^Disallow:\s*/\s*$#m', $robots_txt['corps']) || $local, 'robots.txt n\'interdit pas tout le site', 'Disallow: /');
} else {
    verdict($local ? '!!' : 'KO', 'robots.txt introuvable' . ($local ? ' (normal si le site est dans un sous-dossier)' : ''));
}
$absente = lire(rtrim($url, '/') . '/cette-page-ne-doit-pas-exister-' . mt_rand(1000, 9999) . '/', false);
controle($absente['code'] === 404, 'Une page inexistante répond 404', 'code ' . $absente['code'] . ' : fausse page d\'erreur');
$flux = lire($racine . '/feed/', false);
controle($flux['code'] !== 200 || $local, 'Pas de flux RSS public', 'flux accessible', false);

echo "\nBilan : $ok conformes, $alerte à regarder, $ko à corriger\n";
exit($ko > 0 ? 1 : 0);
