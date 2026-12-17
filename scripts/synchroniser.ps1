# Recopie l'extension, le thème et le socle de sécurité du projet vers le site local après une modification.
param(
    [string]$Xampp = 'C:\xampp',
    [string]$Dossier = 'madly-factory'
)

$ErrorActionPreference = 'Stop'
$projet = Split-Path $PSScriptRoot -Parent
$contenu = Join-Path $Xampp "htdocs\$Dossier\wp-content"

if (-not (Test-Path $contenu)) { throw "Site local introuvable : $contenu" }
Copy-Item (Join-Path $projet 'wp-content\plugins\madly-contenu') (Join-Path $contenu 'plugins') -Recurse -Force
Copy-Item (Join-Path $projet 'wp-content\themes\madly-theme') (Join-Path $contenu 'themes') -Recurse -Force
New-Item -ItemType Directory -Force (Join-Path $contenu 'mu-plugins') | Out-Null
Copy-Item (Join-Path $projet 'wp-content\mu-plugins\madly-socle.php') (Join-Path $contenu 'mu-plugins') -Force
Write-Host 'Extension, thème et socle mis à jour.'
