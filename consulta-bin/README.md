# Consulta de BIN (cartão) — exemplos de integração

Bandeira, crédito ou débito, categoria, pré-pago, banco emissor e país de um cartão pelos primeiros dígitos.

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/cards/bin`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY`
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/consulta-bin

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `bin` | string | sim | Os 6 a 8 primeiros dígitos do cartão. Nunca o número completo. |

## Exemplo de resposta (dados fictícios)

```json
{
  "data": {
    "bin": "516292",
    "precisao": 6,
    "bandeira": "mastercard",
    "tipo": "credito",
    "categoria": "Platinum",
    "prepago": null,
    "emissor": {
      "nome": "Banco Exemplo S.A.",
      "site": null,
      "telefone": null
    },
    "pais": {
      "iso2": "BR",
      "nome": "Brasil"
    }
  },
  "consulta_id": "…"
}
```

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 200 | Consulta concluída. Resultado em `data`. | Grave o `consulta_id` junto do resultado. |
| 400 | Erro de validação: BIN ausente ou fora de 6 a 8 dígitos (o número completo do cartão é recusado). Não é cobrado. | Corrija o dado. Não repita igual. |
| 404 | `not_found`: o BIN não consta na base. Não é cobrado. | Trate como resposta ("não consta"). |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |
| 402 | Conta pré-paga sem saldo. | Recarregue no painel. |
| 429 | Limite de requisições ou teto de consultas da conta. | Espere e reduza o ritmo. |
| 503 | `upstream_unavailable`: a fonte não respondeu agora. **Não é cobrado.** | Repita a **mesma** requisição depois do `Retry-After` (em segundos). Não troque o dado. |

## Armadilhas

- Mande só os 6 a 8 primeiros dígitos. O número completo é recusado com 400 e puxaria a sua integração para o escopo do PCI-DSS.
- `prepago` é `true` ou `null`, nunca `false`: trate `null` como "não sei".
- Use o resultado como sinal, não como veredito: faixas que mudaram de banco podem vir desatualizadas.

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta do serviço. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro.
