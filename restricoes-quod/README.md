# Restrições de Crédito — Quod por CPF e CNPJ

O CPF ou o CNPJ entra; volta se há pendência no Quod, as ações cíveis e a quantidade de cheques sem fundo.

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/credito/quod`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY` (conta **Consultas**, com esta API liberada)
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/restricoes-quod
- **Guia:** https://getbyte.co/blog/quod-o-que-e
- **OpenAPI:** https://getbyte.co/openapi.json (`POST /credito/quod`)
- **Documentação no painel:** https://getbyte.co/panel/docs

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `document` | string | sim | CPF (11 dígitos) ou CNPJ (14 dígitos), com ou sem pontuação. |

## Exemplo de resposta (dados fictícios)

Forma publicada na página da API. A tabela de campos cita `ocorrencias[]`; a amostra JSON não abre esse array.

```json
{
  "data": {
    "possui_restricao": false,
    "bases": {
      "quod": { "situacao": "nada_consta", "ocorrencias": 0, "valor_total": null }
    },
    "acoes_civeis": {
      "total": 1,
      "processos": [{ "acao": "EXECUCAO DE TITULO EXTRAJUDICIAL" }]
    },
    "cheques_sem_fundo": 0
  },
  "consulta_id": "…"
}
```

Ação cível não é dívida nem condenação: é a existência de um processo. A página diz que a pendência traz credor, valor e datas; essas chaves não aparecem na amostra.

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

- API restrita: liberação empresa por empresa e termo de finalidade. Seleção de candidato a emprego é vedada.
- "Nada consta" no Quod não diz nada sobre Serasa ou Boa Vista.
- Não traz protestos. Protesto tem API própria (https://getbyte.co/apis).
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
