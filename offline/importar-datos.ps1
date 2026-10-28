<#
.SYNOPSIS
  Carga un volcado de produccion (y opcionalmente las imagenes) en el paquete
  portable C:\Amazonia-Offline y lo deja en modo offline (ver offline/README.md).

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File importar-datos.ps1 -SqlDump C:\xampp\amazonia.sql -UploadsTar C:\xampp\uploads.tar.gz
#>
param(
	[Parameter(Mandatory = $true)] [string] $SqlDump,
	[string] $UploadsTar = '',
	[string] $Bundle     = 'C:\Amazonia-Offline',
	[string] $SiteUrl    = 'http://localhost',
	[string] $DbName     = 'wooecomerce',
	[switch] $PurgeOrders
)

$ErrorActionPreference = 'Stop'
$here   = Split-Path -Parent $MyInvocation.MyCommand.Path
$xampp  = Join-Path $Bundle 'xampp'
$wp     = Join-Path $xampp 'htdocs\wordpress'
$mysql  = Join-Path $xampp 'mysql\bin\mysql.exe'
$mysqld = Join-Path $xampp 'mysql\bin\mysqld.exe'
$php    = Join-Path $xampp 'php\php.exe'
$utf8   = New-Object System.Text.UTF8Encoding($false)

function Step($msg) { Write-Host "`n==> $msg" -ForegroundColor Green }

foreach ($f in @($SqlDump, $mysql, $php, (Join-Path $wp '.env'))) {
	if (-not (Test-Path $f)) { throw "No existe: $f" }
}
if ($UploadsTar -and -not (Test-Path $UploadsTar)) { throw "No existe: $UploadsTar" }

$dbPass = ((Get-Content (Join-Path $wp '.env')) | Where-Object { $_ -match '^WORDPRESS_DB_PASSWORD=' }) -replace '^WORDPRESS_DB_PASSWORD=', ''
$env:MYSQL_PWD = $dbPass
$auth = @('-u', 'root', '-h', '127.0.0.1', '-P', '3307', '--protocol=tcp')

Step 'Verificando MySQL del paquete (puerto 3307)'
$started = $false
& $mysql @auth -e 'SELECT 1' 2>$null | Out-Null
if ($LASTEXITCODE -ne 0) {
	Start-Process -WindowStyle Minimized -FilePath $mysqld -ArgumentList "--defaults-file=`"$xampp\mysql\bin\my.ini`"", '--standalone', '--console'
	$started = $true
	for ($i = 0; $i -lt 30; $i++) {
		Start-Sleep 1
		& $mysql @auth -e 'SELECT 1' 2>$null | Out-Null
		if ($LASTEXITCODE -eq 0) { break }
	}
	if ($LASTEXITCODE -ne 0) { throw 'No arranco MySQL del paquete. Ejecuta antes Iniciar-Amazonia.bat una vez.' }
}

Step 'Adaptando el volcado de MySQL 8 a MariaDB'
$fixed = Join-Path $xampp 'tmp\import-mariadb.sql'
New-Item -ItemType Directory -Force (Split-Path $fixed) | Out-Null
$reader = New-Object System.IO.StreamReader($SqlDump, $utf8)
$writer = New-Object System.IO.StreamWriter($fixed, $false, $utf8)
try {
	while ($null -ne ($line = $reader.ReadLine())) {
		$writer.WriteLine($line.Replace('utf8mb4_0900_ai_ci', 'utf8mb4_unicode_ci').Replace('utf8mb4_0900_as_cs', 'utf8mb4_bin'))
	}
} finally { $reader.Close(); $writer.Close() }

Step "Reemplazando la base $DbName"
& $mysql @auth -e "DROP DATABASE IF EXISTS ``$DbName``; CREATE DATABASE ``$DbName`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if ($LASTEXITCODE -ne 0) { throw 'No se pudo recrear la base de datos.' }
cmd /c "`"$mysql`" -u root -h 127.0.0.1 -P 3307 --protocol=tcp --default-character-set=utf8mb4 $DbName < `"$fixed`""
if ($LASTEXITCODE -ne 0) { throw 'Fallo la importacion del volcado.' }
Remove-Item $fixed

if ($UploadsTar) {
	Step 'Extrayendo imagenes (wp-content/uploads)'
	tar -xzf $UploadsTar -C (Join-Path $wp 'wp-content')
	if ($LASTEXITCODE -ne 0) { throw 'Fallo la extraccion de uploads.' }
}

Step 'Aplicando modo offline a los datos (URLs, plugins, credenciales, pagos, envio)'
$phpArgs = @((Join-Path $here 'prepare-db.php'), $wp, $SiteUrl)
if ($PurgeOrders) { $phpArgs += '--purge-orders' }
& $php @phpArgs
if ($LASTEXITCODE -ne 0) { throw 'prepare-db.php fallo.' }

Step 'Ajustando .htaccess para servir el sitio en la raiz'
$ht = Join-Path $wp '.htaccess'
$text = [IO.File]::ReadAllText($ht) -replace '(?m)^RewriteBase /.*$', 'RewriteBase /' -replace '(?m)^RewriteRule \. /.*index\.php \[L\]$', 'RewriteRule . /index.php [L]'
[IO.File]::WriteAllText($ht, $text, $utf8)

Remove-Item Env:\MYSQL_PWD
if ($started) { Write-Host '(MySQL del paquete quedo encendido; cierralo con Detener-Amazonia.bat)' }
Step "Listo. Ejecuta $Bundle\Iniciar-Amazonia.bat y entra a $SiteUrl"
