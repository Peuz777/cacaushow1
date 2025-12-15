<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Chaves da HuraPay (fornecidas pelo usuário)
$publicKey = 'pk_cy09cyhWOsJpoWEFpG32OkJ_cOJ5K9oKqG6Q8Oosx9zuaaEx';
$secretKey = 'sk_q02ZdZxTZtXTpMfv6OTKz9p68hX2fMQ00IlpeOVZ6NM2vf7P';

// Recebe os dados do checkout
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Debug: log dos dados recebidos (remover em produção)
error_log('HuraPay Request Data: ' . print_r($data, true));

if (!$data || !isset($data['amount'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Dados inválidos', 'message' => 'O campo amount é obrigatório']);
    exit();
}

// Valor em centavos (a API espera centavos)
$amountInCents = (int)($data['amount'] * 100);

// Monta o payload para a HuraPay conforme documentação oficial
$payload = [
    'amount' => $amountInCents,
    'paymentMethod' => 'pix',
    'items' => [
        [
            'externalRef' => 'pedido_' . time(),
            'title' => 'Pedido Cacau Show',
            'quantity' => 1,
            'unitPrice' => $amountInCents,
            'tangible' => true
        ]
    ],
    'customer' => [
        'name' => $data['name'] ?? 'Cliente',
        'email' => $data['email'] ?? 'cliente@exemplo.com',
        'phone' => preg_replace('/\D/', '', $data['phone'] ?? '11999999999'),
        'document' => [
            'type' => 'cpf',
            'number' => preg_replace('/\D/', '', $data['cpf'] ?? '00000000000')
        ]
    ],
    'pix' => [
        'expiresInDays' => 1
    ],
    'metadata' => json_encode([
        'tracking_data' => $data['tracking_data'] ?? [],
        'client_id' => $data['client_id'] ?? null,
        'source' => 'cacau_show_delivery'
    ])
];

// Debug: log do payload enviado
error_log('HuraPay Payload: ' . json_encode($payload, JSON_PRETTY_PRINT));

// Autenticação Basic (secretKey:publicKey em base64)
$auth = base64_encode($secretKey . ':' . $publicKey);

// Faz a requisição para a HuraPay
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => 'https://api.hurapay.com.br/v1/transactions',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Accept: application/json',
        'Authorization: Basic ' . $auth
    ],
    CURLOPT_TIMEOUT => 30,
    CURLOPT_SSL_VERIFYPEER => true
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

// Debug: log da resposta
error_log('HuraPay Response Code: ' . $httpCode);
error_log('HuraPay Response: ' . $response);

if ($curlError) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro de conexão', 'message' => $curlError]);
    exit();
}

$result = json_decode($response, true);

if ($httpCode >= 200 && $httpCode < 300 && $result) {
    // HuraPay retorna pix.emv (código copia e cola) e pix.qrCode (URL da imagem)
    // O frontend espera pix.qrcode com o código EMV para gerar o QR dinamicamente
    $pixCode = $result['pix']['emv'] ?? $result['pix']['qrCode'] ?? $result['pix']['qrcode'] ?? null;
    $qrCodeImage = $result['pix']['qrCode'] ?? $result['pix']['qrCodeUrl'] ?? null;
    
    echo json_encode([
        'success' => true,
        'transactionId' => $result['id'] ?? null,
        'status' => $result['status'] ?? 'waiting_payment',
        'amount' => $data['amount'],
        'pix' => [
            'qrcode' => $pixCode,  // Código EMV para copia e cola
            'qrCodeImage' => $qrCodeImage,  // URL da imagem do QR (se disponível)
            'expirationDate' => $result['pix']['expirationDate'] ?? null
        ],
        'secureUrl' => $result['secureUrl'] ?? null,
        'secureId' => $result['secureId'] ?? null
    ]);
} else {
    http_response_code($httpCode ?: 500);
    echo json_encode([
        'error' => 'Erro ao gerar pagamento',
        'message' => $result['message'] ?? $result['error'] ?? 'Erro desconhecido',
        'details' => $result,
        'httpCode' => $httpCode
    ]);
}
