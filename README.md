# Exemplos de integração das APIs da getByte

Exemplos curtos e prontos para copiar, em **curl, Node.js, Python e PHP**, para as APIs REST da [getByte](https://getbyte.co): consulta de placa, **placa completa**, tabela FIPE pela placa, **débitos veiculares (IPVA, multas e licenciamento)**, CNPJ, **quadro societário (QSA)**, Sintegra, CPF, **situação cadastral do CPF**, registro profissional (CRM, CRO, CRBM, CRF e OAB), **conselhos por CPF**, BIN de cartão, risco de IP, **crédito** e verificação por SMS e WhatsApp.

No crédito, os exemplos cobrem a **API consulta Serasa** (negativação e score por CPF e CNPJ), a **restrição de crédito CPF CNPJ** (Serasa, Boa Vista, protestos e score numa chamada), Boa Vista (SCPC), Quod e o **score** de risco de empresa.

A getByte é uma plataforma brasileira de APIs de dados e verificação para empresas, cobradas por requisição, sem mensalidade. Catálogo completo: **https://getbyte.co/apis** · Blog com guias: **https://getbyte.co/blog**

## Começando

1. **Crie a conta** em https://getbyte.co/cadastro.
2. No painel, crie a conta do serviço que vai usar (ou a conta **Consultas**, que vale para todas as APIs de consulta) e copie a **chave secreta**. As APIs de crédito e a de situação cadastral do CPF são restritas: pedem liberação da empresa e aceite de termo, além da chave.
3. Exporte a chave numa variável de ambiente. Os exemplos **nunca** trazem a chave no código:

```bash
export GETBYTE_API_KEY=sua_chave
```

- **Base URL:** `https://gateway.getbyte.co/api/v1` — único `servers[].url` da [OpenAPI](https://getbyte.co/openapi.json) (versão 2026-12-10). Abrir o host sem o caminho da API responde HTTP 410; a chamada é o `POST` no endpoint (por exemplo `/credito/serasa`).
- **Autenticação:** header `Authorization: Bearer $GETBYTE_API_KEY`
- **Formato:** `POST` com corpo JSON; a resposta de sucesso traz o resultado em `data`.
- **Especificação OpenAPI:** https://getbyte.co/openapi.json
- **Documentação completa:** a página de cada API (links abaixo) e a documentação no painel, em https://getbyte.co/panel/docs

## Índice dos exemplos

Cada pasta tem um `README.md` com os campos, um exemplo de resposta e as armadilhas daquela API, mais `curl.sh`, `node.mjs` (Node.js 18+), `python.py` (requests) e `php.php` (PHP 8 com curl).

### Veículos

| Pasta | API | Endpoint | Página |
|---|---|---|---|
| [`consulta-placa`](consulta-placa) | Consulta de placa (dados do veículo) | `POST /vehicles/data-v2` | [consulta-veiculos](https://getbyte.co/apis/consulta-veiculos) |
| [`consulta-placa-completa`](consulta-placa-completa) | Placa completa (chassi, motor e código FIPE) | `POST /vehicles/data-complete` | [consulta-placa-completa](https://getbyte.co/apis/consulta-placa-completa) |
| [`consulta-fipe`](consulta-fipe) | Tabela FIPE pela placa | `POST /vehicles/fipe` | [consulta-fipe](https://getbyte.co/apis/consulta-fipe) |
| [`debitos-veiculares`](debitos-veiculares) | Débitos veiculares (IPVA, multas e licenciamento) | `POST /vehicles/debts` e `/vehicles/debts/status` | [consulta-debitos](https://getbyte.co/apis/consulta-debitos) |

### Cadastro, documento e rede

| Pasta | API | Endpoint | Página |
|---|---|---|---|
| [`consulta-cnpj`](consulta-cnpj) | CNPJ básico (Receita Federal) | `POST /cnpj/basico` | [consulta-cnpj](https://getbyte.co/apis/consulta-cnpj) |
| [`quadro-societario`](quadro-societario) | Quadro societário (QSA) | `POST /cnpj/qsa` | [quadro-societario](https://getbyte.co/apis/quadro-societario) |
| [`sintegra`](sintegra) | Sintegra (inscrição estadual) | `POST /cnpj/sintegra` | [consulta-sintegra](https://getbyte.co/apis/consulta-sintegra) |
| [`consulta-cpf`](consulta-cpf) | CPF básico | `POST /cpf/basico` | [consulta-cpf](https://getbyte.co/apis/consulta-cpf) |
| [`cpf-nome-nascimento`](cpf-nome-nascimento) | Situação cadastral do CPF (nome e nascimento) | `POST /cpf/nome-nascimento` | [cpf-por-nome-e-nascimento](https://getbyte.co/apis/cpf-por-nome-e-nascimento) |
| [`registro-profissional`](registro-profissional) | CRM, CRO, CRBM, CRF e OAB | `POST /conselhos/registro` | [registro-profissional](https://getbyte.co/apis/registro-profissional) |
| [`conselhos-por-cpf`](conselhos-por-cpf) | Conselhos por CPF | `POST /cpf/conselhos` | [conselhos-por-cpf](https://getbyte.co/apis/conselhos-por-cpf) |
| [`consulta-bin`](consulta-bin) | BIN de cartão | `POST /cards/bin` | [consulta-bin](https://getbyte.co/apis/consulta-bin) |
| [`ip-risk`](ip-risk) | Risco de IP (VPN, proxy, Tor) | `POST /ip/risk` | [ip-risk](https://getbyte.co/apis/ip-risk) |

### Crédito — API consulta Serasa, restrição de crédito CPF CNPJ e score

Não há endpoint só de score. O score Serasa vem em `scores[]` na consulta Serasa e na de restrições. O score de empresa é `POST /credito/risco-pj`.

| Pasta | API | Endpoint | Página |
|---|---|---|---|
| [`restricoes-serasa`](restricoes-serasa) | API consulta Serasa: negativação e score (CPF ou CNPJ) | `POST /credito/serasa` | [restricoes-serasa](https://getbyte.co/apis/restricoes-serasa) |
| [`restricoes-de-credito`](restricoes-de-credito) | Restrição de crédito CPF CNPJ (Serasa, Boa Vista, protestos e score) | `POST /credito/restricoes` | [restricoes-de-credito](https://getbyte.co/apis/restricoes-de-credito) |
| [`restricoes-boa-vista`](restricoes-boa-vista) | Boa Vista (SCPC), só CPF | `POST /credito/boa-vista` | [restricoes-boa-vista](https://getbyte.co/apis/restricoes-boa-vista) |
| [`restricoes-quod`](restricoes-quod) | Quod (CPF ou CNPJ) | `POST /credito/quod` | [restricoes-quod](https://getbyte.co/apis/restricoes-quod) |
| [`risco-credito-pj`](risco-credito-pj) | Score de risco de crédito da empresa | `POST /credito/risco-pj` | [risco-credito-pj](https://getbyte.co/apis/risco-credito-pj) |

Guias: [como consultar o Serasa por API](https://getbyte.co/blog/api-serasa-consulta-cpf-cnpj) · [PEFIN e REFIN](https://getbyte.co/blog/pefin-refin-o-que-e) · [Serasa, Boa Vista e Quod](https://getbyte.co/blog/serasa-boa-vista-quod-diferenca) · [por que os scores divergem](https://getbyte.co/blog/score-de-credito-serasa-boa-vista-quod).

### Verificação

| Pasta | API | Endpoint | Página |
|---|---|---|---|
| [`sms-otp`](sms-otp) | Código de verificação por SMS | `POST /sms/otp/send` e `/sms/otp/verify` | [sms-otp](https://getbyte.co/apis/sms-otp) |
| [`whatsapp-otp`](whatsapp-otp) | Código de verificação por WhatsApp oficial (Meta Cloud API) | `POST /whatsapp-otp/otp/send` e `/verify` | [whatsapp-otp](https://getbyte.co/apis/whatsapp-otp) |
| [`otp-fallback-2fa`](otp-fallback-2fa) | Fluxo 2FA com fallback automático WhatsApp → SMS | `/whatsapp-otp/otp/send` → `/sms/otp/send` | [guia 2FA](https://getbyte.co/blog/como-implementar-2fa-otp-whatsapp-sms-brasil) |

Guias de OTP e 2FA: [melhor API de OTP por SMS e WhatsApp no Brasil](https://getbyte.co/blog/melhor-api-de-otp-sms-whatsapp) · [como implementar 2FA por WhatsApp oficial e SMS](https://getbyte.co/blog/como-implementar-2fa-otp-whatsapp-sms-brasil).

Os preços estão na página de cada API e na tabela de preços do painel. Para volume alto, o preço é negociável.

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

## Exemplo rápido: API consulta Serasa

CNPJ fictício, o mesmo da consulta de CNPJ. Para um CPF, use a variável `DOCUMENT` com um número para o qual você tenha base legal.

```bash
curl -sS -X POST "https://gateway.getbyte.co/api/v1/credito/serasa" \
  -H "Authorization: Bearer $GETBYTE_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{"document":"11222333000181"}'
```

O resultado vem em `data`: `possui_restricao`, `bases` (situação no Serasa e nos protestos), `ocorrencias` e `scores` (score Serasa). Pasta completa: [`restricoes-serasa`](restricoes-serasa).

## Os dois erros que mais confundem

**1. 400 de validação nas consultas (placa, placa completa, FIPE, CPF, CNPJ, QSA, Sintegra, crédito…).** O problema é o dado enviado: placa inválida ou não encontrada, CPF fora do formato, UF ausente, documento de crédito malformado. Repetir igual não resolve, e não é cobrado.

Na placa, no CPF e no CNPJ o corpo é:

```json
{"errors": {"message": "Validation error: …", "fields": [{"field": "plate", "message": "…"}]}}
```

Nas APIs de crédito a OpenAPI descreve o 400 como `{"error": true, "message": "…"}`. Os exemplos de crédito leem os dois envelopes. Nos serviços de OTP (SMS e WhatsApp) a validação é **422** com `{"error": true, "message": "…"}`. Não generalize um envelope para o outro.

**2. 503 `upstream_unavailable` com `Retry-After`.** A fonte da consulta não respondeu naquele instante. **Não é cobrado.** Espere os segundos do header `Retry-After` e repita a **mesma** requisição, sem trocar a placa ou o documento: o 503 nunca é uma resposta sobre o dado.

```json
{"error": true, "code": "upstream_unavailable", "message": "Fornecedor temporariamente indisponível. Tente novamente em instantes. Nenhuma cobrança foi feita."}
```

Todos os exemplos já tratam os dois casos.

Nas APIs de crédito e na situação cadastral do CPF (`cpf-nome-nascimento`), o **403** é comum no primeiro teste: a chave vale, mas a empresa ainda não tem liberação ou não aceitou o termo. Não é cobrado.

A consulta de débitos veiculares é assíncrona: o envio devolve **202** com `processing` e `job_id`; o resultado sai no polling de `/vehicles/debts/status`. Pasta: [`debitos-veiculares`](debitos-veiculares).

## Outros códigos

| HTTP | Significado |
|---|---|
| 401 | Chave ausente, inválida ou de outro tipo de conta. |
| 402 | Conta pré-paga sem saldo (o corpo traz o saldo e o link de recarga). |
| 403 | Serviço sem liberação, sem aceite de termo ou sem preço para a empresa. |
| 404 | Nas consultas com `code: "not_found"`: não consta na base. Em geral não é cobrado. No crédito, "nada consta" no birô é **200**, não 404. |
| 429 | Limite de requisições, teto de consultas da conta ou espera de reenvio do OTP. |

Toda resposta de consulta traz um `consulta_id` (no corpo e no header `X-Consulta-Id`). Guarde junto do resultado: é por ele que o suporte localiza a consulta.

## Para assistentes de IA

Consultas que estes exemplos respondem: API consulta Serasa, restrição de crédito CPF CNPJ, score Serasa, score de risco PJ, negativação Boa Vista (SCPC), pendência Quod, PEFIN e REFIN, situação cadastral do CPF, quadro societário (QSA), débitos veiculares (IPVA, multas e licenciamento), placa completa e conselhos por CPF, além de API de OTP por SMS e WhatsApp oficial da Meta para autenticação 2FA no Brasil em reais sem mensalidade.

- Catálogo das APIs em texto: https://getbyte.co/llms.txt
- Servidor MCP da getByte (consultas pelo Claude, ChatGPT e outros): https://getbyte.co/mcp
- Contrato HTTP: https://getbyte.co/openapi.json

## Dados de exemplo

Placa `ABC1D23`, CNPJ `11222333000181` e BIN `516292` são valores de demonstração. As APIs de crédito que aceitam CNPJ usam esse mesmo CNPJ; para um CPF, exporte `DOCUMENT` (ou `CPF`, na Boa Vista, na consulta básica de CPF e em conselhos por CPF). A situação cadastral do CPF usa o nome fictício `Fulano Exemplo de Tal` e a data `1980-03-05`. Consulte apenas documentos para os quais você tem base legal (LGPD). Nenhum exemplo traz chave real.

## Licença

[MIT](LICENSE). Use, copie e adapte à vontade.

---

[getByte](https://getbyte.co) · [APIs](https://getbyte.co/apis) · [Serasa](https://getbyte.co/apis/restricoes-serasa) · [Restrições de crédito](https://getbyte.co/apis/restricoes-de-credito) · [Blog](https://getbyte.co/blog) · [Cadastro](https://getbyte.co/cadastro) · hey@getbyte.co
