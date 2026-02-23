<?php
// download.php - Untuk logging download atau proteksi file
if (isset($_GET['file'])) {
    $file = basename($_GET['file']);
    $path = 'assets/images/' . $file;
    
    if (file_exists($path)) {
        // Opsional: Catat statistik download
        // file_put_contents('downloads.log', "$file\n", FILE_APPEND);
        
        header('Content-Description: File Transfer');
        header('Content-Type: image/jpeg');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }
}
http_response_code(404);
echo "File tidak ditemukan.";
?>