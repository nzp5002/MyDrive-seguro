<?php
// config.php — bootstrap portátil do MyDrive.
// Fica DENTRO do repositório, na mesma pasta dos arquivos PHP.
// Não depende de nenhuma pasta fora do projeto (nada de ../db/config.php),
// não depende de Termux, Apache ou Docker especificamente: funciona em
// qualquer ambiente PHP com as variáveis de ambiente definidas
// (ou com um arquivo .env na raiz do projeto, ver .env.example).
// NÃO contém segredos: tudo vem de variáveis de ambiente.

require_once __DIR__ . '/security.php';

if (!isset($GLOBALS['conn']) || !($GLOBALS['conn'] instanceof mysqli)) {
    $conn = mydrive_db_connect();
    if ($conn === null) {
        error_log('MyDrive: falha na ligação ao banco de dados.');
        http_response_code(500);
        exit('Banco de dados indisponível. Tente novamente mais tarde.');
    }
    $GLOBALS['conn'] = $conn;
} else {
    $conn = $GLOBALS['conn'];
}

// Variáveis de compatibilidade com código antigo que as usava diretamente.
$db_cfg = mydrive_db_config();
$host = $db_cfg['host'];
$user = $db_cfg['user'];
$pass = $db_cfg['pass'];
$db   = $db_cfg['name'];
$port = $db_cfg['port'];

// Redireciona para o login se não houver sessão. Usa caminho relativo,
// sem depender do domínio, da porta ou da pasta onde o projeto está.
if (!function_exists('checkLogin')) {
    function checkLogin(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['user_id'])) {
            header('Location: login.php');
            exit;
        }
    }
}

// Codifica um ID numérico para uso em URLs (base64url, sem padding).
// É apenas ofuscação, não é segurança: a autorização continua sendo
// feita no servidor, por dono/compartilhamento.
if (!function_exists('encodeId')) {
    function encodeId($id): string {
        return rtrim(strtr(base64_encode((string)(int)$id), '+/', '-_'), '=');
    }
}

// Decodifica o que encodeId() gerou. Aceita também ID numérico puro
// e base64 clássico, para não quebrar links antigos. Retorna 0 se inválido.
if (!function_exists('decodeId')) {
    function decodeId($hash): int {
        if ($hash === null || $hash === '') return 0;
        if (is_int($hash)) return $hash;
        $s = trim((string)$hash);
        if ($s === '') return 0;
        if (ctype_digit($s)) return (int)$s;
        $b64 = strtr($s, '-_', '+/');
        $b64 .= str_repeat('=', (4 - strlen($b64) % 4) % 4);
        $dec = base64_decode($b64, true);
        if ($dec !== false && ctype_digit(trim($dec))) return (int)trim($dec);
        return 0;
    }
}
