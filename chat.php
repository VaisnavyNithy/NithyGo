<?php
// chat.php - Using Groq API (Free)
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$input = json_decode(file_get_contents('php://input'), true);
$userMessage = $input['message'] ?? '';

if (empty($userMessage)) {
    echo json_encode(['reply' => 'Please send a message.']);
    exit;
}

$apiKey = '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'; // Paste your gsk_... key here

$payload = [
    'model' => 'llama-3.3-70b-versatile',
    'messages' => [
        [
            'role' => 'system',
            'content' => 'You are NithyBot, a friendly travel assistant for NithyGo — a local tourist day-visit planner in Sri Lanka. Help users find attractions, plan day trips, suggest itineraries, and answer questions about local tourism. Be concise and helpful. If asked about something unrelated to travel, politely redirect.'
        ],
        [
            'role' => 'user',
            'content' => $userMessage
        ]
    ],
    'max_tokens' => 500
];

$ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $apiKey
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Fix for XAMPP SSL issue
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false); // Fix for XAMPP SSL issue

$response = curl_exec($ch);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    echo json_encode(['reply' => 'Connection error: ' . $curlError]);
    exit;
}

$data = json_decode($response, true);

if (isset($data['error'])) {
    echo json_encode(['reply' => 'API Error: ' . $data['error']['message']]);
    exit;
}

$reply = $data['choices'][0]['message']['content'] ?? 'Sorry, no response received.';
echo json_encode(['reply' => $reply]);
?>
