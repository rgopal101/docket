<?php
// ajax/openai/extract_query_ai.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

session_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/inc/lib.php';
$ttl = new TTL_Library();
if ($ttl->check_user() == false) {
    echo json_encode(['status'=>'error','message'=>'Not authenticated']);
    exit;
}
$conn = $ttl->conn();

// Accept thread_id via GET or POST
$thread_id = isset($_REQUEST['thread_id']) ? intval($_REQUEST['thread_id']) : 0;
if ($thread_id <= 0) {
    echo json_encode(['status'=>'error','message'=>'Invalid thread id']);
    exit;
}

// --- 1) Read conversation from DB ---
$messages = [];
$q = mysqli_prepare($conn, "SELECT chat_id, message, sender, sent_at FROM whatsapp_chats WHERE thread_id = ? ORDER BY chat_id ASC");
mysqli_stmt_bind_param($q, "i", $thread_id);
mysqli_stmt_execute($q);
$res = mysqli_stmt_get_result($q);
while ($r = mysqli_fetch_assoc($res)) {
    // normalize
    $messages[] = [
        'id' => $r['chat_id'],
        'sender' => $r['sender'],
        'text' => $r['message'],
        'time' => $r['sent_at']
    ];
}
mysqli_stmt_close($q);

// Fetch some thread meta (contact name/number)
$thread_meta = [];
$qt = mysqli_prepare($conn, "SELECT contact_name, contact_number FROM whatsapp_threads WHERE thread_id = ? LIMIT 1");
mysqli_stmt_bind_param($qt, "i", $thread_id);
mysqli_stmt_execute($qt);
$resT = mysqli_stmt_get_result($qt);
if ($rt = mysqli_fetch_assoc($resT)) {
    $thread_meta = $rt;
}
mysqli_stmt_close($qt);

// Build the prompt: instruct the model to return a strict JSON with only the required fields
// Required fields: destination, departure_date, return_date, travelers, budget, requirements, raw_excerpt (optional)
$conversation_text = "";
foreach ($messages as $m) {
    $who = ($m['sender'] === 'agent') ? 'Agent' : 'Contact';
    $conversation_text .= "[" . $m['time'] . "] " . $who . ": " . $m['text'] . "\n";
}

$system_prompt = "You are an assistant that extracts travel lead details from WhatsApp conversations. \
Output MUST be valid JSON only (no explanation) with these keys (use empty string if unknown): \
destination, departure_date, return_date, travelers, budget, requirements, notes. \
Dates should be in YYYY-MM-DD format if possible. 'travelers' can be '2 adults', '1 adult', etc. \
If you cannot find any relevant info for a key, use an empty string. Always return a top-level JSON object.";

// Compose user prompt with conversation and thread meta
$user_prompt = "Contact name: " . ($thread_meta['contact_name'] ?? 'Unknown') . "\n";
$user_prompt .= "Contact number: " . ($thread_meta['contact_number'] ?? '') . "\n\n";
$user_prompt .= "Conversation:\n" . $conversation_text . "\n\n";
$user_prompt .= "Extract travel query details as JSON with keys: destination, departure_date, return_date, travelers, budget, requirements, notes.";

// --- 2) Call AI provider (Moonshot by default). Configure keys here ---
$MOONSHOT_API_KEY = "sk-ox5AUAicQBeZsQZMYTatxiGGhyuc8kbhcx4iYfsn1EiQf1sk"; // set in environment or replace here
$OPENAI_API_KEY   = getenv('OPENAI_API_KEY') ?: '';   // optional fallback

if (empty($MOONSHOT_API_KEY) && empty($OPENAI_API_KEY)) {
    echo json_encode(['status'=>'error','message'=>'No AI API key configured. Set MOONSHOT_API_KEY or OPENAI_API_KEY.']);
    exit;
}

// Try Moonshot first (if key present), else fall back to OpenAI chat completions.
$response_text = null;
$raw_response = null;

if (!empty($MOONSHOT_API_KEY)) {
    $apiUrl = 'https://api.moonshot.cn/v1/chat/completions';
    $payload = [
        'model' => 'moonshot-v1-8k',
        'messages' => [
            ['role'=>'system','content'=>$system_prompt],
            ['role'=>'user','content'=>$user_prompt]
        ],
        'temperature' => 0.0,
        'max_tokens' => 400
    ];
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $MOONSHOT_API_KEY
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    $raw_response = curl_exec($ch);
    $curl_errno = curl_errno($ch);
    $curl_err = curl_error($ch);
    curl_close($ch);
    if ($curl_errno) {
        echo json_encode(['status'=>'error','message'=>'Curl error: '.$curl_err]);
        exit;
    }
    // Moonshot returns JSON similar to OpenAI: choices[0].message.content
    $json = json_decode($raw_response, true);
    if (isset($json['choices'][0]['message']['content'])) {
        $response_text = $json['choices'][0]['message']['content'];
    } else {
        // fallback: try to find content in raw
        $response_text = $raw_response;
    }
} else {
    // fallback: OpenAI
    $apiUrl = 'https://api.openai.com/v1/chat/completions';
    $payload = [
        'model' => 'gpt-4o-mini', // or other model you have access to
        'messages' => [
            ['role'=>'system','content'=>$system_prompt],
            ['role'=>'user','content'=>$user_prompt]
        ],
        'temperature' => 0.0,
        'max_tokens' => 400
    ];
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $OPENAI_API_KEY
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    $raw_response = curl_exec($ch);
    $curl_errno = curl_errno($ch);
    $curl_err = curl_error($ch);
    curl_close($ch);
    if ($curl_errno) {
        echo json_encode(['status'=>'error','message'=>'Curl error: '.$curl_err]);
        exit;
    }
    $json = json_decode($raw_response, true);
    if (isset($json['choices'][0]['message']['content'])) {
        $response_text = $json['choices'][0]['message']['content'];
    } else {
        $response_text = $raw_response;
    }
}

// --- 3) Extract JSON substring from the model output ---
$extracted = null;
if ($response_text !== null) {
    // Try decode directly first
    $try = json_decode($response_text, true);
    if (is_array($try)) {
        $extracted = $try;
    } else {
        // Attempt to find JSON block in text: first '{' to last '}'.
        $first = strpos($response_text, '{');
        $last  = strrpos($response_text, '}');
        if ($first !== false && $last !== false && $last > $first) {
            $json_sub = substr($response_text, $first, $last - $first + 1);
            $try2 = json_decode($json_sub, true);
            if (is_array($try2)) {
                $extracted = $try2;
            }
        }
    }
}

// If extraction failed, return raw response to help debugging
if (!is_array($extracted)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to parse AI output as JSON',
        'raw_ai' => $response_text,
        'raw_api' => $raw_response
    ]);
    exit;
}

// Normalize keys and ensure keys exist
$normalized = [
    'destination' => trim($extracted['destination'] ?? ''),
    'departure_date' => trim($extracted['departure_date'] ?? ''),
    'return_date' => trim($extracted['return_date'] ?? ''),
    'travelers' => trim($extracted['travelers'] ?? ''),
    'budget' => trim($extracted['budget'] ?? ''),
    'requirements' => trim($extracted['requirements'] ?? ''),
    'notes' => trim($extracted['notes'] ?? '')
];

// Save to session so create_query_from_ai.php can read it
$_SESSION['extracted_query'] = $normalized;
$_SESSION['extracted_query_thread'] = $thread_id; // helpful reference

// Return success
echo json_encode([
    'status' => 'ok',
    'thread_id' => $thread_id,
    'extracted' => $normalized
]);
exit;
