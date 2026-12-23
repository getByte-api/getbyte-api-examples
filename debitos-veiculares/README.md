# Débitos veiculares (IPVA, multas e licenciamento) — exemplos de integração

Quanto o veículo deve, separado em IPVA, multas, licenciamento e outros débitos, só com a placa. A consulta vai aos órgãos de trânsito e é **assíncrona**: o primeiro POST devolve `202` com `status: processing` e um `job_id`; o resultado sai depois, em outro endpoint.

- **Envio:** `POST https://gateway.getbyte.co/api/v1/vehicles/debts`
- **Status:** `POST https://gateway.getbyte.co/api/v1/vehicles/debts/status`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY`
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/consulta-debitos
- **Guia:** https://getbyte.co/blog/melhor-api-de-consulta-de-debitos-veiculares

Cadastro do veículo: [`consulta-placa`](../consulta-placa) e [`consulta-placa-completa`](../consulta-placa-completa). Valor FIPE: [`consulta-fipe`](../consulta-fipe).

## Corpo da requisição (JSON)

Envio:

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `plate` | string | sim | Placa antiga (ABC1234) ou Mercosul (ABC1D23). Hífen, espaço e minúsculas são normalizados. UF, Renavam e CPF do dono não entram. |

Status:

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `job_id` | string | sim | O `job_id` devolvido no `202` do envio. |

## Fluxo de polling

1. `POST /vehicles/debts` com a placa.
2. Se a mesma placa foi consultada na última hora, o envio já devolve **200** com o resultado (`status: done`).
3. Caso contrário, a resposta é **202** com `data.status` = `processing`, `data.job_id` e `data.retry_after` (cerca de 20 segundos).
4. Espere `retry_after` segundos e chame `POST /vehicles/debts/status` com `{ "job_id": "…" }`.
5. Enquanto `data.status` for `processing`, repita o passo 4. Não reenvie a placa: isso abre outro job.
6. Pare quando o status sair de `processing`: `done` (resultado pronto), `failed` ou `expired`.

Não há webhook. Os exemplos desta pasta já fazem o envio e o polling.

## Exemplo de resposta (dados fictícios)

Envio, enquanto o órgão ainda não respondeu:

```json
{
  "data": {
    "status": "processing",
    "job_id": "99fa04c8-3ddf-40b0-b933-9cf98668f20b",
    "retry_after": 20
  }
}
```

Resultado pronto (`done`):

```json
{
  "data": {
    "status": "done",
    "placa": "ABC1D23",
    "total": 1245.7,
    "detalhado": true,
    "consultado_em": "2026-12-23T14:02:11-03:00",
    "ipva": {
      "consta": true,
      "total": 980.4,
      "ocorrencias": [
        { "descricao": "IPVA 2026", "valor": 980.4 }
      ]
    },
    "multas": {
      "consta": true,
      "total": 265.3,
      "ocorrencias": [
        { "descricao": "Excesso de velocidade", "valor": 265.3 }
      ]
    },
    "licenciamento": { "consta": false, "total": 0, "ocorrencias": [] },
    "outros": { "consta": false, "total": 0, "ocorrencias": [] }
  },
  "consulta_id": "…"
}
```

| campo | o que é |
|---|---|
| `status` | `processing` no envio; `done`, `failed` ou `expired` no resultado. |
| `job_id` | Identificador do job. Use só no `/status`. |
| `retry_after` | Segundos até a próxima pergunta de status. |
| `total` | Soma dos débitos em reais. `0` é resultado válido (nada em aberto). |
| `ipva` / `multas` / `licenciamento` / `outros` | Cada bloco com `consta`, `total` e `ocorrencias`. |
| `detalhado` | `false` quando o órgão só informou o total de cada grupo, sem a lista. |
| `consultado_em` | Quando o resultado ficou pronto. |

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 202 | Job aceito. Resultado ainda não está pronto. | Guarde o `job_id` e faça o polling em `/vehicles/debts/status` a cada `retry_after`. |
| 200 | No envio: cache da última hora, resultado já em `data`. No status: leia `data.status`. | Se `done`, grave o `consulta_id` junto do resultado. `failed` e `expired` não são cobrados. |
| 400 | Erro de validação: placa ausente, inválida ou não encontrada. Não é cobrado. | Corrija o dado. Não repita igual. |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |
| 402 | Conta pré-paga sem saldo. | Recarregue no painel. |
| 429 | Limite de consultas em andamento (padrão: 5 por conta) ou teto da conta. | Espere o `Retry-After` e só então envie outra placa. |
| 503 | `upstream_unavailable`: o órgão recusou o envio agora. **Não é cobrado.** | Repita a **mesma** requisição depois do `Retry-After` (em segundos). Não troque a placa. |

Quando a placa não é encontrada, o job termina em `failed` e não é cobrado.

## Armadilhas

- O envio **não** devolve o valor dos débitos. Quem trata o `202` como resultado lê `processing` e para cedo.
- Polling é no `job_id`, no endpoint `/vehicles/debts/status`. Reenviar a placa abre outro job e conta no teto de 5 em andamento.
- Só `done` é cobrado, inclusive com `total` 0 (sem débito é resultado válido). `failed` e `expired` não são cobrados.
- `detalhado: false` não é erro: o órgão devolveu só o total de cada grupo, e as listas vêm vazias.
- A resposta não traz nome nem CPF do proprietário.
- Cache de 1 hora por placa: repetir no prazo devolve o resultado na hora e é cobrado igual.
- A consulta pode levar de segundos a alguns minutos. Timeout de 60 segundos em cada POST basta; o tempo total é o do polling.

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta do serviço. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro.
