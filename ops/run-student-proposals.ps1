$ErrorActionPreference = 'Stop'

$projectRoot = Split-Path -Parent $PSScriptRoot
$phpPath = 'C:\xampp\php\php.exe'
$processorPath = Join-Path $projectRoot 'auth\process_student_proposals.php'

if (-not (Test-Path $phpPath)) {
    Write-Error "PHP was not found at $phpPath."
    exit 1
}

if (-not (Test-Path $processorPath)) {
    Write-Error "Proposal processor was not found at $processorPath."
    exit 1
}

$env:HTTP_HOST = 'localhost'
& $phpPath $processorPath
exit $LASTEXITCODE
