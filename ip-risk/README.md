# IP risco e anonimato (VPN, proxy, Tor) — exemplos de integração

Sinais de VPN, proxy, Tor e hospedagem de um IP, sempre com grau de confiança e data do último avistamento. São sinais para a sua regra, não um veredito.

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/ip/risk`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY`
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/ip-risk

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `ip` | string | não | IP a avaliar (no corpo do POST ou em `?ip=` no GET). Sem ele, usa o IP de quem chama. |

## Exemplo de resposta (dados fictícios)

```json
{
  "data": {
    "ip": "8.8.8.8",
    "signals": {
      "is_vpn": true,
      "is_proxy": false,
      "is_tor": false,
      "is_relay": false,
      "is_hosting": false,
      "is_network_service": false,
      "is_malicious": false,
      "is_anonymous": true
    },
    "confidence": 60,
    "last_seen": "2026-08-30",
    "network": {
      "asn": 15169,
      "organization": "Google LLC"
    }
  },
  "consulta_id": "…"
}
```

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 200 | Consulta concluída. Resultado em `data`. | Grave o `consulta_id` junto do resultado. |
| 400 | Erro de validação: IP inválido, privado ou reservado. Aqui o corpo é `{"error":true,"message":"…"}`. | Corrija o dado. Não repita igual. |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |
| 402 | Conta pré-paga sem saldo. | Recarregue no painel. |
| 429 | Limite de requisições ou teto de consultas da conta. | Espere e reduza o ritmo. |
| 503 | nesta API o 503 significa que não há sinais para este IP ("não sei", que é diferente de "limpo"). Não é cobrado; repetir na hora não ajuda. | Trate como "sem dado". |

## Armadilhas

- Não existe campo "bloquear": é deliberado. Use `confidence`, `last_seen` e `network` antes de negar acesso a alguém.
- Exemplo real de erro da fonte: o DNS público do Google já voltou `is_vpn: true` com confiança 60.
- `confidence` é `null` quando nenhuma flag está ligada. Não trate `null` como zero.
- Nunca devolvemos todos os sinais em `false` por falta de dado: aí é 503.

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta do serviço. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro.
