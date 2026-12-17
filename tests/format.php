<?php
// Lancement : php tests/format.php

require __DIR__ . '/../wp-content/plugins/madly-contenu/includes/format.php';

$echecs = 0;
$total = 0;

function verifier(string $nom, mixed $obtenu, mixed $attendu): void
{
    global $echecs, $total;
    $total++;
    if ($obtenu !== $attendu) {
        $echecs++;
        echo "ECHEC $nom : " . var_export($obtenu, true) . ' au lieu de ' . var_export($attendu, true) . PHP_EOL;
    }
}

verifier('prix simple', mf_nettoyer_prix('290'), '290');
verifier('prix avec euro et virgule', mf_nettoyer_prix(' 1 250,50 € '), '1250.50');
verifier('prix en toutes lettres', mf_nettoyer_prix('gratuit'), '');
verifier('prix négatif', mf_nettoyer_prix('-5'), '');
verifier('format entier', mf_formater_prix('290'), "290\u{00A0}€");
verifier('format décimal', mf_formater_prix('1250.50'), "1\u{202F}250,50\u{00A0}€");
verifier('format vide', mf_formater_prix(''), '');
verifier('lignes', mf_lignes("Tirages\r\n\r\n  Galerie  \n"), ['Tirages', 'Galerie']);
verifier('annonce vide', mf_annonce_active('  ', '', '2026-12-14'), false);
verifier('annonce sans fin', mf_annonce_active('Promo', '', '2026-12-14'), true);
verifier('annonce le dernier jour', mf_annonce_active('Promo', '2026-12-14', '2026-12-14'), true);
verifier('annonce expirée', mf_annonce_active('Promo', '2026-12-13', '2026-12-14'), false);
verifier('lien téléphone', mf_lien_telephone('03 81 00 00 00'), 'tel:+33381000000');
verifier('téléphone international', mf_telephone_international('07 66 80 60 65'), '+33 7 66 80 60 65');
verifier('téléphone déjà international', mf_telephone_international('+33766806065'), '+33 7 66 80 60 65');
verifier('téléphone vide', mf_telephone_international(''), '');
verifier('zones avec précision', mf_zones("Besançon | retrait gratuit\nVesoul\n | \n"), [['ville' => 'Besançon', 'precision' => 'retrait gratuit'], ['ville' => 'Vesoul', 'precision' => '']]);
verifier('pseudo instagram', mf_pseudo_instagram('https://www.instagram.com/madlyfactory/'), '@madlyfactory');
verifier('pseudo instagram absent', mf_pseudo_instagram(''), 'Instagram');

verifier('clé de ville accentuée', mf_nom_cle('Besançon'), 'besancon');
verifier('clé de ville avec tirets', mf_nom_cle(' Luxeuil les Bains '), 'luxeuil-les-bains');
verifier('clé de ville avec apostrophe', mf_nom_cle("L’Isle-sur-le-Doubs"), 'l-isle-sur-le-doubs');
verifier('clé de ville et ligature', mf_nom_cle('Cœuve'), 'coeuve');
verifier('majuscule initiale accentuée', mf_majuscule_initiale('électricité'), 'Électricité');
verifier('majuscule initiale vide', mf_majuscule_initiale(''), '');
verifier('précision de retrait', mf_precision_retrait('Retrait gratuit entre Besançon et Rioz'), true);
verifier('précision de livraison', mf_precision_retrait('livraison sur devis'), false);
$proj = ['lon0' => 5.3, 'lat0' => 48.05, 'echelle' => 880, 'marge' => 20];
verifier('projection du coin', mf_projeter(48.05, 5.3, $proj), [20.0, 20.0]);
verifier('projection vers le sud', mf_projeter(47.05, 5.3, $proj)[1], 900.0);
verifier('projection vers l’est', mf_projeter(48.05, 6.3, $proj)[0] > mf_projeter(48.05, 5.3, $proj)[0], true);
verifier('un degré de longitude est plus court qu’un de latitude', (mf_projeter(47.0, 6.3, $proj)[0] - mf_projeter(47.0, 5.3, $proj)[0]) < 880, true);
$bon = ['nom' => ' Léa  Martin ', 'mail' => 'lea@example.org', 'date' => '2027-06-12', 'accord' => '1', 'message' => "Bonjour\r\nmariage"];
verifier('devis valide', mf_valider_devis($bon)['erreurs'], []);
verifier('devis nom nettoyé', mf_valider_devis($bon)['valeurs']['nom'], 'Léa Martin');
verifier('devis message conservé', mf_valider_devis($bon)['valeurs']['message'], "Bonjour\nmariage");
verifier('devis sans accord', mf_valider_devis(array_merge($bon, ['accord' => '']))['erreurs'], ['accord']);
verifier('devis mail faux', mf_valider_devis(array_merge($bon, ['mail' => 'lea@']))['erreurs'], ['mail']);
verifier('devis date impossible', mf_valider_devis(array_merge($bon, ['date' => '2027-02-30']))['erreurs'], ['date']);
verifier('devis date vide permise', mf_valider_devis(array_merge($bon, ['date' => '']))['erreurs'], []);
verifier('devis en-tête injecté', mf_valider_devis(array_merge($bon, ['nom' => "Léa\r\nBcc: x@y.z"]))['valeurs']['nom'], 'Léa Bcc: x@y.z');
verifier('devis champ tableau', mf_valider_devis(array_merge($bon, ['nom' => ['a']]))['erreurs'], ['nom']);
verifier('jeton valide', mf_jeton_devis_valide(mf_jeton_devis(1000, 'cle'), 1010, 'cle'), true);
verifier('jeton trop rapide', mf_jeton_devis_valide(mf_jeton_devis(1000, 'cle'), 1001, 'cle'), false);
verifier('jeton trop vieux', mf_jeton_devis_valide(mf_jeton_devis(1000, 'cle'), 9000, 'cle'), false);
verifier('jeton falsifié', mf_jeton_devis_valide('1000.abc', 1010, 'cle'), false);
verifier('jeton autre clé', mf_jeton_devis_valide(mf_jeton_devis(1000, 'cle'), 1010, 'autre'), false);

echo ($total - $echecs) . "/$total tests réussis" . PHP_EOL;
exit($echecs ? 1 : 0);
