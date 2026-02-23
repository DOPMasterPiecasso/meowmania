<?php
// api/likes.php - Connect ke MySQL Database
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Include database config
require_once __DIR__ . '/../config/db.php';

// Check if database is available
if (!DB_AVAILABLE) {
    http_response_code(503);
    echo json_encode(['error' => 'Database connection unavailable']);
    exit;
}

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $caption = $input['id'] ?? null;
    
    if(!$caption) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid caption']);
        exit;
    }
    
    try {
        // Get meme ID based on caption
        $stmt = $conn->prepare("SELECT id FROM meme WHERE nama_meme = ?");
        
        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        
        $stmt->bind_param("s", $caption);
        $stmt->execute();
        $result = $stmt->get_result();
        $meme = $result->fetch_assoc();
        $stmt->close();
        
        if(!$meme) {
            // Create new meme if not exists
            $stmt = $conn->prepare("INSERT INTO meme (nama_meme) VALUES (?)");
            if (!$stmt) {
                throw new Exception('Prepare failed: ' . $conn->error);
            }
            $stmt->bind_param("s", $caption);
            if(!$stmt->execute()) {
                throw new Exception('Execute failed: ' . $stmt->error);
            }
            $meme_id = $conn->insert_id;
            $stmt->close();
            
            // Create likes record
            $stmt = $conn->prepare("INSERT INTO likes (meme_id, jumlah_like) VALUES (?, 1)");
            if (!$stmt) {
                throw new Exception('Prepare failed: ' . $conn->error);
            }
            $stmt->bind_param("i", $meme_id);
            if (!$stmt->execute()) {
                throw new Exception('Execute failed: ' . $stmt->error);
            }
            $stmt->close();
        } else {
            $meme_id = $meme['id'];
            
            // Update likes count
            $stmt = $conn->prepare("UPDATE likes SET jumlah_like = jumlah_like + 1 WHERE meme_id = ?");
            if (!$stmt) {
                throw new Exception('Prepare failed: ' . $conn->error);
            }
            $stmt->bind_param("i", $meme_id);
            if(!$stmt->execute()) {
                throw new Exception('Execute failed: ' . $stmt->error);
            }
            $stmt->close();
        }
        
        // Get updated likes count
        $stmt = $conn->prepare("SELECT jumlah_like FROM likes WHERE meme_id = ?");
        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        $stmt->bind_param("i", $meme_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $likes = $result->fetch_assoc();
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'likes' => intval($likes['jumlah_like']),
            'meme_id' => $meme_id
        ]);
        exit;
        
    } catch (Exception $e) {
        error_log('POST likes error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}

if($_SERVER['REQUEST_METHOD'] === 'GET') {
    $caption = $_GET['id'] ?? null;
    
    if(!$caption) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid caption']);
        exit;
    }
    
    try {
        // Get likes for specific meme
        $stmt = $conn->prepare("SELECT l.jumlah_like FROM likes l 
                              JOIN meme m ON l.meme_id = m.id 
                              WHERE m.nama_meme = ?");
        
        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        
        $stmt->bind_param("s", $caption);
        $stmt->execute();
        $result = $stmt->get_result();
        $likes = $result->fetch_assoc();
        $stmt->close();
        
        echo json_encode(['likes' => $likes ? intval($likes['jumlah_like']) : 0]);
        exit;
        
    } catch (Exception $e) {
        error_log('GET likes error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}

http_response_code(405);
echo json_encode(['error' => 'Invalid method']);
?>
