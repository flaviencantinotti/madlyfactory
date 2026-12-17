<?php
// Fonctions sans dépendance à WordPress, testées dans tests/format.php.

/** "1 250,50 €" devient "1250.50". Saisie invalide : chaîne vide. */
function mf_nettoyer_prix(string $saisie): string
{
    $valeur = str_replace(['€', ' ', "\u{00A0}", "\u{202F}"], '', trim($saisie));
    $valeur = str_replace(',', '.', $valeur);

    return preg_match('/^\d+(\.\d{1,2})?$/', $valeur) ? $valeur : '';
}

function mf_formater_prix(string $prix): string
{
    if ($prix === '') {
        return '';
    }
    $nombre = (float) $prix;
    $decimales = floor($nombre) === $nombre ? 0 : 2;

    return number_format($nombre, $decimales, ',', "\u{202F}") . "\u{00A0}€";
}

/** Une entrée par ligne non vide. */
function mf_lignes(string $texte): array
{
    $lignes = preg_split('/\R/', $texte) ?: [];

    return array_values(array_filter(array_map('trim', $lignes), 'strlen'));
}

/** Les dates sont au format AAAA-MM-JJ. Sans date de fin, l'annonce reste affichée. */
function mf_annonce_active(string $texte, string $fin, string $aujourdhui): bool
{
    if (trim($texte) === '') {
        return false;
    }

    return $fin === '' || $aujourdhui <= $fin;
}

/** Une seule ligne : espaces et retours à la ligne ramenés à un espace, longueur limitée. */
function mf_ligne_simple(string $texte, int $max): string
{
    $texte = preg_replace('/[\x00-\x1F\x7F\s]+/u', ' ', $texte) ?? '';

    return mb_substr(trim($texte), 0, $max);
}

/** Contrôle d'une demande de devis. Renvoie les valeurs nettoyées et les champs en erreur. */
function mf_valider_devis(array $saisie): array
{
    $lire = fn (string $cle): string => is_string($saisie[$cle] ?? null) ? $saisie[$cle] : '';

    $valeurs = [
        'nom' => mf_ligne_simple($lire('nom'), 100),
        'mail' => mf_ligne_simple($lire('mail'), 150),
        'date' => mf_ligne_simple($lire('date'), 10),
        'lieu' => mf_ligne_simple($lire('lieu'), 100),
        'formule' => mf_ligne_simple($lire('formule'), 100),
        'message' => mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', str_replace("\r\n", "\n", $lire('message'))) ?? ''), 0, 2000),
    ];

    $erreurs = [];
    if ($valeurs['nom'] === '') {
        $erreurs[] = 'nom';
    }
    if (filter_var($valeurs['mail'], FILTER_VALIDATE_EMAIL) === false) {
        $erreurs[] = 'mail';
    }
    if ($valeurs['date'] !== '') {
        $date = [];
        $valide = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valeurs['date'], $date) === 1 && checkdate((int) $date[2], (int) $date[3], (int) $date[1]);
        if (!$valide) {
            $erreurs[] = 'date';
        }
    }
    if ($lire('accord') !== '1') {
        $erreurs[] = 'accord';
    }

    return ['valeurs' => $valeurs, 'erreurs' => $erreurs];
}

/** Jeton posé dans le formulaire : l'heure d'affichage, signée. Bloque les envois instantanés des robots. */
function mf_jeton_devis(int $heure, string $secret): string
{
    return $heure . '.' . hash_hmac('sha256', (string) $heure, $secret);
}

function mf_jeton_devis_valide(string $jeton, int $maintenant, string $secret): bool
{
    $morceaux = explode('.', $jeton, 2);
    if (count($morceaux) !== 2 || !ctype_digit($morceaux[0])) {
        return false;
    }
    if (!hash_equals(hash_hmac('sha256', $morceaux[0], $secret), $morceaux[1])) {
        return false;
    }
    $ecoule = $maintenant - (int) $morceaux[0];

    return $ecoule >= 3 && $ecoule <= 7200;
}

function mf_lien_telephone(string $numero): string
{
    $chiffres = preg_replace('/[^\d+]/', '', $numero);
    if (preg_match('/^0\d{9}$/', $chiffres)) {
        $chiffres = '+33' . substr($chiffres, 1);
    }

    return 'tel:' . $chiffres;
}

/** Numéro au format international lisible (+33 7 66 80 60 65), tel que les moteurs de recherche l'attendent. */
function mf_telephone_international(string $numero): string
{
    $chiffres = substr(mf_lien_telephone($numero), 4);
    if (preg_match('/^\+33(\d)(\d{2})(\d{2})(\d{2})(\d{2})$/', $chiffres, $m)) {
        return "+33 $m[1] $m[2] $m[3] $m[4] $m[5]";
    }

    return $chiffres;
}

/** Une zone par ligne, au format « Ville | précision ». La précision est facultative. */
function mf_zones(string $texte): array
{
    $zones = [];
    foreach (mf_lignes($texte) as $ligne) {
        [$ville, $precision] = array_pad(array_map('trim', explode('|', $ligne, 2)), 2, '');
        if ($ville !== '') {
            $zones[] = ['ville' => $ville, 'precision' => $precision];
        }
    }

    return $zones;
}

/** Le nom du compte Instagram, à partir de l'adresse de la page : « @madlyfactory ». */
function mf_pseudo_instagram(string $adresse): string
{
    $chemin = trim((string) parse_url($adresse, PHP_URL_PATH), '/');
    $pseudo = explode('/', $chemin)[0];

    return preg_match('/^[A-Za-z0-9._]{1,30}$/', $pseudo) === 1 ? '@' . $pseudo : 'Instagram';
}

/** « Luxeuil-les-Bains » et « luxeuil les bains » donnent la même clé : « luxeuil-les-bains ». */
function mf_nom_cle(string $nom): string
{
    $nom = mb_strtolower(trim($nom), 'UTF-8');
    $nom = strtr($nom, [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i',
        'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'œ' => 'oe', 'æ' => 'ae', 'ÿ' => 'y',
    ]);

    return trim(preg_replace('/[^a-z0-9]+/', '-', $nom) ?? '', '-');
}

function mf_majuscule_initiale(string $texte): string
{
    return mb_strtoupper(mb_substr($texte, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($texte, 1, null, 'UTF-8');
}

/** Latitude et longitude en coordonnées de la carte, à plat, avec la longitude corrigée pour que les distances restent justes. */
function mf_projeter(float $lat, float $lon, array $p): array
{
    $k = cos(deg2rad(47.3)) * $p['echelle'];

    return [round($p['marge'] + ($lon - $p['lon0']) * $k, 1), round($p['marge'] + ($p['lat0'] - $lat) * $p['echelle'], 1)];
}

/** Vrai quand la précision d'une zone parle du retrait de la borne. */
function mf_precision_retrait(string $precision): bool
{
    return stripos($precision, 'retrait') !== false;
}
