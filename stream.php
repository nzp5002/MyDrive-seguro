<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';

// Iniciar sessão apenas se necessário para checar login do dono
if (session_status() === PHP_SESSION_NONE) session_start();

$token_raw = $_GET['file'] ?? '';
// A chave mestre do servidor para descriptografar o TOKEN (não o arquivo)
$skey = mydrive_skey();

if (empty($token_raw)) exit("Token ausente");

// --- 1. DECODIFICAR O TOKEN DO LINK ---
$decrypted_token = mydrive_decrypt_token($token_raw);

if (!$decrypted_token) exit("Token inválido");

// O token contém: ID_DO_ARQUIVO | TIMESTAMP_EXPIRACAO
list($file_id, $expira) = explode('|', $decrypted_token);

if (time() > $expira) exit("Link de visualização expirado");

// --- 2. BUSCAR DADOS DO ARQUIVO NO BANCO ---
$stmt = $conn->prepare("SELECT arquivo, tipo, user_id FROM files WHERE id = ?");
$stmt->bind_param("i", $file_id);
$stmt->execute();
$file = $stmt->get_result()->fetch_assoc();

if (!$file) exit("Arquivo não encontrado");

// --- 3. DEFINIR A CHAVE DE DESCRIPTOGRAFIA DO CONTEÚDO ---
// IMPORTANTE: Para o stream funcionar em links públicos, a chave de criptografia 
// dos arquivos deve ser consistente. Se você usa uma chave por usuário, 
// busque-a aqui. Se usa a SKEY, use a SKEY.
$chave_arquivo = $skey; 

$caminho_real = __DIR__ . "/uploads/" . $file['arquivo'];

if (file_exists($caminho_real)) {
    // --- 4. DESCRIPTOGRAFAR O ARQUIVO EM TEMPO REAL ---
    $dados_brutos = file_get_contents($caminho_real);
    $conteudo_original = mydrive_decrypt_content($dados_brutos);
    if ($conteudo_original === false) {
        exit("Erro ao descriptografar o conteúdo.");
    }

    // --- 5. ENTREGAR O CONTEÚDO ---
    // Limpar qualquer buffer para não corromper a imagem/vídeo
    if (ob_get_length()) ob_clean();
    
    header('Content-Type: ' . $file['tipo']);
    header('Content-Length: ' . strlen($conteudo_original));
    header('Cache-Control: private, no-store');
    
    echo $conteudo_original;
    exit;
} else {
    exit("Arquivo físico não encontrado.");
}

