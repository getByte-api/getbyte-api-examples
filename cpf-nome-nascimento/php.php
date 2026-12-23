<?php
// Situação cadastral do CPF (nome e nascimento) — exemplo em PHP (extensão curl)
// Página da API: https://getbyte.co/apis/cpf-por-nome-e-nascimento
// Uso: GETBYTE_API_KEY=sua_chave php php.php
//      NOME_MAE="Beltrana Exemplo de Tal" GETBYTE_API_KEY=sua_chave php php.php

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
        $ch = curl_init(BASE_URL . '/cpf/nome-nascimento');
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

        // 403: empresa sem liberação ou sem aceite do termo de finalidade. Não é cobrado.
        if ($status === 403) {
            $detalhe = $json['message'] ?? 'Peça o acesso no painel ou em hey@getbyte.co.';
            throw new RuntimeException(
                'Sem liberação (403): esta API exige liberação da empresa e aceite do termo de finalidade. ' . $detalhe
            );
        }

        // 404 `not_found`: nenhuma pessoa com aquele nome e data. Não é cobrado.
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

        // 401 chave inválida ou de outro tipo · 402 sem saldo · 429 limite
        $detalhe = $json['message'] ?? (is_string($json['error'] ?? null) ? $json['error'] : 'sem detalhe');
        throw new RuntimeException("Erro $status: $detalhe");
    }
    return null;
}

try {
    $corpo = [
        'nome' => 'Fulano Exemplo de Tal',
        'data_nascimento' => '1980-03-05',
    ];
    $nomeMae = getenv('NOME_MAE');
    if ($nomeMae) {
        $corpo['nome_mae'] = $nomeMae;
    }

    $dados = consultar($apiKey, $corpo);
    if ($dados === null) {
        echo "Sem resultado (veja o comentário do 404/503).\n";
    } else {
        $total = $dados['total'] ?? count($dados['pessoas'] ?? []);
        if ($total > 1) {
            fwrite(STDERR, "Homônimos: total={$total}. Não escolha o primeiro CPF no automático; reenvie com nome_mae ou confira a lista.\n");
        }
        echo json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
    }
} catch (Throwable $erro) {
    fwrite(STDERR, $erro->getMessage() . "\n");
    exit(1);
}
