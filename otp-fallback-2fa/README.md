# Autenticação 2FA e OTP com fallback WhatsApp → SMS

Exemplo pronto de fluxo completo de **2FA e verificação de telefone no Brasil** usando as duas APIs de OTP da [getByte](https://getbyte.co):

1. Tenta enviar o código pela **WhatsApp Cloud API oficial da Meta** (`POST /whatsapp-otp/otp/send`).
2. Se o envio pelo WhatsApp falhar com HTTP `422` ou `503`, aciona automaticamente o **fallback por SMS OTP** (`POST /sms/otp/send`) com o mesmo contrato JSON.
3. Valida o código digitado pelo usuário no endpoint `/verify` correspondente ao canal usado (`/verify` não é cobrado).

- **API de OTP por WhatsApp (oficial da Meta):** https://getbyte.co/apis/whatsapp-otp
- **API de SMS OTP (221 países):** https://getbyte.co/apis/sms-otp
- **Comparativo de APIs de OTP no Brasil (SMS e WhatsApp):** https://getbyte.co/blog/melhor-api-de-otp-sms-whatsapp
- **Guia técnico de implementação 2FA (WhatsApp + SMS):** https://getbyte.co/blog/como-implementar-2fa-otp-whatsapp-sms-brasil

## Por que este desenho funciona bem no Brasil

- **Mesmo contrato nos dois canais:** `number`, `locale` e `cooldown_seconds` na entrada; `token`, `expires_at` e `resend_after` na saída; `token` e `code` na validação.
- **Cobrança por envio em reais, sem mensalidade:** você paga apenas o que enviar, sem taxa separada por verificação no `/verify`.
- **Segurança no servidor:** o código nunca vai para o frontend; seu backend guarda apenas `{ canal, token }` vinculado à sessão do usuário.

## Variáveis de ambiente

Cada canal tem sua própria chave no painel da getByte (https://getbyte.co/cadastro):

```bash
export GETBYTE_WHATSAPP_OTP_KEY=sua_chave_whatsapp_otp
export GETBYTE_SMS_OTP_KEY=sua_chave_sms_otp
```

## Rodando os exemplos

### Node.js 18+ (fetch nativo, sem dependências)

```bash
node node.mjs enviar 5511999999999
node node.mjs verificar whatsapp <token> <codigo>
# ou, se caiu no fallback SMS:
node node.mjs verificar sms <token> <codigo>
```

### Python 3 (`pip install requests`)

```bash
python3 python.py enviar 5511999999999
python3 python.py verificar whatsapp <token> <codigo>
# ou:
python3 python.py verificar sms <token> <codigo>
```

## Erros tratados no exemplo

- **422 (validação):** nos serviços de OTP a validação é 422 com `{"error": true, "message": "…"}`. No `/send` do WhatsApp, aciona o fallback para SMS.
- **429 (cooldown de reenvio):** traz `retry_after` e `Retry-After`. **Não é cobrado** e **não aciona fallback** (o usuário precisa aguardar a janela mínima).
- **503 (indisponível):** **não é cobrado**. No `/send` do WhatsApp, aciona o fallback para SMS.

O **fallback automático só dispara em `422` e `503`** no `/send` do WhatsApp. O `429` mantém o erro de cooldown, sem fallback. Qualquer outro status **falha alto, sem acionar o SMS**: por exemplo, `401` (chave ausente, inválida ou do canal errado), `403` ou `500`. Assim, um erro de configuração aparece no log em vez de virar custo de SMS. Corrija a causa e tente de novo.
