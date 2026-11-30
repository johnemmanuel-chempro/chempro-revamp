# Rebuild catalog vendor bundles after updating bootstrap, sweetalert2, swiper, or sidr.
# vendor-core.min.js loads on every page; vendor-swal.min.js and vendor-swiper.min.js are lazy-loaded.
# Font Awesome and stylesheet.css stay separate (relative font paths / frequent site CSS edits).
$root = Split-Path (Split-Path $PSScriptRoot -Parent) -Parent
$assetDir = $PSScriptRoot

$cssCritical = @(
    (Join-Path $root 'view/stylesheet/bootstrap.css')
)

$cssDeferred = @(
    (Join-Path $root 'view/javascript/jquery/sweetalert2/sweetalert2.min.css'),
    (Join-Path $root 'view/javascript/jquery/swiper/swiper-bundle.min.css')
)

$jsCore = @(
    (Join-Path $root 'view/javascript/bootstrap/js/bootstrap.bundle.min.js'),
    (Join-Path $root 'view/javascript/jquery/menu-sidr/jquery.sidr.min.js')
)

$jsSwal = @(
    (Join-Path $root 'view/javascript/jquery/sweetalert2/sweetalert2.all.min.js')
)

$jsSwiper = @(
    (Join-Path $root 'view/javascript/jquery/swiper/swiper-bundle.min.js')
)

$cssOut = Join-Path $assetDir 'vendor.min.css'
$cssDeferredOut = Join-Path $assetDir 'vendor-deferred.min.css'
$jsCoreOut = Join-Path $assetDir 'vendor-core.min.js'
$jsSwalOut = Join-Path $assetDir 'vendor-swal.min.js'
$jsSwiperOut = Join-Path $assetDir 'vendor-swiper.min.js'

($cssCritical | ForEach-Object { Get-Content $_ -Raw }) -join "`n" | Set-Content -Path $cssOut -NoNewline -Encoding UTF8
($cssDeferred | ForEach-Object { Get-Content $_ -Raw }) -join "`n" | Set-Content -Path $cssDeferredOut -NoNewline -Encoding UTF8
($jsCore | ForEach-Object { Get-Content $_ -Raw }) -join "`n" | Set-Content -Path $jsCoreOut -NoNewline -Encoding UTF8
($jsSwal | ForEach-Object { Get-Content $_ -Raw }) -join "`n" | Set-Content -Path $jsSwalOut -NoNewline -Encoding UTF8
($jsSwiper | ForEach-Object { Get-Content $_ -Raw }) -join "`n" | Set-Content -Path $jsSwiperOut -NoNewline -Encoding UTF8

Write-Host "Built $cssOut, $cssDeferredOut, $jsCoreOut, $jsSwalOut and $jsSwiperOut"
