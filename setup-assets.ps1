$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
New-Item -ItemType Directory -Force assets\leaflet\images | Out-Null
$base = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist'
foreach ($file in @('leaflet.js','leaflet.css','images/marker-icon.png','images/marker-icon-2x.png','images/marker-shadow.png','images/layers.png','images/layers-2x.png')) {
  Invoke-WebRequest -Uri "$base/$file" -OutFile "assets/leaflet/$file"
}
Invoke-WebRequest -Uri 'https://www.themoviedb.org/assets/v4/logos/v2/blue_short-8e7b30f73a4020692ccca9c88bafe5dcb6f8a62a4c6bc55cd9ba82bb2cd95f6c.svg' -OutFile 'assets/tmdb.svg'
Write-Host 'Local Leaflet and TMDB logo installed. OSM tiles still require internet.'
