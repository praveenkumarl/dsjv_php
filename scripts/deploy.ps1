# Deploy from this computer: push the environment's branch, then update that server over SSH.
#
#   .\scripts\deploy.ps1 -Env preprod                       code only, lists pending database changes
#   .\scripts\deploy.ps1 -Env preprod -ApplyDb              ...and run them (asks for the database name)
#   .\scripts\deploy.ps1 -Env preprod -ApplyDb -AllowRisky  ...including files that drop, delete or alter columns
#   .\scripts\deploy.ps1 -Env prod                          live site (asks you to type prod first)
#   add -DryRun to see the commands without running anything
#
# Environments are defined in scripts\deploy.local.ps1, which is not committed.
param(
    [Parameter(Mandatory = $true)][string]$Env,
    [switch]$ApplyDb,
    [switch]$AllowRisky,
    [switch]$DryRun
)
Set-Location (Split-Path $PSScriptRoot -Parent)

function Stop-Deploy($message) {
    Write-Host "STOPPED: $message" -ForegroundColor Red
    exit 1
}

$settings = Join-Path $PSScriptRoot 'deploy.local.ps1'
if (-not (Test-Path $settings)) { Stop-Deploy "create $settings first" }
. $settings
$target = $environments[$Env]
if (-not $target) { Stop-Deploy "unknown environment '$Env'. Choose one of: $($environments.Keys -join ', ')" }
$server = $target.server; $port = $target.port; $sitePath = $target.sitePath; $branch = $target.branch
if (-not $server -or -not $port -or -not $sitePath) { Stop-Deploy "'$Env' needs server, port and sitePath in deploy.local.ps1" }
if (-not $branch) { Stop-Deploy "'$Env' has no branch set in deploy.local.ps1" }
if ($branch -notmatch '^[\w./-]+$') { Stop-Deploy "invalid branch name '$branch'" }

git rev-parse --verify --quiet "refs/heads/$branch" | Out-Null
if ($LASTEXITCODE -ne 0) { Stop-Deploy "you have no local branch '$branch'" }

# only committed work is deployed
# (the log and key files that always show as changed are left out of the warning)
$changes = git status --porcelain --untracked-files=no | Where-Object { $_ -notmatch 'lagna|_api_key\.txt' }
if ($changes) {
    Write-Host 'These changes are NOT committed and will not be deployed:' -ForegroundColor Yellow
    $changes | ForEach-Object { Write-Host "  $_" }
    if (-not $DryRun -and (Read-Host 'Continue anyway? (y/n)') -ne 'y') { Stop-Deploy 'commit them first.' }
}

# the server runs the deploy script from the branch being deployed, not its old copy
$remote = "cd $sitePath && git fetch origin $branch && git show origin/${branch}:scripts/deploy_preprod.sh > ~/.dsjv_deploy.sh && { grep -qF '1:-working_version' ~/.dsjv_deploy.sh || { echo 'This branch has an old deploy script: commit and push scripts/deploy_preprod.sh first.'; false; }; } && bash ~/.dsjv_deploy.sh $branch"
if ($ApplyDb) {
    $remote += ' && php scripts/migrate.php --apply'
    if ($AllowRisky) { $remote += ' --allow-risky' }
}

if ($DryRun) {
    Write-Host "Would run: git push origin $branch"
    Write-Host "Would run: ssh -t -p $port $server `"$remote`""
    exit 0
}

if ($target.confirm) {
    Write-Host "This changes the LIVE site: branch $branch to $sitePath" -ForegroundColor Yellow
    if ((Read-Host "Type $Env to continue") -cne $Env) { Stop-Deploy 'not confirmed; nothing was changed.' }
}

Write-Host "Pushing $branch to GitHub..." -ForegroundColor Cyan
git push origin $branch
if ($LASTEXITCODE -ne 0) { Stop-Deploy 'push failed; the server was not touched.' }

Write-Host "Deploying on $server (enter your SSH password when asked)..." -ForegroundColor Cyan
ssh -t -p $port $server $remote
if ($LASTEXITCODE -ne 0) { Stop-Deploy 'the server step failed; read the messages above.' }
Write-Host 'Done.' -ForegroundColor Green
