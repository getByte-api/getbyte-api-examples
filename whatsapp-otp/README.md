# WhatsApp OTP — exemplos de integração

Envia um código de verificação pelo **canal oficial do WhatsApp** e confere o que o usuário digitou. Mesmo contrato do SMS OTP: um endpoint manda, o outro valida.

- **Enviar:** `POST https://gateway.getbyte.co/api/v1/whatsapp-otp/otp/send`
- **Verificar:** `POST https://gateway.getbyte.co/api/v1/whatsapp-otp/otp/verify`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY` (chave de uma conta de WhatsApp OTP)
- **Página da API (preço, configuração e perguntas frequentes):** https://getbyte.co/apis/whatsapp-otp

## `POST /whatsapp-otp/otp/send`

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `number` | string | sim | Internacional: `5511999999999` (espaços, `+` e traços são removidos). |
| `locale` | string | não | Escolhe o idioma entre os modelos de mensagem aprovados na conta. Sem ele, o idioma padrão da conta. |
| `cooldown_seconds` | number | não | Só **aumenta** a espera de reenvio da conta. Máx. 900. |

```json
{
  "error": false,
  "message": "OTP enviado com sucesso.",
  "data": {
    "token": "a3f8c2d1e4b7…(64 caracteres)",
    "expires_at": "2026-08-04T11:30:00-03:00",
    "resend_after": 60
  }
}
```

## `POST /whatsapp-otp/otp/verify`

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `token` | string | sim | Exatamente 64 caracteres, o devolvido pelo `/send`. |
| `code` | string | sim | O código que o usuário recebeu. |

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 422 | Validação ou configuração da conta: número inválido, credenciais do WhatsApp não configuradas, modelo de mensagem não aprovado no idioma pedido, código errado. Corpo `{"error":true,"message":"…"}`. | Mostre a mensagem: ela diz o que corrigir. **Nos serviços de OTP a validação é 422**, não o 400 com `errors.fields` das consultas de placa e CPF. |
| 429 | Reenvio antes da espera mínima (`retry_after` no corpo e header `Retry-After`). **Não é cobrado.** | Espere o tempo indicado. |
| 503 | Indisponível agora. **Não é cobrado.** | Espere o `Retry-After` e repita com o **mesmo** número. |
| 404 | (no `/verify`) token não encontrado. | Peça um novo código. |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |

## Armadilhas

- O texto da mensagem é o do modelo aprovado no WhatsApp e não é editável por API. O `locale` escolhe o idioma, não o texto.
- Com o número próprio, as mensagens são cobradas pelo WhatsApp na sua conta Business, à parte da nossa tarifa por envio.
- Existe também o **modo link** (`/whatsapp-otp/link/send` e `/whatsapp-otp/link/status`): a pessoa autoriza com um toque, sem digitar código. Veja a página da API.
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
