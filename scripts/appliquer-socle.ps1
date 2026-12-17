# Applique au site local l'extension, le socle et les réglages. Relançable sans risque.
param(
    [string]$Xampp = 'C:\xampp',
    [string]$Dossier = 'madly-factory'
)

$ErrorActionPreference = 'Stop'
$projet = Split-Path $PSScriptRoot -Parent
$site = Join-Path $Xampp "htdocs\$Dossier"
$php = Join-Path $Xampp 'php\php.exe'
$wpcli = Join-Path $env:LOCALAPPDATA 'madly-factory-outils\wp-cli.phar'

if (-not (Test-Path (Join-Path $site 'wp-config.php'))) { throw "Site local introuvable : $site" }

$extensions = Join-Path $site 'wp-content\plugins'
$toujoursActifs = Join-Path $site 'wp-content\mu-plugins'
New-Item -ItemType Directory -Force $toujoursActifs | Out-Null
Copy-Item (Join-Path $projet 'wp-content\plugins\madly-contenu') $extensions -Recurse -Force
Copy-Item (Join-Path $projet 'wp-content\mu-plugins\madly-socle.php') $toujoursActifs -Force
Copy-Item (Join-Path $projet 'wp-content\themes\madly-theme') (Join-Path $site 'wp-content\themes') -Recurse -Force

# .htaccess : règles de sécurité, puis bloc WordPress (sans lui, Apache répond 404).
$securite = Get-Content (Join-Path $projet 'config\htaccess-securite.conf') -Raw -Encoding UTF8
$wordpress = @"
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteBase /$Dossier/
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /$Dossier/index.php [L]
</IfModule>
# END WordPress
"@
[IO.File]::WriteAllText((Join-Path $site '.htaccess'), "$securite`r`n$wordpress`r`n", (New-Object Text.UTF8Encoding $false))

$medias = Join-Path $site 'wp-content\uploads'
New-Item -ItemType Directory -Force $medias | Out-Null
Copy-Item (Join-Path $projet 'config\htaccess-uploads.conf') (Join-Path $medias '.htaccess') -Force

# Elementor : pas de polices Google ni de suivi.
$reglages = @{ elementor_google_font = '0'; elementor_allow_tracking = 'no'; elementor_disable_color_schemes = 'yes'; elementor_disable_typography_schemes = 'yes'; elementor_meta_generator_tag = '1' }
foreach ($nom in $reglages.Keys) {
    & $php $wpcli "--path=$site" option update $nom $reglages[$nom] | Out-Null
    if ($LASTEXITCODE -ne 0) { throw "Réglage impossible : $nom" }
}

& $php $wpcli "--path=$site" theme activate madly-theme | Out-Null
if ($LASTEXITCODE -ne 0) { throw 'Activation du thème impossible.' }

# Référencement : titre, description, partage, icône, textes alternatifs.
& $php $wpcli "--path=$site" eval-file (Join-Path $PSScriptRoot 'regler-seo.php')
if ($LASTEXITCODE -ne 0) { throw 'Réglages de référencement impossibles.' }

Write-Host 'Socle appliqué.'
