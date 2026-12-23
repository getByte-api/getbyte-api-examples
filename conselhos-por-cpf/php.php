<?php
// Conselhos de classe por CPF — exemplo em PHP (extensão curl)
// Página da API: https://getbyte.co/apis/conselhos-por-cpf
// Uso: GETBYTE_API_KEY=sua_chave CPF=<cpf_do_titular> php php.php

declare(strict_types=1);

const BASE_URL = 'https://gateway.getbyte.co/api/v1';

$apiKey = getenv('GETBYTE_API_KEY');

// CPF de exemplo: informe um CPF pelo qual você tenha base legal para consultar.
$cpf = getenv('CPF');

function cpf_valido(string $cpf): bool
{
    $digitos = preg_replace('/\D/', '', $cpf) ?? '';
    if (strlen($digitos) !== 11 || preg_match('/^(\d)\1{10}$/', $digitos) === 1) {
        return false;
    }

    $dv = static function (string $base): string {
        $soma = 0;
        $peso = strlen($base) + 1;
        for ($i = 0, $n = strlen($base); $i < $n; $i++) {
            $soma += (int) $base[$i] * $peso;
            $peso--;
        }
        $resto = $soma % 11;
        return $resto < 2 ? '0' : (string) (11 - $resto);
    };

    return $dv(substr($digitos, 0, 9)) === $digitos[9]
        && $dv(substr($digitos, 0, 10)) === $digitos[10];
}

function consultar(string $apiKey, array $corpo, int $tentativas = 3): ?array
{
    for ($tentativa = 1; $tentativa <= $tentativas; $tentativa++) {
        $headers = [];
        $ch = curl_init(BASE_URL . '/cpf/conselhos');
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

$script = $_SERVER['SCRIPT_FILENAME'] ?? '';
if ($script !== '' && realpath($script) === realpath(__FILE__)) {
    if (!$apiKey) {
        fwrite(STDERR, "Defina GETBYTE_API_KEY com a chave da sua conta. Crie a conta em https://getbyte.co/cadastro\n");
        exit(1);
    }
    if (!$cpf) {
        fwrite(STDERR, "Defina a variável de ambiente CPF (ex.: CPF=<cpf_do_titular>).\n");
        exit(1);
    }
    if (!cpf_valido($cpf)) {
        fwrite(STDERR, "CPF inválido: dígito verificador errado ou todos os dígitos iguais. Corrija o número (11 dígitos, sem sequência repetida) antes de consultar. A API não foi chamada.\n");
        exit(1);
    }

    try {
        $dados = consultar($apiKey, ['cpf' => $cpf]);
        echo $dados === null
            ? "Sem resultado (veja o comentário do 404/503).\n"
            : json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
    } catch (Throwable $erro) {
        fwrite(STDERR, $erro->getMessage() . "\n");
        exit(1);
    }
}
