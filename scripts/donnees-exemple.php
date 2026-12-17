<?php
// Contenu de départ pour le site local (formules et coordonnées des clients) :
//   wp eval-file scripts/donnees-exemple.php            premier remplissage
//   wp eval-file scripts/donnees-exemple.php remplacer   efface les formules, options et questions existantes puis recrée tout
// À remplacer par les vraies saisies dans le back-office avant la mise en ligne.

if (wp_get_environment_type() !== 'local') {
    WP_CLI::error('Réservé au site local.');
}
$existantes = get_posts(['post_type' => ['mf_formule', 'mf_option', 'mf_question'], 'post_status' => 'any', 'numberposts' => -1]);
if ($existantes) {
    if (($args[0] ?? '') !== 'remplacer') {
        WP_CLI::error('Des contenus existent déjà. Pour les remplacer : wp eval-file scripts/donnees-exemple.php remplacer');
    }
    foreach ($existantes as $ancienne) {
        wp_delete_post($ancienne->ID, true);
    }
}

$ajouter = function (string $type, string $titre, int $ordre, array $champs): void {
    $id = wp_insert_post(['post_type' => $type, 'post_title' => $titre, 'post_status' => 'publish', 'menu_order' => $ordre]);
    foreach ($champs as $cle => $valeur) {
        update_post_meta($id, '_mf_' . $cle, $valeur);
    }
};

$ajouter('mf_formule', 'Mini', 1, ['prix' => '250', 'etiquette' => 'Pour une petite fête', 'inclus' => "200 impressions\n15 réimpressions offertes\n−20 % sur le livre d'or audio", 'note' => 'LOVE lumineux : 130 €']);
$ajouter('mf_formule', 'Maxi', 2, ['prix' => '350', 'etiquette' => 'Pour une grande fête', 'inclus' => "400 impressions\n25 réimpressions offertes\n−40 % sur le livre d'or audio", 'note' => 'LOVE lumineux : 115 €']);
$ajouter('mf_formule', 'Madly', 3, ['prix' => '450', 'mise_en_avant' => '1', 'etiquette' => 'La plus complète', 'inclus' => "Impressions illimitées\n50 réimpressions offertes\nLivre d'or audio inclus", 'note' => 'LOVE lumineux : 100 €']);
$ajouter('mf_formule', 'Pro', 4, ['sur_devis' => '1', 'etiquette' => 'Entreprises et grands événements', 'inclus' => "Séminaires, soirées d'entreprise, salons\nCadre aux couleurs de l'entreprise\nLivraison et installation possibles"]);

$ajouter('mf_option', "Livre d'or audio", 1, ['prix' => '50', 'description' => "Vos invités laissent un message de vive voix, à réécouter après la fête. Remisé avec Mini (40 €) et Maxi (30 €), inclus avec Madly."]);
$ajouter('mf_option', 'LOVE lumineux', 2, ['prix' => '150', 'description' => 'Des lettres LOVE géantes et lumineuses. 130 € avec Mini, 115 € avec Maxi, 100 € avec Madly.']);
$ajouter('mf_option', '25 réimpressions en plus', 3, ['prix' => '15', 'a_partir_de' => '1', 'description' => 'Des réimpressions en plus de celles de votre formule, par paquets de 25.']);
$ajouter('mf_option', 'Livraison et installation', 4, ['prix' => '60', 'a_partir_de' => '1', 'description' => 'Nous l\'apportons et l\'installons chez vous. Le prix dépend de la distance et figure sur le devis.']);

$ajouter('mf_question', 'Où récupérer la borne ?', 1, ['reponse' => "Entre Besançon et Rioz, et c'est gratuit. Vous pouvez passer dès le mercredi. Nous vous donnons l'adresse exacte quand vous réservez."]);
$ajouter('mf_question', "Est-ce difficile à installer ?", 2, ['reponse' => 'Une notice et une vidéo détaillent chaque étape. Et si une question vous vient pendant le week-end, vous pouvez nous appeler.']);
$ajouter('mf_question', 'Comment réserver une date ?', 3, ['reponse' => "Vous nous envoyez une demande de devis. La date est à vous dès que le contrat est signé et l'acompte versé."]);
$ajouter('mf_question', 'Peut-on personnaliser le cadre photo ?', 4, ['reponse' => 'Oui, c\'est compris dans toutes les formules. Vous choisissez votre texte, votre décor et vos couleurs, et nous créons un cadre unique, à votre image.']);
$ajouter('mf_question', 'Que devient la caution ?', 5, ['reponse' => 'Nous vous la demandons au retrait et nous vous la rendons quand la borne revient, une fois le matériel vérifié.']);
$ajouter('mf_question', 'Comment arrivent les photos ?', 6, ['reponse' => 'Par transfert en ligne : vous recevez tous les fichiers numériques. Vous les retrouvez aussi dans une galerie privée, protégée par un mot de passe, à revoir et à partager.']);
$ajouter('mf_question', 'Avez-vous plusieurs bornes ?', 7, ['reponse' => "Non, une seule, assemblée à la main dans le Jura. C'est pour cela qu'une date réservée est bloquée : écrivez-nous dès que vous la connaissez."]);
$ajouter('mf_question', 'Livrez-vous ?', 8, ['reponse' => 'Oui, sur devis et selon nos disponibilités, à partir de 60 €.']);

update_option('mf_infos', [
    'telephone' => '07 66 80 60 65',
    'email' => 'contact@madlyfactory.fr',
    'instagram' => 'https://www.instagram.com/madlyfactory/',
    'departements' => 'Doubs, Haute-Saône',
    'zones' => "Besançon | retrait gratuit entre Besançon et Rioz\nRioz | retrait gratuit entre Besançon et Rioz\nVesoul | livraison sur devis, partout en Haute-Saône\nMontbéliard | livraison sur devis\nPontarlier | livraison sur devis\nBaume-les-Dames\nOrnans\nMarnay\nLure\nLuxeuil-les-Bains\nGray\nMorteau\nAudincourt\nHéricourt",
    'annonce' => 'Pour fêter notre ouverture : 10 % de réduction sur votre forfait pour toute réservation confirmée par un acompte entre le 1er janvier et le 1er mars 2027. Non cumulable avec d\'autres offres.',
    'annonce_fin' => '2027-03-01',
]);

// Page d'accueil provisoire, remplacée par scripts/creer-accueil.ps1.
if (!get_option('page_on_front')) {
    $page = wp_insert_post([
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => 'Accueil',
        'post_content' => "[mf_formules bouton=\"Demander un devis\" lien=\"#devis\"]\n\n[mf_options]\n\n[mf_carte]\n\n[mf_faq]",
    ]);
    update_option('show_on_front', 'page');
    update_option('page_on_front', $page);
}

WP_CLI::success('Contenu de départ créé.');
