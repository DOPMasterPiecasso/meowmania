<?php
/**
 * Image Proxy
 * Fetch gambar dari URL eksternal dan return dengan CORS headers
 */

header('Cache-Control: public, max-age=3600');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Get URL dari query string
$imageUrl = isset($_GET['url']) ? urldecode($_GET['url']) : '';

if (empty($imageUrl)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'URL required']);
    exit;
}

// Validate URL
if (!filter_var($imageUrl, FILTER_VALIDATE_URL)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid URL']);
    exit;
}

try {
    $imageData = null;
    $contentType = null;
    
    // ===== TRY METHOD 1: cURL =====
    if (extension_loaded('curl') && function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $imageUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_HTTPHEADER     => [
                'Accept: image/*',
                'User-Agent: Mozilla/5.0',
            ],
        ]);

        $imageData  = curl_exec($ch);
        $curlError  = curl_error($ch);
        $httpCode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);

        if ($imageData === false || $curlError || $httpCode >= 400) {
            $imageData = null; // Reset untuk fallback
        }
    }
    
    // ===== FALLBACK METHOD 2: file_get_contents =====
    if (!$imageData) {
        $context = stream_context_create([
            'http' => [
                'timeout' => 20,
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ]
        ]);
        
        $imageData = @file_get_contents($imageUrl, false, $context);
        
        // Get Content-Type dari headers
        if (isset($http_response_header)) {
            foreach ($http_response_header as $header) {
                if (stripos($header, 'Content-Type:') === 0) {
                    $contentType = trim(substr($header, 13));
                    break;
                }
            }
        }
    }
    
    // ===== FINAL CHECK =====
    if ($imageData === false || empty($imageData) || strlen($imageData) < 100) {
        throw new Exception('Could not fetch image from URL', 0);
    }

    // Validate with getimagesize
    $tmpFile = tempnam(sys_get_temp_dir(), 'proxyimg_');
    file_put_contents($tmpFile, $imageData);
    
    $imgInfo = @getimagesize($tmpFile);
    @unlink($tmpFile);

    if ($imgInfo === false) {
        throw new Exception('Not a valid image file', 0);
    }

    // Set correct Content-Type
    if ($contentType && preg_match('/image\/(jpeg|png|gif|webp|bmp)/i', $contentType)) {
        header('Content-Type: ' . $contentType);
    } else {
        $mineType = image_type_to_mime_type($imgInfo[2]);
        header('Content-Type: ' . $mineType);
    }

    // Output image
    header('Content-Length: ' . strlen($imageData));
    header('Content-Disposition: inline');
    echo $imageData;

} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'error' => $e->getMessage(),
        'url' => $imageUrl
    ]);
    exit;
}
?>
