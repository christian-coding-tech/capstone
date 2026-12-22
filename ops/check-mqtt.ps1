$service = Get-Service -Name 'Mosquitto' -ErrorAction SilentlyContinue
if (-not $service) {
    Write-Output 'Mosquitto service is not installed.'
    exit 1
}

if ($service.Status -ne 'Running') {
    Write-Output "Mosquitto service status: $($service.Status)."
    exit 1
}

$listener = Get-NetTCPConnection -LocalPort 9001 -State Listen -ErrorAction SilentlyContinue
if (-not $listener) {
    Write-Output 'Mosquitto is running, but no WebSocket listener is listening on port 9001.'
    exit 1
}

Write-Output 'Mosquitto is running and a listener is bound to port 9001.'
exit 0
