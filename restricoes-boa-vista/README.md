# Restrições de Crédito — Boa Vista (SCPC) por CPF

O CPF entra; volta se há negativação no Boa Vista (SCPC). Só CPF: o Boa Vista de um CNPJ está na API de [restrições de crédito](../restricoes-de-credito).

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/credito/boa-vista`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY` (conta **Consultas**, com esta API liberada)
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/restricoes-boa-vista
- **Guia:** https://getbyte.co/blog/boa-vista-scpc-o-que-e
- **OpenAPI:** https://getbyte.co/openapi.json (`POST /credito/boa-vista`)
- **Documentação no painel:** https://getbyte.co/panel/docs

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `cpf` | string | sim | CPF (11 dígitos), com ou sem pontuação. O campo não se chama `document`. |

## Exemplo de resposta (dados fictícios)

Forma publicada na página da API. A tabela de campos cita `ocorrencias[]` (credor, contrato, valor e datas); a amostra JSON não abre esse array, então o exemplo abaixo também não inventa as chaves.

```json
{
  "data": {
    "possui_restricao": true,
    "bases": {
      "boa_vista": { "situacao": "consta", "ocorrencias": 1, "valor_total": 277.15 }
    }
  },
  "consulta_id": "…"
}
```

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 200 | Consulta concluída. Resultado em `data`. | Grave o `consulta_id` junto do resultado. |
| 400 | CPF ausente ou fora do formato. Não é cobrado. | Corrija o dado. Não repita igual. |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |
| 402 | Conta pré-paga sem saldo. | Recarregue no painel. |
| 403 | Sem liberação da empresa, sem aceite do termo ou sem preço. | Peça a liberação. Não repita igual. |
| 404 | Documento não encontrado na base. Em geral não é cobrado. | Não trate como "nada consta". "Nada consta" é 200. |
| 429 | Limite de requisições ou teto de consultas da conta. | Espere e reduza o ritmo. |
| 503 | `upstream_unavailable`: a fonte não respondeu agora. **Não é cobrado.** | Repita a **mesma** requisição depois do `Retry-After` (em segundos). Não troque o dado. |

O 400 na OpenAPI desta API é `{"error": true, "message": "…"}`. Outras consultas (placa, CPF básico) usam `{"errors": {"message", "fields"}}`. Os exemplos leem os dois.

## Armadilhas

- API restrita: liberação empresa por empresa e termo de finalidade. Seleção de candidato a emprego é vedada.
- Só CPF. CNPJ neste endpoint não é o contrato da OpenAPI.
- Não traz protestos. Protesto tem API própria (https://getbyte.co/apis).
- "Nada consta" no Boa Vista não diz nada sobre o Serasa. "Nada consta" é cobrado; falha do birô não é.
- Cache de 1 hora por documento: repetir no prazo devolve o mesmo resultado e é cobrado igual.
- O exemplo não traz CPF no código. Exporte `CPF` com um número para o qual você tenha base legal (LGPD) e não grave a resposta em log.

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave
export CPF=<cpf_do_titular>

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta Consultas, depois da liberação. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro e peça o acesso em hey@getbyte.co.
