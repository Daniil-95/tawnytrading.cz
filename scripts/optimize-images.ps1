$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing

$projectRoot = Split-Path -Parent $PSScriptRoot
$sourceDirectory = Join-Path $projectRoot 'source-assets\originals'
$destinationDirectory = Join-Path $projectRoot 'www\assets\images'
$images = @(
    @{ Source = '20201007_145853.jpg'; Destination = 'about-roadside.jpg' },
    @{ Source = '20210113_125835.jpg'; Destination = 'measurement-room-wide.jpg' },
    @{ Source = '20220815_151158.jpg'; Destination = 'measurement-meter-outdoor.jpg' },
    @{ Source = '20230314_105924.jpg'; Destination = 'outdoor-measurement.jpg' },
    @{ Source = '20230613_090824.jpg'; Destination = 'measurement-room.jpg' }
)

$jpegCodec = [System.Drawing.Imaging.ImageCodecInfo]::GetImageEncoders() | Where-Object { $_.MimeType -eq 'image/jpeg' }
$encoderParameters = New-Object System.Drawing.Imaging.EncoderParameters(1)
$encoderParameters.Param[0] = New-Object System.Drawing.Imaging.EncoderParameter([System.Drawing.Imaging.Encoder]::Quality, [long]84)

try {
    foreach ($image in $images) {
        $sourcePath = Join-Path $sourceDirectory $image.Source
        $destinationPath = Join-Path $destinationDirectory $image.Destination
        $original = [System.Drawing.Image]::FromFile($sourcePath)
        try {
            $scale = [Math]::Min(1.0, 1800 / [double]$original.Width)
            $width = [int][Math]::Round($original.Width * $scale)
            $height = [int][Math]::Round($original.Height * $scale)
            $bitmap = New-Object System.Drawing.Bitmap($width, $height)
            try {
                $graphics = [System.Drawing.Graphics]::FromImage($bitmap)
                try {
                    $graphics.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
                    $graphics.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
                    $graphics.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality
                    $graphics.DrawImage($original, 0, 0, $width, $height)
                } finally {
                    $graphics.Dispose()
                }
                $bitmap.Save($destinationPath, $jpegCodec, $encoderParameters)
            } finally {
                $bitmap.Dispose()
            }
            Write-Output ("{0} -> {1} ({2} × {3})" -f $image.Source, $image.Destination, $width, $height)
        } finally {
            $original.Dispose()
        }
    }
} finally {
    $encoderParameters.Dispose()
}
