# Installe le site de développement dans XAMPP. MySQL doit être démarré.
param(
    [string]$Xampp = 'C:\xampp',
    [string]$Dossier = 'madly-factory',
    [string]$Base = 'madly_factory'
)

$ErrorActionPreference = 'Stop'
$projet = Split-Path $PSScriptRoot -Parent
$site = Join-Path $Xampp "htdocs\$Dossier"
$url = "http://localhost/$Dossier"
$php = Join-Path $Xampp 'php\php.exe'
$outils = Join-Path $env:LOCALAPPDATA 'madly-factory-outils'
$wpcli = Join-Path $outils 'wp-cli.phar'
$env:Path = "$(Join-Path $Xampp 'mysql\bin');$env:Path"

if (Test-Path $site) { throw "Le dossier $site existe déjà. Installation arrêtée." }
if (-not (Get-NetTCPConnection -State Listen -LocalPort 3306 -ErrorAction SilentlyContinue)) {
    throw 'MySQL ne répond pas. Démarrez-le depuis le panneau XAMPP.'
}

# WP-CLI, vérifié avec l'empreinte publiée par le projet.
if (-not (Test-Path $wpcli)) {
    New-Item -ItemType Directory -Force $outils | Out-Null
    $source = 'https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar'
    [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
    Invoke-WebRequest -UseBasicParsing $source -OutFile $wpcli
    Invoke-WebRequest -UseBasicParsing "$source.sha512" -OutFile "$wpcli.sha512"
    $attendu = (Get-Content "$wpcli.sha512" -Raw).Trim()
    if ((Get-FileHash $wpcli -Algorithm SHA512).Hash -ne $attendu) {
        Remove-Item $wpcli
        throw 'Empreinte WP-CLI incorrecte.'
    }
}

function Invoke-Wp {
    & $php -d extension=zip -d extension=gd -d memory_limit=512M $wpcli "--path=$site" @args
    if ($LASTEXITCODE -ne 0) { throw "WP-CLI a échoué : $($args[0]) $($args[1])" }
}

function New-MotDePasse {
    $alphabet = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'
    $octets = New-Object byte[] 24
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($octets)
    -join ($octets | ForEach-Object { $alphabet[$_ % $alphabet.Length] })
}

$mdpAdmin = New-MotDePasse
$mdpClient = New-MotDePasse

Invoke-Wp core download --locale=fr_FR
# Compte root sans mot de passe : réglage XAMPP par défaut, à réserver au poste local.
Invoke-Wp config create "--dbname=$Base" --dbuser=root --dbpass= --dbhost=127.0.0.1 --locale=fr_FR
Invoke-Wp db create
Invoke-Wp core install "--url=$url" '--title=Madly Factory' --admin_user=mf-dev "--admin_password=$mdpAdmin" --admin_email=dev@madly.test --skip-email

Invoke-Wp theme install hello-elementor --activate
Invoke-Wp plugin install elementor two-factor autodescription --activate
Copy-Item (Join-Path $projet 'wp-content\plugins\madly-contenu') (Join-Path $site 'wp-content\plugins') -Recurse
Invoke-Wp plugin activate madly-contenu
Invoke-Wp user create client-test client@madly.test --role=mf_gestionnaire "--user_pass=$mdpClient"

Invoke-Wp option update timezone_string Europe/Paris
Invoke-Wp option update blog_public 0
Invoke-Wp rewrite structure '/%postname%/'
Invoke-Wp config set WP_ENVIRONMENT_TYPE local
Invoke-Wp config set DISALLOW_FILE_EDIT true --raw
& (Join-Path $PSScriptRoot 'appliquer-socle.ps1') -Xampp $Xampp -Dossier $Dossier

@"
# Comptes du site local uniquement. Ne pas réutiliser en ligne.
URL=$url/wp-admin/
ADMIN_UTILISATEUR=mf-dev
ADMIN_MOT_DE_PASSE=$mdpAdmin
CLIENT_UTILISATEUR=client-test
CLIENT_MOT_DE_PASSE=$mdpClient
"@ | Set-Content (Join-Path $projet '.env') -Encoding utf8

Write-Host "Site installé : $url (identifiants dans le fichier .env du projet)"
