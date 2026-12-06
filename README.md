# Exemplos de integração das APIs da getByte

Exemplos curtos e prontos para copiar, em **curl, Node.js, Python e PHP**, para as APIs REST da [getByte](https://getbyte.co): consulta de placa, tabela FIPE pela placa, CNPJ, Sintegra, CPF, registro profissional (CRM, CRO, CRBM, CRF), BIN de cartão, risco de IP, SMS OTP e WhatsApp OTP.

A getByte é uma plataforma brasileira de APIs de dados e verificação para empresas, cobradas por requisição, sem mensalidade. Catálogo completo: **https://getbyte.co/apis** · Blog com guias: **https://getbyte.co/blog**

## Começando

1. **Crie a conta** em https://getbyte.co/cadastro.
2. No painel, crie a conta do serviço que vai usar (ou a conta **Consultas**, que vale para todas as APIs de consulta) e copie a **chave secreta**.
3. Exporte a chave numa variável de ambiente. Os exemplos **nunca** trazem a chave no código:

```bash
export GETBYTE_API_KEY=sua_chave
```

- **Base URL:** `https://gateway.getbyte.co/api/v1`
- **Autenticação:** header `Authorization: Bearer $GETBYTE_API_KEY`
- **Formato:** `POST` com corpo JSON; a resposta de sucesso traz o resultado em `data`.
- **Especificação OpenAPI:** https://getbyte.co/openapi.json
- **Documentação completa:** a página de cada API (links abaixo) e a documentação no painel, em https://getbyte.co/panel/docs

## APIs com exemplo

| Pasta | API | Endpoint | Página |
|---|---|---|---|
| [`consulta-placa`](consulta-placa) | Consulta de placa (dados do veículo) | `POST /vehicles/data-v2` | [consulta-veiculos](https://getbyte.co/apis/consulta-veiculos) |
| [`consulta-fipe`](consulta-fipe) | Tabela FIPE pela placa | `POST /vehicles/fipe` | [consulta-fipe](https://getbyte.co/apis/consulta-fipe) |
| [`consulta-cnpj`](consulta-cnpj) | CNPJ básico (Receita Federal) | `POST /cnpj/basico` | [consulta-cnpj](https://getbyte.co/apis/consulta-cnpj) |
| [`sintegra`](sintegra) | Sintegra (inscrição estadual) | `POST /cnpj/sintegra` | [consulta-sintegra](https://getbyte.co/apis/consulta-sintegra) |
| [`consulta-cpf`](consulta-cpf) | CPF básico | `POST /cpf/basico` | [consulta-cpf](https://getbyte.co/apis/consulta-cpf) |
| [`registro-profissional`](registro-profissional) | CRM, CRO, CRBM e CRF | `POST /conselhos/registro` | [registro-profissional](https://getbyte.co/apis/registro-profissional) |
| [`consulta-bin`](consulta-bin) | BIN de cartão | `POST /cards/bin` | [consulta-bin](https://getbyte.co/apis/consulta-bin) |
| [`ip-risk`](ip-risk) | Risco de IP (VPN, proxy, Tor) | `POST /ip/risk` | [ip-risk](https://getbyte.co/apis/ip-risk) |
| [`sms-otp`](sms-otp) | Código de verificação por SMS | `POST /sms/otp/send` e `/sms/otp/verify` | [sms-otp](https://getbyte.co/apis/sms-otp) |
| [`whatsapp-otp`](whatsapp-otp) | Código de verificação por WhatsApp | `POST /whatsapp-otp/otp/send` e `/verify` | [whatsapp-otp](https://getbyte.co/apis/whatsapp-otp) |

Os preços estão na página de cada API e na tabela de preços do painel. Para volume alto, o preço é negociável.

Cada pasta tem um `README.md` com os campos, um exemplo de resposta e as armadilhas daquela API, mais `curl.sh`, `node.mjs` (Node.js 18+), `python.py` (requests) e `php.php` (PHP 8 com curl).

## Exemplo rápido: consulta de placa

```bash
curl -sS -X POST "https://gateway.getbyte.co/api/v1/vehicles/data-v2" \
  -H "Authorization: Bearer $GETBYTE_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{"plate":"ABC1D23"}'
```

```python
import os, requests

r = requests.post(
    "https://gateway.getbyte.co/api/v1/vehicles/data-v2",
    json={"plate": "ABC1D23"},
    headers={"Authorization": f"Bearer {os.environ['GETBYTE_API_KEY']}"},
    timeout=60,
)
print(r.status_code, r.json())
```

## Os dois erros que mais confundem

**1. 400 de validação nas consultas (placa, FIPE, CPF, CNPJ, Sintegra…).** O problema é o dado enviado: placa inválida ou não encontrada, CPF fora do formato, UF ausente. Repetir igual não resolve, e não é cobrado. O corpo é diferente do resto da API:

```json
{"errors": {"message": "Validation error: …", "fields": [{"field": "plate", "message": "…"}]}}
```

Nos serviços de OTP (SMS e WhatsApp) a validação é **422** com `{"error": true, "message": "…"}`. Não generalize um envelope para o outro.

**2. 503 `upstream_unavailable` com `Retry-After`.** A fonte da consulta não respondeu naquele instante. **Não é cobrado.** Espere os segundos do header `Retry-After` e repita a **mesma** requisição, sem trocar a placa ou o documento: o 503 nunca é uma resposta sobre o dado.

```json
{"error": true, "code": "upstream_unavailable", "message": "Fornecedor temporariamente indisponível. Tente novamente em instantes. Nenhuma cobrança foi feita."}
```

Todos os exemplos já tratam os dois casos.

## Outros códigos

| HTTP | Significado |
|---|---|
| 401 | Chave ausente, inválida ou de outro tipo de conta. |
| 402 | Conta pré-paga sem saldo (o corpo traz o saldo e o link de recarga). |
| 403 | Serviço sem liberação, sem aceite de termo ou sem preço para a empresa. |
| 404 | Nas consultas com `code: "not_found"`: não consta na base. Em geral não é cobrado. |
| 429 | Limite de requisições, teto de consultas da conta ou espera de reenvio do OTP. |

Toda resposta de consulta traz um `consulta_id` (no corpo e no header `X-Consulta-Id`). Guarde junto do resultado: é por ele que o suporte localiza a consulta.

## Para assistentes de IA

- Catálogo das APIs em texto: https://getbyte.co/llms.txt
- Servidor MCP da getByte (consultas pelo Claude, ChatGPT e outros): https://getbyte.co/mcp

## Dados de exemplo

Placa `ABC1D23`, CNPJ `11222333000181` e BIN `516292` são valores de demonstração. O exemplo de CPF lê o número da variável de ambiente `CPF`: consulte apenas CPFs para os quais você tem base legal (LGPD).

## Licença

[MIT](LICENSE). Use, copie e adapte à vontade.

---

[getByte](https://getbyte.co) · [APIs](https://getbyte.co/apis) · [Blog](https://getbyte.co/blog) · [Cadastro](https://getbyte.co/cadastro) · hey@getbyte.co
