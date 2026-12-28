param([ValidateSet('serve','assets','build','schedule','test','artisan','composer','npm')][string]$Task = 'serve', [Parameter(ValueFromRemainingArguments=$true)][string[]]$TaskArguments)
$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
Set-Location -LiteralPath $projectRoot
$env:PATH = "$projectRoot\.tools\php;$projectRoot\.tools\node;$env:PATH"
$env:COMPOSER_HOME = Join-Path $projectRoot '.tools/composer-home'
$env:COMPOSER_CACHE_DIR = Join-Path $projectRoot '.tools/composer-cache'
$env:npm_config_cache = Join-Path $projectRoot '.tools/npm-cache'
switch ($Task) {
    'serve' { & php artisan serve --host=127.0.0.1 --port=8000 }
    'assets' { & npm.cmd run dev }
    'build' { & npm.cmd run build }
    'schedule' { & php artisan schedule:work }
    'test' { & php artisan test @TaskArguments }
    'artisan' { & php artisan @TaskArguments }
    'composer' { & php '.tools/composer.phar' @TaskArguments }
    'npm' { & npm.cmd @TaskArguments }
}
exit $LASTEXITCODE
