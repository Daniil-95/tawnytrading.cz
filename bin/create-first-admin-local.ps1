$ErrorActionPreference = 'Stop'

$repositoryRoot = Split-Path -Parent $PSScriptRoot
$wampRoot = Split-Path -Parent (Split-Path -Parent $repositoryRoot)
$wampPhpRoot = Join-Path $wampRoot 'bin\php'
$phpCandidates = @()

if (Test-Path -LiteralPath $wampPhpRoot) {
	$phpCandidates += Get-ChildItem -LiteralPath $wampPhpRoot -Directory |
		Where-Object { $_.Name -match '^php\d' } |
		Sort-Object Name -Descending |
		ForEach-Object { Join-Path $_.FullName 'php.exe' }
}

$systemPhp = Get-Command 'php.exe' -ErrorAction SilentlyContinue
if ($null -ne $systemPhp) {
	$phpCandidates += $systemPhp.Source
}

$php = $null
foreach ($candidate in ($phpCandidates | Select-Object -Unique)) {
	if (-not (Test-Path -LiteralPath $candidate)) {
		continue
	}

	$modules = & $candidate -m 2>$null
	if ($modules -contains 'pdo_mysql') {
		$php = $candidate
		break
	}
}

if ($null -eq $php) {
	throw 'Nenalezeno PHP s rozšířením pdo_mysql. Zkontrolujte instalaci Wampserveru.'
}

$username = Read-Host 'Uživatelské jméno (výchozí: info@tawnytrading.cz)'
if ($username -eq '') {
	$username = 'info@tawnytrading.cz'
}

$securePassword = Read-Host 'Nové heslo administrátora (12 až 72 bajtů)' -AsSecureString
$passwordConfirmation = Read-Host 'Zadejte heslo ještě jednou' -AsSecureString
$passwordPointer = [IntPtr]::Zero
$confirmationPointer = [IntPtr]::Zero
$originalAppEnv = $env:APP_ENV

try {
	$passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePassword)
	$confirmationPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($passwordConfirmation)
	$password = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
	$confirmation = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($confirmationPointer)

	if ($password -cne $confirmation) {
		throw 'Hesla se neshodují.'
	}

	$env:APP_ENV = 'local'
	$env:TAWNY_ADMIN_USERNAME = $username
	$env:TAWNY_ADMIN_PASSWORD = $password
	Write-Host ('Používám PHP: ' + $php)
	& $php (Join-Path $PSScriptRoot 'create-first-admin.php')
	if ($LASTEXITCODE -ne 0) {
		throw 'Vytvoření účtu se nezdařilo. Zkontrolujte zprávu výše.'
	}
} finally {
	Remove-Item Env:\TAWNY_ADMIN_USERNAME -ErrorAction SilentlyContinue
	Remove-Item Env:\TAWNY_ADMIN_PASSWORD -ErrorAction SilentlyContinue
	if ($null -eq $originalAppEnv) {
		Remove-Item Env:\APP_ENV -ErrorAction SilentlyContinue
	} else {
		$env:APP_ENV = $originalAppEnv
	}
	if ($passwordPointer -ne [IntPtr]::Zero) {
		[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
	}
	if ($confirmationPointer -ne [IntPtr]::Zero) {
		[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($confirmationPointer)
	}
	$securePassword.Dispose()
	$passwordConfirmation.Dispose()
}
