<?php
header('Content-Type: application/octet-stream');
header('Cache-Control: no-cache, no-store, must-revalidate');

// Get parameters from query

$caption = isset($_REQUEST['caption']) ? urldecode($_REQUEST['caption']) : 'MEOW-MEOW MANIA!';
$filename = isset($_REQUEST['filename']) ? urldecode($_REQUEST['filename']) : 'meme.jpg';
$tmpFile = null;

// --- SUPPORT FILE UPLOAD (POST) ---
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    // Save uploaded file to temp
    $tmpFile = tempnam(sys_get_temp_dir(), 'memeimg_');
    move_uploaded_file($_FILES['image']['tmp_name'], $tmpFile);
    $imageSource = 'upload';
} else {
    // Fallback: ambil dari URL (GET/POST)
    $imageUrl = isset($_REQUEST['image']) ? urldecode($_REQUEST['image']) : '';
    if (empty($imageUrl)) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['error' => true, 'message' => 'Image URL or file required']);
        exit;
    }
    // Validate URL format
    if (!filter_var($imageUrl, FILTER_VALIDATE_URL)) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['error' => true, 'message' => 'Invalid URL format']);
        exit;
    }
    $imageSource = 'url';
}

try {

    if ($imageSource === 'url') {
        // ─── STEP 1: Fetch image data via cURL ───────────────────────────────────
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $imageUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_HTTPHEADER     => [
                'Accept: image/avif,image/webp,image/apng,image/svg+xml,image/*,*/*;q=0.8',
                'Accept-Language: en-US,en;q=0.9',
                'Referer: https://www.google.com/',
            ],
        ]);

        $imageData  = curl_exec($ch);
        $curlError  = curl_error($ch);
        $httpCode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);

        // ─── STEP 2: Basic sanity checks before touching temp file ───────────────
        if ($imageData === false || $curlError) {
            throw new Exception('cURL error: ' . $curlError, 0);
        }
        if ($httpCode < 200 || $httpCode >= 300) {
            throw new Exception("Server returned HTTP {$httpCode} for the image URL", 0);
        }
        if (empty($imageData) || strlen($imageData) < 100) {
            throw new Exception('Response body is empty or too short to be a valid image', 0);
        }

        // Quick Content-Type sniff (server may lie, so this is non-fatal)
        $contentTypeOk = $contentType && preg_match('/image\/(jpeg|png|gif|webp|avif|bmp)/i', $contentType);

        // ─── STEP 3: Write raw bytes to a temp file ──────────────────────────────
        $tmpFile2 = tempnam(sys_get_temp_dir(), 'memeimg_');
        if ($tmpFile2 === false) {
            throw new Exception('Could not create temporary file on server', 0);
        }

        $written = file_put_contents($tmpFile2, $imageData);
        if ($written === false || $written < 100) {
            throw new Exception('Failed to write image data to temporary file', 0);
        }
        $tmpFile = $tmpFile2;
    }

    // ─── STEP 4: Validate with getimagesize (the gold standard) ─────────────
    $imgInfo = @getimagesize($tmpFile);
    if ($imgInfo === false) {
        throw new Exception(
            'Downloaded data is NOT a valid image file. ' .
            (isset($contentTypeOk) && $contentTypeOk ? "Content-Type was image but binary data is corrupt." :
                              (isset($contentType) ? "Content-Type was '{$contentType}' – server may have returned an error page or HTML." : "")),
            0
        );
    }

    $allowedTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP, IMAGETYPE_BMP];
    if (!in_array($imgInfo[2], $allowedTypes)) {
        throw new Exception(
            'Image type "' . image_type_to_mime_type($imgInfo[2]) . '" is not supported. ' .
            'Only JPEG, PNG, GIF, WebP, and BMP are accepted.',
            0
        );
    }

    // ─── STEP 5: Create GD resource from the validated temp file ─────────────
    switch ($imgInfo[2]) {
        case IMAGETYPE_JPEG: $image = @imagecreatefromjpeg($tmpFile); break;
        case IMAGETYPE_PNG:  $image = @imagecreatefrompng($tmpFile);  break;
        case IMAGETYPE_GIF:  $image = @imagecreatefromgif($tmpFile);  break;
        case IMAGETYPE_WEBP: $image = @imagecreatefromwebp($tmpFile); break;
        default:             $image = @imagecreatefromstring($imageData); break;
    }

    if ($image === false) {
        throw new Exception('GD failed to create image resource even though getimagesize validated it. Check server GD extensions.', 0);
    }

    // ─── STEP 6: Crop to square (centre-crop) ────────────────────────────────
    $origWidth  = imagesx($image);
    $origHeight = imagesy($image);
    $squareSize = min($origWidth, $origHeight);
    $offsetX    = (int)(($origWidth  - $squareSize) / 2);
    $offsetY    = (int)(($origHeight - $squareSize) / 2);

    $squareImage = imagecreatetruecolor($squareSize, $squareSize);

    // Pakai imagecopyresampled (lebih robust daripada imagecopy)
    $copiedOk = imagecopyresampled(
        $squareImage, $image,           // destination, source
        0, 0, $offsetX, $offsetY,       // dst x/y, src x/y
        $squareSize, $squareSize,       // dst width/height
        $squareSize, $squareSize        // src width/height
    );
    
    if (!$copiedOk) {
        throw new Exception('imagecopyresampled failed - could not copy image data to square canvas', 0);
    }

    imagedestroy($image);

    // Delete temp file — no longer needed (setelah imagecopy berhasil)
    if ($tmpFile && file_exists($tmpFile)) {
        @unlink($tmpFile);
    }
    $tmpFile = null;

    $newImage = $squareImage;
    $width    = $squareSize;
    $height   = $squareSize;

    // ─── STEP 7: Draw caption text ────────────────────────────────────────────
    $textColor    = imagecolorallocate($newImage, 255, 255, 255);
    $outlineColor = imagecolorallocate($newImage, 0, 0, 0);
    $shadowColor  = imagecolorallocate($newImage, 0, 0, 0);

    $fontSize = 5; // GD built-in font (1-5); 5 is the largest
    $charW    = imagefontwidth($fontSize);
    $charH    = imagefontwidth($fontSize);

    $maxCharPerLine = max(8, (int)floor($width / ($charW + 2)));
    $captionLines   = wordwrap(strtoupper($caption), $maxCharPerLine, "\n");

    $lineHeight      = $charH + 10;
    $lines           = explode("\n", $captionLines);
    $totalTextHeight = count($lines) * $lineHeight;

    $baseY   = $height * 0.90;
    $startY  = max($baseY - ($totalTextHeight / 2), $height * 0.75);

    $y         = (int)$startY;
    $lineIndex = 0;

    foreach ($lines as $line) {
        $textWidth  = strlen($line) * $charW;
        $x          = (int)(($width - $textWidth) / 2);
        $tiltOffset = (int)($lineIndex * 1.5);
        $ax         = $x + $tiltOffset;

        // Shadow
        imagestring($newImage, $fontSize, $ax + 3, $y + 3, $line, $shadowColor);
        imagestring($newImage, $fontSize, $ax - 1, $y - 1, $line, $shadowColor);
        imagestring($newImage, $fontSize, $ax + 1, $y - 1, $line, $shadowColor);
        imagestring($newImage, $fontSize, $ax - 1, $y + 1, $line, $shadowColor);

        // Outline (3px stroke)
        for ($dx = -3; $dx <= 3; $dx++) {
            for ($dy = -3; $dy <= 3; $dy++) {
                if ($dx !== 0 || $dy !== 0) {
                    imagestring($newImage, $fontSize, $ax + $dx, $y + $dy, $line, $outlineColor);
                }
            }
        }

        // Main white text
        imagestring($newImage, $fontSize, $ax, $y, $line, $textColor);

        $y += $lineHeight;
        $lineIndex++;
    }

    // ─── STEP 8: Stamp watermark logo ────────────────────────────────────────
    $logoPath = __DIR__ . '/../images/logo.png';
    if (file_exists($logoPath)) {
        $logo = @imagecreatefrompng($logoPath);
        if ($logo !== false) {
            $origLogoW = imagesx($logo);
            $origLogoH = imagesy($logo);

            $logoW = 50;
            $logoH = (int)round(($origLogoH / $origLogoW) * $logoW);

            $logoResized = imagecreatetruecolor($logoW, $logoH);
            imagealphablending($logoResized, false);
            imagesavealpha($logoResized, true);
            $transparent = imagecolorallocatealpha($logoResized, 0, 0, 0, 127);
            imagefill($logoResized, 0, 0, $transparent);

            imagecopyresampled($logoResized, $logo, 0, 0, 0, 0, $logoW, $logoH, $origLogoW, $origLogoH);

            imagealphablending($newImage, true);
            imagecopy($newImage, $logoResized, $width - $logoW - 10, 10, 0, 0, $logoW, $logoH);

            imagedestroy($logoResized);
            imagedestroy($logo);
        }
    }

    // ─── STEP 9: Output final image ───────────────────────────────────────────
    header('Content-Disposition: attachment; filename="' . basename($filename) . '"');

    if (stripos($filename, '.png') !== false) {
        header('Content-Type: image/png');
        ob_start();
        imagepng($newImage, null, 6);
        $out = ob_get_clean();
    } else {
        header('Content-Type: image/jpeg');
        ob_start();
        imagejpeg($newImage, null, 85);
        $out = ob_get_clean();
    }

    imagedestroy($newImage);

    header('Content-Length: ' . strlen($out));
    echo $out;

} catch (Exception $e) {
    // Cleanup temp file if something went wrong
    if ($tmpFile && file_exists($tmpFile)) {
        @unlink($tmpFile);
    }

    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'error'       => true,
        'message'     => $e->getMessage(),
        'imageUrl'    => $imageUrl ?? null,
        'httpCode'    => $httpCode  ?? null,
        'contentType' => $contentType ?? null,
        'curlError'   => $curlError ?? null,
    ]);
    exit;
}
?>
