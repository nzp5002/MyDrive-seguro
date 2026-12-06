<?php

require_once __DIR__ . '/config.php';

// =========================
// CHAVE FINAL
// =========================
require_once __DIR__ . '/security.php';
$secret_key = mydrive_skey();

// =========================
// TOKEN
// =========================
$token = $_GET['file'] ?? '';

if (empty($token)) {
    die("Acesso negado.");
}

// DESCRIPTOGRAFAR TOKEN (tenta SKEY e, se falhar, SKEY_LEGACY)
$token_decoded = mydrive_decrypt_token($token);

if (!$token_decoded) {
    // Alerta de debug caso a chave gerada no index.php divirja desta por escopo do Termux
    die("Token inválido. Verifique se a SKEY está idêntica no index.php");
}

// Garante que o explode não falhará se a string vier malformada
if (strpos($token_decoded, '|') === false) {
    die("Token corrompido ou chave secreta incompatível.");
}

list($file_id, $expires) = explode('|', $token_decoded);

if (time() > $expires) {
    die("Link expirou.");
}

// =========================
// BUSCAR ARQUIVO
// =========================
$stmt = $conn->prepare("SELECT * FROM files WHERE id = ?");

$stmt->bind_param("i", $file_id);

$stmt->execute();

$file = $stmt->get_result()->fetch_assoc();

if (!$file) {
    die("Arquivo não encontrado no banco de dados.");
}

// =========================
// CAMINHO REAL
// =========================
// NOTA: Ajustado de $file['arquivo'] para $file['caminho'] baseado na estrutura padrão do MyDrive
$nome_arquivo_fisico = $file['caminho'] ?? $file['arquivo'] ?? '';
$caminho_real = __DIR__ . "/uploads/" . $nome_arquivo_fisico;

if (!file_exists($caminho_real)) {
    die("Arquivo físico ausente no servidor.");
}

// =========================
// LER ARQUIVO
// =========================
$raw_data = file_get_contents($caminho_real);

if ($raw_data === false) {
    die("Erro ao ler arquivo.");
}

// =========================
// DESCRIPTOGRAFAR CONTEÚDO
// =========================
$decrypted = mydrive_decrypt_content($raw_data);

// Se o seu upload.php NÃO criptografa o arquivo físico ao salvar, comente a descriptografia acima
// e use a linha abaixo:
// $decrypted = $raw_data;

if ($decrypted === false) {
    die("Erro ao descriptografar o conteúdo do arquivo.");
}

// =========================
// DOWNLOAD
// =========================
// Limpa qualquer buffer de saída residual para evitar corromper o arquivo binário
if (ob_get_length()) ob_end_clean();

header('Content-Description: File Transfer');
header('Content-Type: ' . $file['tipo']);
header('Content-Disposition: attachment; filename="' . $file['nome'] . '"');
header('Content-Length: ' . strlen($decrypted));
header('Cache-Control: must-revalidate');
header('Pragma: public');

echo $decrypted;
exit;
?>

