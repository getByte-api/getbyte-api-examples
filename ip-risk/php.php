<?php
// IP risco e anonimato (VPN, proxy, Tor) — exemplo em PHP (extensão curl)
// Página da API: https://getbyte.co/apis/ip-risk
// Uso: GETBYTE_API_KEY=sua_chave php php.php

declare(strict_types=1);

const BASE_URL = 'https://gateway.getbyte.co/api/v1';

$apiKey = getenv('GETBYTE_API_KEY');
if (!$apiKey) {
    fwrite(STDERR, "Defina GETBYTE_API_KEY com a chave da sua conta. Crie a conta em https://getbyte.co/cadastro\n");
    exit(1);
}

function consultar(string $apiKey, array $corpo, int $tentativas = 1): ?array
{
    for ($tentativa = 1; $tentativa <= $tentativas; $tentativa++) {
        $headers = [];
        $ch = curl_init(BASE_URL . '/ip/risk');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json',
            ],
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
            return $json['data'] ?? null;
        }

        // 400: erro de validação. O problema é o dado enviado — repetir não resolve.
        // O corpo é {"errors": {"message": "…", "fields": [{"field": "…", "message": "…"}]}}.
        if ($status === 400) {
            $campos = array_map(
                fn (array $f): string => ($f['field'] ?? '?') . ': ' . ($f['message'] ?? ''),
                $json['errors']['fields'] ?? []
            );
            $detalhe = $campos ? implode('; ', $campos) : ($json['errors']['message'] ?? $json['message'] ?? '');
            throw new InvalidArgumentException("Dado inválido (400): $detalhe");
        }

        // 503: nesta API o 503 significa que não há sinais para este IP ("não sei", que é diferente de "limpo"). Não é cobrado; repetir na hora não ajuda.
        if ($status === 503) {
            return null;
        }

        // 401 chave inválida ou de outro tipo · 402 sem saldo · 403 serviço não liberado · 429 limite
        $detalhe = $json['message'] ?? (is_string($json['error'] ?? null) ? $json['error'] : 'sem detalhe');
        throw new RuntimeException("Erro $status: $detalhe");
    }
    return null;
}

try {
    $dados = consultar($apiKey, ['ip' => '8.8.8.8']);
    echo $dados === null
        ? "Sem resultado (veja o comentário do 404/503).\n"
        : json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
} catch (Throwable $erro) {
    fwrite(STDERR, $erro->getMessage() . "\n");
    exit(1);
}
