<?php
// security.php — helpers partilhados das correções do 1º dia.
// NÃO contém segredos: todas as chaves/credenciais vêm de variáveis de ambiente.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Carrega .env do diretório do projeto, se existir, sem sobrescrever
// variáveis já definidas no ambiente. Funciona em qualquer servidor
// (Apache, Nginx, Docker, PHP embutido, Termux, etc.): basta colocar
// um arquivo .env na mesma pasta deste arquivo, ou definir as
// variáveis diretamente no ambiente do servidor.
function mydrive_load_env(): void {
    static $loaded = false;
    if ($loaded) return;
    $loaded = true;
    $file = __DIR__ . '/.env';
    if (!is_readable($file)) return;
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (!str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v);
        if (strlen($v) >= 2 && (($v[0] === '"' && $v[-1] === '"') || ($v[0] === "'" && $v[-1] === "'"))) {
            $v = substr($v, 1, -1);
        }
        if ($k === '' || getenv($k) !== false) continue;
        putenv($k . '=' . $v);
        $_ENV[$k] = $v;
        $_SERVER[$k] = $v;
    }
}
mydrive_load_env();

// Chave primária (cifra arquivos novos e gera tokens). Falha fechada se ausente.
function mydrive_skey(): string {
    $k = getenv('SKEY');
    if (!is_string($k) || trim($k) === '') {
        http_response_code(500);
        exit('Configuração de criptografia ausente (SKEY).');
    }
    return trim($k);
}

// Chave legada, SOMENTE para descriptografar arquivos .enc antigos.
// Nunca é usada para cifrar arquivos novos nem gerar tokens.
function mydrive_skey_legacy(): ?string {
    $k = getenv('SKEY_LEGACY');
    if (!is_string($k) || trim($k) === '') {
        return null;
    }
    return trim($k);
}

function mydrive_keys_for_decrypt(): array {
    $keys = [mydrive_skey()];
    $legacy = mydrive_skey_legacy();
    if ($legacy !== null && $legacy !== $keys[0]) {
        $keys[] = $legacy;
    }
    return $keys;
}

// Descriptografa um token "file_id|expira" (aes-128-cbc, IV derivado da chave).
// Tenta a chave primária e, se falhar, a legada. Formato do token inalterado.
function mydrive_decrypt_token(string $token) {
    $token = str_replace(['-', '_'], ['+', '/'], $token);
    $padding = strlen($token) % 4;
    if ($padding > 0) {
        $token .= str_repeat('=', 4 - $padding);
    }
    $raw = base64_decode($token, true);
    if ($raw === false) {
        return false;
    }
    foreach (mydrive_keys_for_decrypt() as $key) {
        $out = openssl_decrypt($raw, "aes-128-cbc", $key, 0, substr(hash('sha256', $key), 0, 16));
        if ($out !== false) {
            return $out;
        }
    }
    return false;
}

// Descriptografa conteúdo de arquivo .enc (aes-256-cbc, IV prefixado).
// Tenta a chave primária e, se falhar, a legada.
function mydrive_decrypt_content(string $raw) {
    $method = "aes-256-cbc";
    $iv_length = openssl_cipher_iv_length($method);
    if (strlen($raw) < $iv_length) {
        return false;
    }
    $iv = substr($raw, 0, $iv_length);
    $cipher = substr($raw, $iv_length);
    foreach (mydrive_keys_for_decrypt() as $key) {
        $out = openssl_decrypt($cipher, $method, $key, OPENSSL_RAW_DATA, $iv);
        if ($out !== false) {
            return $out;
        }
    }
    return false;
}

// Configuração do banco, só de variáveis de ambiente. Falha fechada se faltar.
function mydrive_db_config(): array {
    $cfg = [
        'host' => getenv('DB_HOST'),
        'user' => getenv('DB_USER'),
        'pass' => getenv('DB_PASS'),
        'name' => getenv('DB_NAME'),
        'port' => getenv('DB_PORT') ?: 3306,
    ];
    foreach (['host', 'user', 'pass', 'name'] as $k) {
        if (!is_string($cfg[$k]) || trim((string)$cfg[$k]) === '') {
            http_response_code(500);
            exit('Configuração do banco ausente.');
        }
    }
    $cfg['port'] = (int)$cfg['port'];
    return $cfg;
}

// Cria a ligação MySQL. SSL só é usado se houver um certificado:
// variável DB_SSL_CA, ou um arquivo ca.pem na pasta do projeto.
// Sem certificado, liga sem SSL — funciona em servidor local,
// Docker e outros ambientes sem SSL. Nunca expõe o erro ao usuário.
function mydrive_db_connect() {
    $cfg = mydrive_db_config();
    $ca = getenv('DB_SSL_CA');
    if (!is_string($ca) || trim($ca) === '') {
        foreach ([__DIR__ . '/ca.pem', __DIR__ . '/../ca.pem', __DIR__ . '/../db/ca.pem'] as $cand) {
            if (is_readable($cand)) { $ca = $cand; break; }
        }
    }
    if (is_string($ca) && trim($ca) !== '' && is_readable(trim($ca))) {
        $conn = mysqli_init();
        mysqli_ssl_set($conn, null, null, trim($ca), null, null);
        mysqli_report(MYSQLI_REPORT_OFF);
        $ok = @$conn->real_connect($cfg['host'], $cfg['user'], $cfg['pass'], $cfg['name'], $cfg['port']);
        if (!$ok) return null;
    } else {
        mysqli_report(MYSQLI_REPORT_OFF);
        $conn = @new mysqli($cfg['host'], $cfg['user'], $cfg['pass'], $cfg['name'], $cfg['port']);
        if ($conn->connect_error) return null;
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

// --- CSRF (token de sessão) ---
function csrf_token(): string {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_valid(): bool {
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && isset($_SESSION['csrf_token']) && hash_equals((string)$_SESSION['csrf_token'], $sent);
}

function csrf_require(): void {
    if (!csrf_valid()) {
        http_response_code(403);
        exit('Token CSRF inválido.');
    }
}

function csrf_require_json(): void {
    if (!csrf_valid()) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'success' => false, 'msg' => 'Token CSRF inválido.']);
        exit;
    }
}
