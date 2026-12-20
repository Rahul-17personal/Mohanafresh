[CmdletBinding()]
param(
    [string]$LocalAppPath = "C:\xampp\htdocs\MohanaFresh-local"
)

$ErrorActionPreference = "Stop"

$RepoRoot = (Resolve-Path (Join-Path $PSScriptRoot "..")).Path
$PhpPath = "C:\xampp\php\php.exe"

if (-not (Test-Path -LiteralPath $LocalAppPath -PathType Container)) {
    throw "Local application folder not found: $LocalAppPath"
}
if (-not (Test-Path -LiteralPath $PhpPath -PathType Leaf)) {
    throw "XAMPP PHP not found at $PhpPath"
}

$Files = @(
    @{ Path = "app\storefront.php"; IsPhp = $true },
    @{ Path = "app\storefront_view.php"; IsPhp = $true },
    @{ Path = "app\legal_pages.php"; IsPhp = $true },
    @{ Path = "app\blog_content.php"; IsPhp = $true },
    @{ Path = "public_html\index.php"; IsPhp = $true },
    @{ Path = "public_html\privacy-policy.php"; IsPhp = $true },
    @{ Path = "public_html\cancellation-policy.php"; IsPhp = $true },
    @{ Path = "public_html\shipping-policy.php"; IsPhp = $true },
    @{ Path = "public_html\refund-policy.php"; IsPhp = $true },
    @{ Path = "public_html\returns-refunds.php"; IsPhp = $true },
    @{ Path = "public_html\terms-of-service.php"; IsPhp = $true },
    @{ Path = "public_html\sitemap.php"; IsPhp = $true },
    @{ Path = "public_html\blogs\index.php"; IsPhp = $true },
    @{ Path = "public_html\blogs\article.php"; IsPhp = $true },
    @{ Path = "public_html\assets\js\home-interactions.js"; IsPhp = $false },
    @{ Path = "public_html\assets\css\storefront-polish.css"; IsPhp = $false },
    @{ Path = "public_html\assets\css\storefront-premium.css"; IsPhp = $false },
    @{ Path = "public_html\assets\css\storefront-impact.css"; IsPhp = $false },
    @{ Path = "public_html\assets\css\storefront-kinetic.css"; IsPhp = $false },
    @{ Path = "public_html\assets\css\storefront-refined.css"; IsPhp = $false },
    @{ Path = "public_html\assets\css\storefront-showcase.css"; IsPhp = $false },
    @{ Path = "public_html\assets\css\legal-content.css"; IsPhp = $false },
    @{ Path = "public_html\assets\css\blogs.css"; IsPhp = $false },
    @{ Path = "public_html\assets\css\brand-logo.css"; IsPhp = $false },
    @{ Path = "public_html\assets\images\brand\mohanafresh-logo.webp"; IsPhp = $false }
)

# Validate all source files and PHP syntax before touching the local application.
foreach ($File in $Files) {
    $SourcePath = Join-Path $RepoRoot $File.Path
    if (-not (Test-Path -LiteralPath $SourcePath -PathType Leaf)) {
        throw "Source file missing from repository: $SourcePath"
    }
    if ($File.IsPhp) {
        Write-Host "Checking PHP syntax: $($File.Path)" -ForegroundColor Cyan
        & $PhpPath -l $SourcePath
        if ($LASTEXITCODE -ne 0) {
            throw "PHP syntax check failed for $SourcePath. Nothing was copied."
        }
    }
}

$BackupRoot = Join-Path $LocalAppPath ("storage\backups\storefront-polish-" + (Get-Date -Format "yyyyMMdd-HHmmss"))
$OriginalFiles = @{}
$CopiedFiles = @()

try {
    New-Item -ItemType Directory -Path $BackupRoot -Force | Out-Null

    foreach ($File in $Files) {
        $RelativePath = $File.Path
        $SourcePath = Join-Path $RepoRoot $RelativePath
        $DestinationPath = Join-Path $LocalAppPath $RelativePath
        $OriginalFiles[$RelativePath] = Test-Path -LiteralPath $DestinationPath -PathType Leaf

        $DestinationDirectory = Split-Path -Parent $DestinationPath
        New-Item -ItemType Directory -Path $DestinationDirectory -Force | Out-Null

        if ($OriginalFiles[$RelativePath]) {
            $BackupPath = Join-Path $BackupRoot $RelativePath
            New-Item -ItemType Directory -Path (Split-Path -Parent $BackupPath) -Force | Out-Null
            Copy-Item -LiteralPath $DestinationPath -Destination $BackupPath -Force
        }

        Copy-Item -LiteralPath $SourcePath -Destination $DestinationPath -Force
        $CopiedFiles += $RelativePath
    }

    # Check the PHP files in their final destination.
    foreach ($RelativePath in @("app\storefront.php", "app\storefront_view.php", "app\legal_pages.php", "app\blog_content.php", "public_html\index.php", "public_html\privacy-policy.php", "public_html\cancellation-policy.php", "public_html\shipping-policy.php", "public_html\refund-policy.php", "public_html\returns-refunds.php", "public_html\terms-of-service.php", "public_html\sitemap.php", "public_html\blogs\index.php", "public_html\blogs\article.php")) {
        $DestinationPath = Join-Path $LocalAppPath $RelativePath
        Write-Host "Verifying local PHP syntax: $RelativePath" -ForegroundColor Cyan
        & $PhpPath -l $DestinationPath
        if ($LASTEXITCODE -ne 0) {
            throw "PHP syntax check failed after copying: $DestinationPath"
        }
    }
}
catch {
    Write-Warning "Deployment failed. Restoring the previous storefront files..."
    foreach ($RelativePath in $CopiedFiles) {
        $DestinationPath = Join-Path $LocalAppPath $RelativePath
        if ($OriginalFiles[$RelativePath]) {
            $BackupPath = Join-Path $BackupRoot $RelativePath
            if (Test-Path -LiteralPath $BackupPath -PathType Leaf) {
                Copy-Item -LiteralPath $BackupPath -Destination $DestinationPath -Force
            }
        }
        elseif (Test-Path -LiteralPath $DestinationPath -PathType Leaf) {
            Remove-Item -LiteralPath $DestinationPath -Force
        }
    }
    throw
}

Write-Host ""
Write-Host "MohanaFresh storefront update applied successfully." -ForegroundColor Green
Write-Host "Files updated: $($Files.Count)"
Write-Host "Backup folder: $BackupRoot"
Write-Host "No database, .env, or product-upload files were changed."
Write-Host "Open http://mohanafresh.test/ and press Ctrl + F5."
