# Importe les photos d'illustration dans la médiathèque locale puis construit l'accueil dans Elementor.
# Relançable : une photo déjà importée n'est pas importée deux fois.
param(
    [string]$Xampp = 'C:\xampp',
    [string]$Dossier = 'madly-factory',
    [string]$DossierPhotos = (Join-Path (Split-Path (Split-Path $PSScriptRoot -Parent) -Parent) 'maquettes\photos')
)

$ErrorActionPreference = 'Stop'
$site = Join-Path $Xampp "htdocs\$Dossier"
$php = Join-Path $Xampp 'php\php.exe'
$wpcli = Join-Path $env:LOCALAPPDATA 'madly-factory-outils\wp-cli.phar'

# La bibliothèque GD est chargée pour ces commandes seulement : l'import génère les tailles d'image.
function Invoke-Wp { & $php -d extension=gd $wpcli "--path=$site" @args; if ($LASTEXITCODE -ne 0) { throw 'Commande WP-CLI en échec.' } }

$liste = @(
    @{ Fichier = 'cabine.jpg'; Nom = 'photo-accueil-cabine'; Alt = 'Photomaton en bois avec un rideau beige' },
    @{ Fichier = 'mains.jpg'; Nom = 'photo-accueil-mains'; Alt = 'Mains qui rabotent une planche de bois' },
    @{ Fichier = 'ciseau.jpg'; Nom = 'photo-accueil-ciseau'; Alt = 'Un ciseau à bois posé sur un établi' },
    @{ Fichier = 'fete.jpg'; Nom = 'photo-accueil-fete'; Alt = 'Une fête, des invités qui dansent' },
    @{ Fichier = 'table.jpg'; Nom = 'photo-accueil-table'; Alt = 'Longue table de réception dressée avec des fleurs et des verres' },
    @{ Fichier = 'ville.jpg'; Nom = 'photo-accueil-ville'; Alt = "Façades d'une ville au bord de l'eau" }
)

$ids = @()
foreach ($p in $liste) {
    $existant = (Invoke-Wp post list --post_type=attachment --name=$($p.Nom) --format=ids | Out-String).Trim()
    if ($existant) { $ids += $existant; continue }
    $fichier = Join-Path $DossierPhotos $p.Fichier
    if (-not (Test-Path $fichier)) { throw "Photo introuvable : $fichier" }
    $ids += (Invoke-Wp media import $fichier --title=$($p.Nom) "--alt=$($p.Alt)" --porcelain | Out-String).Trim()
}

Invoke-Wp eval-file (Join-Path $PSScriptRoot 'creer-accueil.php') @ids


