
Set-Location $PSScriptRoot

$interval = 300

Write-Host "EduConnect Auto Git Started" -ForegroundColor Green
Write-Host "Checking changes every 5 minutes..."
Write-Host "Press Ctrl+C to stop."
Write-Host ""

while ($true) {

    $branch = git branch --show-current

    if ($branch -ne "main") {
        Write-Host "Not on main branch. Skipping." -ForegroundColor Yellow
        Start-Sleep -Seconds $interval
        continue
    }

    $changes = git status --porcelain

    if ($LASTEXITCODE -ne 0) {
        Write-Host "Git status failed." -ForegroundColor Red
        Start-Sleep -Seconds $interval
        continue
    }

    if ($changes) {

        $timestamp = Get-Date -Format "yyyy-MM-dd HH:mm:ss"

        Write-Host "[$timestamp] Changes detected." -ForegroundColor Cyan

        git add -A

        if ($LASTEXITCODE -ne 0) {
            Write-Host "Staging failed." -ForegroundColor Red
            Start-Sleep -Seconds $interval
            continue
        }

        git commit -m "EduConnect development update - $timestamp"

        if ($LASTEXITCODE -ne 0) {
            Write-Host "Commit failed." -ForegroundColor Red
            Start-Sleep -Seconds $interval
            continue
        }

        Write-Host "Commit successful." -ForegroundColor Green

    } else {

        Write-Host "No new changes." -ForegroundColor Gray
    }

    $pending = git rev-list --count "origin/main..HEAD"

    if ($LASTEXITCODE -eq 0 -and [int]$pending -gt 0) {

        git push origin main

        if ($LASTEXITCODE -eq 0) {
            Write-Host "GitHub updated successfully." -ForegroundColor Green
        } else {
            Write-Host "Push failed. Will retry later." -ForegroundColor Red
        }
    }

    Start-Sleep -Seconds $interval
}
