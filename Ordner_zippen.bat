@echo off
setlocal

rem Determine the plugin folder (the folder containing this BAT file).
for %%I in ("%~dp0.") do set "SRC=%%~fI"
for %%I in ("%SRC%") do (
    set "PARENT=%%~dpI"
    set "NAME=%%~nxI"
)

rem Save the ZIP one level above the plugin folder.
set "ZIP=%PARENT%%NAME%.zip"

echo.
echo Source: "%SRC%"
echo Target: "%ZIP%"
echo.

rem Create a standards-compliant ZIP using forward-slash entry paths.
powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "try { Add-Type -AssemblyName System.IO.Compression.FileSystem; " ^
  "$src=$env:SRC; $zip=$env:ZIP; " ^
  "if (Test-Path -LiteralPath $zip) { Remove-Item -LiteralPath $zip -Force }; " ^
  "[System.IO.Compression.ZipFile]::CreateFromDirectory($src, $zip, [System.IO.Compression.CompressionLevel]::Optimal, $true) " ^
  "} catch { Write-Error $_; exit 1 }"

if errorlevel 1 (
    echo.
    echo ERROR: ZIP could not be created.
    pause
    exit /b 1
)

echo.
echo Finished: "%ZIP%"
pause
