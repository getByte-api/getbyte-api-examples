# Consulta de placa (dados do veículo) — exemplos de integração

Dados cadastrais de um veículo a partir da placa: marca, modelo, ano, chassi, motor, cor, município e mais. Aceita placa antiga (ABC1234) e Mercosul (ABC1D23).

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/vehicles/data-v2`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY`
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/consulta-veiculos

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `plate` | string | sim | Placa sem hífen. Espaços e minúsculas são normalizados; o hífen não é removido. |

## Exemplo de resposta (dados fictícios)

```json
{
  "data": {
    "placa": "ABC1D23",
    "chassi": "9BW000000AB000000",
    "marca": "Peugeot",
    "modelo": "2008 Allure 1.6 Flex 16V 5p Aut.",
    "ano_fabricacao": 2015,
    "ano_modelo": "2016",
    "combustivel": "ALCOOL / GASOLINA",
    "cor": "BRANCA",
    "municipio": "CURITIBA",
    "uf_placa": "PR",
    "potencia": 122,
    "cilindradas": "1587",
    "base": "basev2"
  },
  "consulta_id": "…"
}
```

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 200 | Consulta concluída. Resultado em `data`. | Grave o `consulta_id` junto do resultado. |
| 400 | Erro de validação: placa ausente, inválida ou não encontrada na base. A mensagem dentro de `errors.fields` diz qual dos casos. Não é cobrado. | Corrija o dado. Não repita igual. |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |
| 402 | Conta pré-paga sem saldo. | Recarregue no painel. |
| 429 | Limite de requisições ou teto de consultas da conta. | Espere e reduza o ritmo. |
| 503 | `upstream_unavailable`: a fonte não respondeu agora. **Não é cobrado.** | Repita a **mesma** requisição depois do `Retry-After` (em segundos). Não troque o dado. |

## Armadilhas

- Erro de validação é **400** (não 422) e o corpo é `errors.fields`, não `{error, message}`.
- "Placa não encontrada" e "placa inválida" chegam com o mesmo 400; quem distingue é a mensagem do campo.
- As chaves da resposta vêm sempre, com `null` onde a fonte não tem o dado. Chave com `null` não é erro.
- O 401 tem dois corpos possíveis: `{"error":true,"message":"…"}` (chave inválida) e `{"error":"Unauthorized"}` (chave de outro tipo de conta).
- Repetir a mesma placa dentro do prazo de cache devolve o mesmo resultado e é cobrado igual.

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta do serviço. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro.
