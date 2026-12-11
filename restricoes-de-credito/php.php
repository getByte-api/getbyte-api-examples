<?php
// Restrição de crédito de CPF ou CNPJ: Serasa, Boa Vista, protestos e score — exemplo em PHP (extensão curl)
// Página da API: https://getbyte.co/apis/restricoes-de-credito
// Uso: GETBYTE_API_KEY=sua_chave php php.php

declare(strict_types=1);

const BASE_URL = 'https://gateway.getbyte.co/api/v1';

$apiKey = getenv('GETBYTE_API_KEY');
if (!$apiKey) {
    fwrite(STDERR, "Defina GETBYTE_API_KEY com a chave da sua conta. Crie a conta em https://getbyte.co/cadastro\n");
    exit(1);
}

// CNPJ fictício, o mesmo dos exemplos de consulta CNPJ. Não é uma empresa real.
// Para consultar um CPF, exporte DOCUMENT com um número para o qual você tenha base legal (LGPD).
$documento = getenv('DOCUMENT') ?: '11222333000181';

function consultar(string $apiKey, array $corpo, int $tentativas = 3): ?array
{
    for ($tentativa = 1; $tentativa <= $tentativas; $tentativa++) {
        $headers = [];
        $ch = curl_init(BASE_URL . '/credito/restricoes');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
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

        // 400: documento ausente ou fora do formato. Não é cobrado. Repetir não resolve.
        // A OpenAPI descreve {"error":true,"message":"…"}. Outras consultas usam
        // {"errors":{"message":"…","fields":[{"field":"…","message":"…"}]}}. Leia os dois.
        if ($status === 400) {
            $campos = array_map(
                fn (array $f): string => ($f['field'] ?? '?') . ': ' . ($f['message'] ?? ''),
                $json['errors']['fields'] ?? []
            );
            $detalhe = $campos ? implode('; ', $campos) : ($json['errors']['message'] ?? $json['message'] ?? '');
            throw new InvalidArgumentException("Dado inválido (400): $detalhe");
        }

        // 503 `upstream_unavailable`: a fonte não respondeu agora. NÃO foi cobrado.
        // Repita a MESMA requisição depois do Retry-After — não troque o dado enviado.
        if ($status === 503 && $tentativa < $tentativas) {
            $espera = (int) ($headers['retry-after'] ?? 30) ?: 30;
            fwrite(STDERR, "Fonte indisponível (503). Nova tentativa em {$espera}s…\n");
            sleep($espera);
            continue;
        }

        // 401 chave inválida ou de outro tipo · 402 sem saldo
        // 403 API restrita: sem liberação da empresa ou sem aceite do termo
        // 404 documento não encontrado (em geral não cobrado) · 429 limite
        $detalhe = $json['message'] ?? (is_string($json['error'] ?? null) ? $json['error'] : 'sem detalhe');
        throw new RuntimeException("Erro $status: $detalhe");
    }
    return null;
}

try {
    $dados = consultar($apiKey, ['document' => $documento]);
    echo $dados === null
        ? "Sem resultado (veja o comentário do 404/503).\n"
        : json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
} catch (Throwable $erro) {
    fwrite(STDERR, $erro->getMessage() . "\n");
    exit(1);
}
