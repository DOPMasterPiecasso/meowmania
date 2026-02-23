<?php
// API Key dari TheCatAPI
$apiKey = 'live_vqXr6BimsjUIk4DRwqifcs571pT3qVn1dU1AiJUXZ8UtU1G1TdWvB86ZnXeglW9d';

// Header respons JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

try {
    // Fetch dari The Cat API
    $url = 'https://api.thecatapi.com/v1/images/search?limit=20&api_key=' . urlencode($apiKey);
    
    $context = stream_context_create([
        'http' => [
            'timeout' => 10
        ]
    ]);
    
    $response = @file_get_contents($url, false, $context);
    
    if ($response === false) {
        throw new Exception('Failed to fetch from Cat API');
    }
    
    $data = json_decode($response, true);
    
    if (!is_array($data)) {
        throw new Exception('Invalid response from Cat API');
    }
    
    // Transform response format
    $cats = [];
    foreach ($data as $index => $cat) {
        $cats[] = [
            'id' => $index + 1,
            'url' => $cat['url'],
            'likes' => 0
        ];
    }
    
    echo json_encode([
        'success' => true,
        'data' => $cats
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
