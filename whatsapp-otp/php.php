<?php
// WhatsApp OTP (código de verificação pelo canal oficial do WhatsApp) — exemplo em PHP (extensão curl)
// Página da API: https://getbyte.co/apis/whatsapp-otp
//
// Uso:
//   GETBYTE_API_KEY=sua_chave php php.php enviar 5511999999999
//   GETBYTE_API_KEY=sua_chave php php.php verificar <token> <codigo>
//
// Erros que este exemplo trata:
//   422 validação (número, token ou código inválido). Nos serviços de OTP o erro de validação é 422
//       com {"error":true,"message":"…"} — diferente das consultas (placa, CPF), que usam 400 com errors.fields.
//   429 reenvio antes da espera mínima: traz retry_after no corpo e o header Retry-After. Não é cobrado.
//   503 indisponível agora: NÃO foi cobrado. Espere o Retry-After e repita com o MESMO número.
//       Se a nova tentativa voltar 429, espere o retry_after dela (a janela de reenvio pode já ter aberto).

declare(strict_types=1);

const BASE_URL = 'https://gateway.getbyte.co/api/v1';

$apiKey = getenv('GETBYTE_API_KEY');
if (!$apiKey) {
    fwrite(STDERR, "Defina GETBYTE_API_KEY com a chave da sua conta. Crie a conta em https://getbyte.co/cadastro\n");
    exit(1);
}

function chamar(string $apiKey, string $caminho, array $corpo): array
{
    $headers = [];
    $ch = curl_init(BASE_URL . $caminho);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $apiKey, 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($corpo),
        CURLOPT_HEADERFUNCTION => function ($ch, string $linha) use (&$headers): int {
            $partes = explode(':', $linha, 2);
            if (count($partes) === 2) {
                $headers[strtolower(trim($partes[0]))] = trim($partes[1]);
            }
            return strlen($linha);
        },
    ]);
    $bruto = curl_exec($ch);
    if ($bruto === false) {
        throw new RuntimeException('Falha de rede: ' . curl_error($ch));
    }
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $json = json_decode((string) $bruto, true) ?? [];

    if ($status >= 200 && $status < 300) {
        return $json['data'] ?? [];
    }
    if ($status === 429) {
        $espera = $json['retry_after'] ?? ($headers['retry-after'] ?? '?');
        throw new RuntimeException("Aguarde {$espera}s para reenviar (429, não cobrado).");
    }
    if ($status === 503) {
        $espera = $headers['retry-after'] ?? '30';
        throw new RuntimeException("Indisponível agora (503, não cobrado). Repita com o MESMO número em {$espera}s.");
    }
    // 422 validação · 401 chave inválida ou de outro tipo · 404 token não encontrado · 402 sem saldo
    $detalhe = $json['message'] ?? (is_string($json['error'] ?? null) ? $json['error'] : 'sem detalhe');
    throw new RuntimeException("Erro $status: $detalhe");
}

$acao = $argv[1] ?? '';
try {
    if ($acao === 'enviar' && isset($argv[2])) {
        // Número internacional, só dígitos: 55 + DDD + número.
        $d = chamar($apiKey, '/whatsapp-otp/otp/send', ['number' => $argv[2]]);
        // Guarde o token no SEU servidor (nunca no navegador): ele é a chave do /verify.
        echo "Enviado. token={$d['token']} expira={$d['expires_at']} reenviar_apos={$d['resend_after']}s\n";
    } elseif ($acao === 'verificar' && isset($argv[2], $argv[3])) {
        $d = chamar($apiKey, '/whatsapp-otp/otp/verify', ['token' => $argv[2], 'code' => $argv[3]]);
        echo "Código verificado em {$d['verified_at']}\n";
    } else {
        fwrite(STDERR, "Uso: php php.php enviar <numero> | php php.php verificar <token> <codigo>\n");
        exit(1);
    }
} catch (Throwable $erro) {
    fwrite(STDERR, $erro->getMessage() . "\n");
    exit(1);
}
