# Restrição de crédito CPF e CNPJ — Serasa, Boa Vista, protestos e score

Uma chamada devolve a situação em cada base (Serasa, outras negativações, Boa Vista e protestos), as ocorrências e o score Serasa.

Palavras de busca: restrição de crédito CPF CNPJ, API consulta Serasa, score, negativação.

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/credito/restricoes`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY` (conta **Consultas**, com esta API liberada)
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/restricoes-de-credito
- **OpenAPI:** https://getbyte.co/openapi.json (`POST /credito/restricoes`)
- **Documentação no painel:** https://getbyte.co/panel/docs

Birô só: [Serasa](../restricoes-serasa), [Boa Vista](../restricoes-boa-vista), [Quod](../restricoes-quod). Score de empresa: [risco PJ](../risco-credito-pj).

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `document` | string | sim | CPF (11 dígitos) ou CNPJ (14 dígitos), com ou sem pontuação. |

## Exemplo de resposta (dados fictícios)

Forma publicada na página da API. Documento de exemplo trocado pelo CNPJ fictício deste repositório. `consulta_id` é o das outras consultas.

```json
{
  "data": {
    "documento": "11222333000181",
    "possui_restricao": true,
    "bases_com_restricao": ["serasa"],
    "bases_sem_resposta": ["outras_negativacoes"],
    "bases": {
      "serasa": { "situacao": "consta", "ocorrencias": 1, "valor_total": 219.96 },
      "outras_negativacoes": { "situacao": "nao_informado", "ocorrencias": null, "valor_total": null },
      "boa_vista": { "situacao": "nada_consta", "ocorrencias": 0, "valor_total": null },
      "protestos": { "situacao": "nada_consta", "ocorrencias": 0, "valor_total": null }
    },
    "ocorrencias": [
      {
        "base": "serasa",
        "tipo": "PEFIN",
        "credor": "CREDOR EXEMPLO LTDA",
        "valor": 219.96,
        "data_ocorrencia": "2025-03-20"
      }
    ],
    "scores": [{ "base": "serasa", "valor": 550 }]
  },
  "consulta_id": "…"
}
```

| campo | o que é |
|---|---|
| `possui_restricao` | Se alguma base informa restrição. |
| `bases.*.situacao` | `consta`, `nada_consta` ou `nao_informado`. |
| `ocorrencias[]` | Credor, tipo (PEFIN, REFIN…), valor e data. A página também cita contrato; a amostra não mostra a chave. |
| `scores[]` | Score Serasa (`base` + `valor`). |

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 200 | Consulta concluída. Resultado em `data`. | Grave o `consulta_id` junto do resultado. |
| 400 | Documento ausente ou fora do formato. Não é cobrado. | Corrija o dado. Não repita igual. |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |
| 402 | Conta pré-paga sem saldo. | Recarregue no painel. |
| 403 | Sem liberação da empresa, sem aceite do termo ou sem preço. | Peça a liberação. Não repita igual. |
| 404 | Documento não encontrado na base. Em geral não é cobrado. | Não trate como "nada consta". "Nada consta" é 200. |
| 429 | Limite de requisições ou teto de consultas da conta. | Espere e reduza o ritmo. |
| 503 | `upstream_unavailable`: a fonte não respondeu agora. **Não é cobrado.** | Repita a **mesma** requisição depois do `Retry-After` (em segundos). Não troque o dado. |

O 400 na OpenAPI desta API é `{"error": true, "message": "…"}`. Outras consultas (placa, CPF) usam `{"errors": {"message", "fields"}}`. Os exemplos leem os dois.

## Armadilhas

- API restrita: liberação empresa por empresa e termo de finalidade (proteção do crédito). Seleção de candidato a emprego é vedada.
- Cada birô só mostra o que foi registrado nele. A resposta separa as bases de propósito.
- `nao_informado` não é nome limpo. Essas bases vêm também em `bases_sem_resposta`.
- "Outras negativações" reúne registros fora do Serasa e do Boa Vista. Quando a fonte não separa, a base fica `nao_informado`.
- A mesma dívida pode aparecer em mais de um birô. Por base, cada um conta a sua.
- "Nada consta" é cobrado. Falha do birô volta erro e não é cobrada.
- Cache de 1 hora por documento: repetir no prazo devolve o mesmo resultado e é cobrado igual.
- CPF e CNPJ são dados de crédito de terceiro: consulte só com base legal (LGPD) e não grave a resposta em log.

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave
# padrão: CNPJ fictício 11222333000181. Para um CPF com base legal:
# export DOCUMENT=<cpf_do_titular>

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta Consultas, depois da liberação. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro e peça o acesso em hey@getbyte.co.
