<?php
// Registro profissional (CRM, CRO, CRBM, CRF e OAB) — exemplo em PHP (extensão curl)
// Página da API: https://getbyte.co/apis/registro-profissional
// Uso: GETBYTE_API_KEY=sua_chave php php.php

declare(strict_types=1);

const BASE_URL = 'https://gateway.getbyte.co/api/v1';

$apiKey = getenv('GETBYTE_API_KEY');
if (!$apiKey) {
    fwrite(STDERR, "Defina GETBYTE_API_KEY com a chave da sua conta. Crie a conta em https://getbyte.co/cadastro\n");
    exit(1);
}

function consultar(string $apiKey, array $corpo, int $tentativas = 3): ?array
{
    for ($tentativa = 1; $tentativa <= $tentativas; $tentativa++) {
        $headers = [];
        $ch = curl_init(BASE_URL . '/conselhos/registro');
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

        // 404 `not_found`: não consta na base. É uma resposta, não uma falha. Não é cobrado.
        if ($status === 404) {
            return null;
        }

        // 503 `upstream_unavailable`: a fonte não respondeu agora. NÃO foi cobrado.
        // Repita a MESMA requisição depois do Retry-After — não troque o dado enviado.
        if ($status === 503 && $tentativa < $tentativas) {
            $espera = (int) ($headers['retry-after'] ?? 30) ?: 30;
            fwrite(STDERR, "Fonte indisponível (503). Nova tentativa em {$espera}s…\n");
            sleep($espera);
            continue;
        }

        // 401 chave inválida ou de outro tipo · 402 sem saldo · 403 serviço não liberado · 429 limite
        $detalhe = $json['message'] ?? (is_string($json['error'] ?? null) ? $json['error'] : 'sem detalhe');
        throw new RuntimeException("Erro $status: $detalhe");
    }
    return null;
}

try {
    $dados = consultar($apiKey, ['council' => 'crm', 'number' => '12345', 'uf' => 'PR']);
    echo $dados === null
        ? "Sem resultado (veja o comentário do 404/503).\n"
        : json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
} catch (Throwable $erro) {
    fwrite(STDERR, $erro->getMessage() . "\n");
    exit(1);
}
