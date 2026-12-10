<?php
/**
 * Recebe o formulário de contato do site e envia por e-mail para a equipe do Grupo Beiramar.
 *
 * Formulário atendido (campo "formulario"):
 *   contato → página inicial, seção "Fale com o Grupo"
 *
 * O envio usa a função mail() do PHP da própria hospedagem (Hostinger), sem
 * serviço de terceiros — o mesmo modelo do site da BRM Asset. O remetente precisa
 * ser uma conta de e-mail existente do domínio grupobeiramar.com.br; o e-mail de
 * quem preencheu vai no "Responder para".
 */

declare(strict_types=1);

const DESTINO   = 'imobiliaria@grupobeiramar.com.br';
const REMETENTE = 'imobiliaria@grupobeiramar.com.br';
const NOME_SITE = 'Site Grupo Beiramar';

// Assuntos aceitos (os mesmos do <select> do formulário).
const ASSUNTOS = [
    'Comprar ou vender um imóvel',
    'Locação',
    'Investir com a BRM Asset',
    'Negócios / BRM IB',
    'Incorporação / BRM Inc',
    'Outro assunto',
];

// Limite de envios por visitante: 5 a cada 10 minutos.
const LIMITE_ENVIOS = 5;
const JANELA_SEGUNDOS = 600;

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$querJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function responder(bool $ok, string $erro = '', int $status = 200): never
{
    global $querJson;
    if ($querJson) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'erro' => $erro], JSON_UNESCAPED_UNICODE);
        exit;
    }
    // Sem JavaScript: volta para a página de origem, na seção de contato, com o resultado no endereço.
    $volta = '/';
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === host_do_site()) {
        $volta = (string) (parse_url($ref, PHP_URL_PATH) ?: '/');
    }
    header('Location: ' . $volta . ($ok ? '?enviado=1' : '?erro=1') . '#contato', true, 303);
    exit;
}

function host_do_site(): string
{
    return strtolower((string) preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
}

/** Texto de uma linha, sem quebras (evita injeção de cabeçalhos) e com tamanho máximo. */
function linha(string $campo, int $max): string
{
    $v = trim((string) ($_POST[$campo] ?? ''));
    $v = (string) preg_replace('/[\r\n\t]+/', ' ', $v);
    return mb_substr($v, 0, $max);
}

/** Nome para cabeçalho de e-mail, sempre codificado: nunca é lido como outro cabeçalho. */
function nome_cabecalho(string $nome): string
{
    return '=?UTF-8?B?' . base64_encode($nome) . '?=';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    responder(false, 'metodo', 405);
}

// Só aceita envios feitos a partir do próprio site.
$origem = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
if ($origem !== '' && strtolower((string) parse_url($origem, PHP_URL_HOST)) !== host_do_site()) {
    responder(false, 'origem', 403);
}

// Campo isca: invisível para pessoas, preenchido por robôs. Finge sucesso.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    responder(true);
}

// Limite de envios por endereço IP (guardado só como hash, por 10 minutos).
$pasta = sys_get_temp_dir() . '/gb-formularios';
if (!is_dir($pasta)) {
    @mkdir($pasta, 0700, true);
}
$arquivo = $pasta . '/' . hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|gb') . '.json';
$agora = time();
$envios = is_file($arquivo) ? (json_decode((string) @file_get_contents($arquivo), true) ?: []) : [];
$envios = array_values(array_filter($envios, fn($t) => is_int($t) && $t > $agora - JANELA_SEGUNDOS));
if (count($envios) >= LIMITE_ENVIOS) {
    responder(false, 'limite', 429);
}

$formulario = linha('formulario', 20);
$nome       = linha('nome', 120);
$email      = linha('email', 160);
$assunto    = linha('assunto', 60);
$mensagem   = mb_substr(trim((string) ($_POST['mensagem'] ?? '')), 0, 5000);

if ($formulario !== 'contato') {
    responder(false, 'formulario', 400);
}
if ($nome === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    responder(false, 'campos', 422);
}
if (!in_array($assunto, ASSUNTOS, true)) {
    $assunto = 'Outro assunto';
}

date_default_timezone_set('America/Sao_Paulo');
$pagina = (string) (parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH) ?: '—');

$linhas = [
    'Nova mensagem enviada pela seção "Fale com o Grupo" do site.',
    '',
    'Nome: ' . $nome,
    'E-mail: ' . $email,
    'Assunto: ' . $assunto,
    '',
    'Mensagem:',
    $mensagem !== '' ? $mensagem : '(sem mensagem)',
    '',
    '—',
    'Aviso de privacidade exibido no formulário: sim',
    'Página: ' . $pagina,
    'Data: ' . date('d/m/Y H:i') . ' (horário de Brasília)',
    'Para responder, use "Responder" no seu e-mail: a resposta vai direto para ' . $email . '.',
];
$corpo = implode("\r\n", $linhas);

$cabecalhos = [
    'From: ' . nome_cabecalho(NOME_SITE) . ' <' . REMETENTE . '>',
    'Reply-To: ' . nome_cabecalho($nome) . ' <' . $email . '>',
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
    'X-Mailer: Grupo Beiramar site',
];

$enviado = mail(
    DESTINO,
    mb_encode_mimeheader('[Site Grupo Beiramar] Novo contato — ' . $assunto . ' — ' . $nome, 'UTF-8'),
    $corpo,
    implode("\r\n", $cabecalhos),
    '-f' . REMETENTE
);

if (!$enviado) {
    responder(false, 'envio', 500);
}

$envios[] = $agora;
@file_put_contents($arquivo, json_encode($envios), LOCK_EX);
responder(true);
