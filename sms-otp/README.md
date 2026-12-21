# SMS OTP — exemplos de integração

Envia um código de verificação por SMS e confere o que o usuário digitou. São dois endpoints: um manda, o outro valida. O código fica com a getByte; você guarda só o `token` do envio.

- **Enviar:** `POST https://gateway.getbyte.co/api/v1/sms/otp/send`
- **Verificar:** `POST https://gateway.getbyte.co/api/v1/sms/otp/verify`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY` (chave de uma conta do tipo SMS OTP)
- **Página da API (preço por país, campos e perguntas frequentes):** https://getbyte.co/apis/sms-otp

## `POST /sms/otp/send`

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `number` | string | sim | Internacional, só dígitos: `5511999999999`. |
| `locale` | string | não | Sem ele, o idioma sai do **país do número** (+595 → espanhol, +1 → inglês). Não é pt-BR por padrão. |
| `webhook_url` | string | não | Recebe um POST a cada avanço do estado de entrega. Só https e endereço público. |
| `cooldown_seconds` | number | não | Só **aumenta** a espera de reenvio configurada na conta, nunca reduz. Máx. 900. |

```json
{
  "error": false,
  "message": "OTP enviado com sucesso.",
  "data": {
    "token": "a3f8c2d1e4b7…(64 caracteres)",
    "expires_at": "2026-03-20T11:30:00-03:00",
    "resend_after": 60
  }
}
```

## `POST /sms/otp/verify`

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `token` | string | sim | Exatamente 64 caracteres, o devolvido pelo `/send`. |
| `code` | string | sim | O código que o usuário recebeu. |

```json
{
  "error": false,
  "message": "Código verificado com sucesso.",
  "data": { "token": "a3f8c2d1e4b7…", "verified_at": "2026-03-20T11:25:13-03:00" }
}
```

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 422 | Validação: número ausente ou inválido, destino sem rota, código errado, código expirado. Corpo `{"error":true,"message":"…"}`. | Mostre a mensagem. **Nos serviços de OTP a validação é 422**, não o 400 com `errors.fields` das consultas de placa e CPF. |
| 429 | Reenvio antes da espera mínima. Traz `retry_after` no corpo e o header `Retry-After`. **Não é cobrado.** | Mostre o contador "reenviar em Xs". |
| 503 | Indisponível agora. **Não é cobrado.** | Espere o `Retry-After` e repita com o **mesmo** número. Se voltar 429, espere o `retry_after`. |
| 404 | (no `/verify`) token não encontrado ou de outra conta. | Peça um novo código. |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |

## Armadilhas

- A janela de reenvio abre **antes** de falarmos com a operadora: um 422 de falha de envio já consumiu o cooldown, e repetir na hora devolve 429.
- Tentativas no `/verify`: a última **errada** invalida o código; a última **certa** verifica normalmente.
- A cobrança é por envio: até 160 caracteres (70 com acento ou emoji) é um envio. O `/verify` não é cobrado.
- SMS não entregue é cobrado (as operadoras não reembolsam).
- Guarde o `token` no servidor. Ele é a chave do `/verify`.

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave

./curl.sh enviar 5511999999999
./curl.sh verificar <token> <codigo>

node node.mjs enviar 5511999999999        # Node.js 18+
python3 python.py enviar 5511999999999    # pip install requests
php php.php enviar 5511999999999          # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta do serviço. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro.

## Guias relacionados

- [Melhor API de OTP por SMS e WhatsApp no Brasil (2026)](https://getbyte.co/blog/melhor-api-de-otp-sms-whatsapp)
- [Como implementar 2FA com fallback WhatsApp → SMS](https://getbyte.co/blog/como-implementar-2fa-otp-whatsapp-sms-brasil) (exemplo em [`../otp-fallback-2fa`](../otp-fallback-2fa))
