$ErrorActionPreference = 'Stop'

$phpExe = 'C:\xampp\php\php.exe'
$importer = Join-Path $PSScriptRoot 'import_shopify_catalogue.php'
$projectRoot = 'C:\xampp\htdocs\MohanaFresh-local'

if (!(Test-Path $phpExe)) { throw "XAMPP PHP was not found at $phpExe" }
if (!(Test-Path $importer)) { throw "Catalogue importer was not found at $importer" }
if (!(Test-Path (Join-Path $projectRoot 'app\bootstrap.php'))) { throw "MohanaFresh app bootstrap was not found under $projectRoot" }

Add-Type -AssemblyName System.Windows.Forms

function Select-CsvFile([string]$title) {
    $dialog = New-Object System.Windows.Forms.OpenFileDialog
    $dialog.Title = $title
    $dialog.Filter = 'CSV files (*.csv)|*.csv'
    $dialog.Multiselect = $false
    $dialog.CheckFileExists = $true
    if ($dialog.ShowDialog() -ne [System.Windows.Forms.DialogResult]::OK) {
        throw "No file selected for: $title"
    }
    return $dialog.FileName
}

Write-Host ''
Write-Host 'MohanaFresh Shopify catalogue preview' -ForegroundColor Cyan
Write-Host 'Select the Shopify Products Export CSV.' -ForegroundColor Yellow
$productsCsv = Select-CsvFile 'Select Shopify Products Export CSV'

Write-Host 'Select the Shopify Inventory Export CSV.' -ForegroundColor Yellow
$inventoryCsv = Select-CsvFile 'Select Shopify Inventory Export CSV'

Write-Host ''
Write-Host 'Running read-only preview with XAMPP PHP...' -ForegroundColor Cyan
$phpArgs = @(
    $importer,
    "--project-root=$projectRoot",
    "--products=$productsCsv",
    "--inventory=$inventoryCsv"
)
& $phpExe @phpArgs

$exitCode = $LASTEXITCODE
if ($exitCode -ne 0) {
    throw "Catalogue preview failed with exit code $exitCode. No import was applied."
}

Write-Host ''
Write-Host 'Preview finished. No products, prices, stock or images were changed.' -ForegroundColor Green
