# API consulta Serasa — negativação e score por CPF e CNPJ

O CPF ou o CNPJ entra; volta se há negativação no Serasa (credor, tipo, valor e datas), a situação dos protestos e o score Serasa (0 a 1000).

Palavras de busca: API consulta Serasa, restrição de crédito CPF CNPJ, score Serasa, PEFIN, REFIN.

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/credito/serasa`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY` (conta **Consultas**, com esta API liberada)
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/restricoes-serasa
- **Guia de integração:** https://getbyte.co/blog/api-serasa-consulta-cpf-cnpj
- **OpenAPI:** https://getbyte.co/openapi.json (`POST /credito/serasa`)
- **Documentação no painel:** https://getbyte.co/panel/docs

Não existe um caminho separado de score. O score Serasa vem em `scores[]` nesta resposta. Para Serasa, Boa Vista e protestos numa chamada, use [`restricoes-de-credito`](../restricoes-de-credito).

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `document` | string | sim | CPF (11 dígitos) ou CNPJ (14 dígitos), com ou sem pontuação. |

## Exemplo de resposta (dados fictícios)

A página da API mostra `possui_restricao`, `bases` e `scores`. O [guia](https://getbyte.co/blog/api-serasa-consulta-cpf-cnpj) inclui `ocorrencias` e diz que a forma é a da resposta real. O `consulta_id` é o das outras consultas (também descrito no 200 da OpenAPI). O número de contrato aparece no texto da página; a amostra publicada não traz a chave JSON dele.

```json
{
  "data": {
    "possui_restricao": true,
    "bases": {
      "serasa": { "situacao": "consta", "ocorrencias": 1, "valor_total": 219.96 },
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

`situacao` em cada base, segundo o guia: `consta`, `nada_consta` ou `nao_informado`. A tabela curta da página só cita "consta ou nada consta".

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

- API restrita: liberação empresa por empresa e termo de finalidade (proteção do crédito). Não sai no cadastro. Seleção de candidato a emprego é vedada.
- "Nada consta" no Serasa não diz nada sobre Boa Vista ou Quod. `nao_informado` é dúvida, não nome limpo.
- "Nada consta" é cobrado (a base foi consultada). Falha do birô volta erro e não é cobrada.
- Cache de 1 hora por documento: repetir no prazo devolve o mesmo resultado e é cobrado igual.
- O score é o do Serasa, de 0 a 1000. Não é o score do Boa Vista nem o do Quod.
- PEFIN é pendência de empresas em geral; REFIN é de bancos e financeiras. O tipo vem em cada ocorrência.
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
