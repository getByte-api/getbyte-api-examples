# Risco de crédito PJ — score empresarial por CNPJ

O CNPJ entra; volta o score de risco da empresa (0 a 1000, classe e probabilidade de inadimplência), os protestos e o resumo de cheques sem fundo.

Palavras de busca: score de crédito CNPJ, risco de crédito PJ, restrição de crédito.

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/credito/risco-pj`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY` (conta **Consultas**, com esta API liberada)
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/risco-credito-pj
- **OpenAPI:** https://getbyte.co/openapi.json (`POST /credito/risco-pj`)
- **Documentação no painel:** https://getbyte.co/panel/docs

Este score não é o score Serasa. O score Serasa de um CPF ou CNPJ está em [`restricoes-serasa`](../restricoes-serasa) (`scores[]`) e em [`restricoes-de-credito`](../restricoes-de-credito).

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `document` | string | sim | CNPJ (14 dígitos), com ou sem pontuação. Não aceita CPF. |

## Exemplo de resposta (dados fictícios)

Forma publicada na página da API, com o CNPJ fictício `11.222.333/0001-81`. A página descreve também vencimento do protesto e, no resumo, pendências, cheques sustados e devolvidos; a amostra JSON não nomeia essas chaves.

```json
{
  "data": {
    "score": { "valor": 757, "classe": "A", "probabilidade_inadimplencia": 4 },
    "consta": true,
    "resumo": {
      "protestos": { "quantidade": 2, "valor_total": 9443 },
      "cheques_sem_fundo": { "quantidade": 0 }
    },
    "protestos": [
      {
        "data": "2025-05-16",
        "valor": 3636.57,
        "cartorio": 1,
        "cidade": "CIDADE EXEMPLO",
        "uf": "PR"
      }
    ]
  },
  "consulta_id": "…"
}
```

Quanto maior `score.valor`, menor o risco. `probabilidade_inadimplencia` é a probabilidade de empresas daquela classe apresentarem débito no mercado em 12 meses.

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 200 | Consulta concluída. Resultado em `data`. | Grave o `consulta_id` junto do resultado. |
| 400 | CNPJ ausente ou fora do formato. Não é cobrado. | Corrija o dado. Não repita igual. |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |
| 402 | Conta pré-paga sem saldo. | Recarregue no painel. |
| 403 | Sem liberação da empresa, sem aceite do termo ou sem preço. | Peça a liberação. Não repita igual. |
| 404 | Documento não encontrado na base. Em geral não é cobrado. | Não trate como score alto nem como "não consta". |
| 429 | Limite de requisições ou teto de consultas da conta. | Espere e reduza o ritmo. |
| 503 | `upstream_unavailable`: a fonte não respondeu agora. **Não é cobrado.** | Repita a **mesma** requisição depois do `Retry-After` (em segundos). Não troque o dado. |

O 400 na OpenAPI desta API é `{"error": true, "message": "…"}`. Outras consultas (placa, CNPJ básico) usam `{"errors": {"message", "fields"}}`. Os exemplos leem os dois.

## Armadilhas

- API restrita: liberação empresa por empresa e termo de finalidade.
- Só CNPJ. O campo chama `document`, não `cnpj`.
- O score é de um birô e pode divergir do Serasa para a mesma empresa.
- Dívida ativa federal é outra API (https://getbyte.co/apis/divida-ativa-uniao).
- Cache de 1 hora por CNPJ: repetir no prazo devolve o mesmo resultado e é cobrado igual.
- A página não diz se "nada a registrar" é cobrado. Nas APIs de birô irmãs, "nada consta" é cobrado e falha da fonte não é.

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave
# padrão: CNPJ fictício 11222333000181. Outro CNPJ: export DOCUMENT=<cnpj>

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta Consultas, depois da liberação. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro e peça o acesso em hey@getbyte.co.
