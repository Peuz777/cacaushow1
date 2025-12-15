<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Chaves da HuraPay
$publicKey = 'pk_cy09cyhWOsJpoWEFpG32OkJ_cOJ5K9oKqG6Q8Oosx9zuaaEx';
$secretKey = 'sk_q02ZdZxTZtXTpMfv6OTKz9p68hX2fMQ00IlpeOVZ6NM2vf7P';

// Recebe o ID da transação
$transactionId = $_GET['id'] ?? null;

if (!$transactionId) {
    http_response_code(400);
    echo json_encode(['error' => 'ID da transação é obrigatório']);
    exit();
}

// Autenticação Basic
$auth = base64_encode($secretKey . ':' . $publicKey);

// Consulta o status na HuraPay
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => 'https://api.hurapay.com.br/v1/transactions/' . $transactionId,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Accept: application/json',
        'Authorization: Basic ' . $auth
    ],
    CURLOPT_TIMEOUT => 15
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro de conexão', 'message' => $curlError]);
    exit();
}

$result = json_decode($response, true);

if ($httpCode >= 200 && $httpCode < 300 && $result) {
    // Status possíveis: waiting_payment, paid, expired, refunded, etc.
    $status = $result['status'] ?? 'unknown';
    $isPaid = in_array($status, ['paid', 'authorized', 'approved']);
    
    echo json_encode([
        'success' => true,
        'transactionId' => $result['id'] ?? $transactionId,
        'status' => $status,
        'isPaid' => $isPaid,
        'paidAt' => $result['paidAt'] ?? null,
        'amount' => isset($result['amount']) ? $result['amount'] / 100 : null
    ]);
} else {
    http_response_code($httpCode ?: 500);
    echo json_encode([
        'error' => 'Erro ao consultar status',
        'message' => $result['message'] ?? 'Erro desconhecido',
        'httpCode' => $httpCode
    ]);
}
