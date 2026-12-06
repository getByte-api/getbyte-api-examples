# Consulta FIPE pela placa — exemplos de integração

Valor de mercado do veículo pela placa: valor FIPE do mês, histórico de 23 meses, IPVA estimado e todas as correspondências FIPE quando a placa não distingue a versão.

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/vehicles/fipe`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY`
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/consulta-fipe

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `plate` | string | sim | Minúsculas, espaços, hífen e pontos são normalizados. |

## Exemplo de resposta (dados fictícios)

```json
{
  "data": {
    "placa": "ABC1D23",
    "mes_referencia": "setembro de 2026",
    "codigo_fipe": "024211-0",
    "marca": "Peugeot",
    "modelo": "2008 Allure 1.6 Flex 16V 5p Aut.",
    "ano_modelo": 2016,
    "ano_fabricacao": 2015,
    "valor": 50076,
    "ipva_estimado": {
      "uf": "PR",
      "valor": 1752.66,
      "aliquota": 3.5
    },
    "historico": [
      {
        "mes": "2026-09",
        "valor": 50076
      },
      {
        "mes": "2026-08",
        "valor": 50612
      }
    ],
    "correspondencias": [
      {
        "codigo_fipe": "024211-0",
        "valor": 50076,
        "principal": true
      }
    ]
  },
  "consulta_id": "…"
}
```

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 200 | Consulta concluída. Resultado em `data`. | Grave o `consulta_id` junto do resultado. |
| 400 | Erro de validação: placa ausente, inválida ou sem valor FIPE na base. Não é cobrado. | Corrija o dado. Não repita igual. |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |
| 402 | Conta pré-paga sem saldo. | Recarregue no painel. |
| 429 | Limite de requisições ou teto de consultas da conta. | Espere e reduza o ritmo. |
| 503 | `upstream_unavailable`: a fonte não respondeu agora. **Não é cobrado.** | Repita a **mesma** requisição depois do `Retry-After` (em segundos). Não troque o dado. |

## Armadilhas

- `valor` é número em reais (50076 = R$ 50.076,00). Não divida por 100.
- Grave `mes_referencia` junto com o valor: a FIPE republica a tabela todo mês.
- `ipva_estimado` é valor FIPE × alíquota da UF, não o IPVA devido (ignora isenção, cota única, atraso).
- `correspondencias` pode ter mais de um item: a placa não distingue a versão. Repetir a consulta não muda isso.
- `historico` vem do mês mais recente para o mais antigo.
- Não é o mesmo serviço que `/vehicles/data-v2`: cadastro e valor são duas chamadas.

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta do serviço. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro.
