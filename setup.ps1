$ErrorActionPreference='Stop'
Push-Location $PSScriptRoot
try {
    & composer install --no-interaction --prefer-dist
    if($LASTEXITCODE -ne 0){throw 'Composer installation failed.'}
    if(!(Test-Path -LiteralPath '.env')){Copy-Item -LiteralPath '.env.example' -Destination '.env'}
    if(!(Select-String -LiteralPath '.env' -Pattern '^APP_KEY=.+$' -Quiet)){
        & php artisan key:generate
        if($LASTEXITCODE -ne 0){throw 'Application key generation failed.'}
    }
    if(!(Test-Path -LiteralPath 'database/database.sqlite')){New-Item -ItemType File -Path 'database/database.sqlite' | Out-Null}
    & php artisan migrate --seed
    if($LASTEXITCODE -ne 0){throw 'Migration or seeding failed.'}
    & php artisan demo:queries --posts=5
    if($LASTEXITCODE -ne 0){throw 'Demo failed.'}
    Write-Output 'Ready. Run: php artisan serve'
} finally {Pop-Location}
