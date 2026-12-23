<?php
// Débitos veiculares (IPVA, multas e licenciamento) — exemplo em PHP (extensão curl)
// Página da API: https://getbyte.co/apis/consulta-debitos
// Uso: GETBYTE_API_KEY=sua_chave php php.php

declare(strict_types=1);

const BASE_URL = 'https://gateway.getbyte.co/api/v1';

$apiKey = getenv('GETBYTE_API_KEY');
if (!$apiKey) {
    fwrite(STDERR, "Defina GETBYTE_API_KEY com a chave da sua conta. Crie a conta em https://getbyte.co/cadastro\n");
    exit(1);
}

function espera_segundos(array $headers, array $dados, int $padrao): int
{
    $corpo = $dados['retry_after'] ?? null;
    if (is_numeric($corpo) && (int) $corpo > 0) {
        return (int) $corpo;
    }
    $header = $headers['retry-after'] ?? null;
    if (is_numeric($header) && (int) $header > 0) {
        return (int) $header;
    }
    return $padrao;
}

function post(string $apiKey, string $caminho, array $corpo): array
{
    $headers = [];
    $ch = curl_init(BASE_URL . $caminho);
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
    return [$status, $json, $headers];
}

function erro_http(int $status, array $json): never
{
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
    // 401 chave inválida ou de outro tipo · 402 sem saldo · 403 serviço não liberado · 429 limite
    $detalhe = $json['message'] ?? (is_string($json['error'] ?? null) ? $json['error'] : 'sem detalhe');
    throw new RuntimeException("Erro $status: $detalhe");
}

function consultar_debitos(string $apiKey, string $plate, int $tentativasEnvio = 3, int $maxPolls = 30): array
{
    $status = 0;
    $json = [];
    $headers = [];
    for ($tentativa = 1; $tentativa <= $tentativasEnvio; $tentativa++) {
        [$status, $json, $headers] = post($apiKey, '/vehicles/debts', ['plate' => $plate]);

        // 429: já há consultas demais em andamento nesta conta (padrão 5).
        if ($status === 429 && $tentativa < $tentativasEnvio) {
            $espera = espera_segundos($headers, $json['data'] ?? $json, 20);
            fwrite(STDERR, "Limite de consultas em andamento (429). Nova tentativa em {$espera}s…\n");
            sleep($espera);
            continue;
        }

        // 503 `upstream_unavailable`: o órgão não respondeu agora. NÃO foi cobrado.
        // Repita a MESMA requisição depois do Retry-After — não troque a placa.
        if ($status === 503 && $tentativa < $tentativasEnvio) {
            $espera = espera_segundos($headers, $json['data'] ?? $json, 30);
            fwrite(STDERR, "Fonte indisponível (503). Nova tentativa em {$espera}s…\n");
            sleep($espera);
            continue;
        }
        break;
    }

    $dados = $json['data'] ?? [];

    // 200: cache da última hora — o resultado já veio no envio.
    if ($status === 200 && ($dados['status'] ?? null) !== 'processing') {
        if (!empty($dados['status']) && $dados['status'] !== 'done') {
            throw new RuntimeException("Consulta terminou com status {$dados['status']} (failed e expired não são cobrados).");
        }
        return $dados;
    }

    // 202: processing + job_id. O resultado sai em /vehicles/debts/status.
    if ($status !== 202 && !($status === 200 && ($dados['status'] ?? null) === 'processing')) {
        erro_http($status, $json);
    }

    $jobId = $dados['job_id'] ?? null;
    if (!$jobId) {
        throw new RuntimeException('Resposta sem job_id; não há o que consultar no /status.');
    }

    $atual = $dados;
    $polls = 0;
    while (($atual['status'] ?? null) === 'processing') {
        $polls++;
        if ($polls > $maxPolls) {
            throw new RuntimeException("A consulta ainda estava em processing depois de {$maxPolls} tentativas.");
        }
        $espera = espera_segundos($headers, $atual, 20);
        fwrite(STDERR, "Ainda processando. Nova consulta de status em {$espera}s…\n");
        sleep($espera);

        [$status, $json, $headers] = post($apiKey, '/vehicles/debts/status', ['job_id' => $jobId]);
        if ($status === 503) {
            $atual['status'] = 'processing';
            $atual['retry_after'] = espera_segundos($headers, [], 30);
            continue;
        }
        if ($status !== 200 && $status !== 202) {
            erro_http($status, $json);
        }
        $atual = $json['data'] ?? [];
    }

    // done é cobrado (inclusive com total 0); failed e expired não são.
    if (($atual['status'] ?? null) !== 'done') {
        $fim = $atual['status'] ?? 'desconhecido';
        throw new RuntimeException("Consulta terminou com status {$fim} (failed e expired não são cobrados).");
    }
    return $atual;
}

try {
    $dados = consultar_debitos($apiKey, 'ABC1D23');
    echo json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
} catch (Throwable $erro) {
    fwrite(STDERR, $erro->getMessage() . "\n");
    exit(1);
}
