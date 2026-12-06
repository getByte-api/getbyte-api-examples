# Consulta CPF básico — exemplos de integração

Dados cadastrais básicos de um CPF: nome, data de nascimento e idade.

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/cpf/basico`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY`
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/consulta-cpf

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `cpf` | string | sim | Com ou sem pontuação (11 a 14 caracteres); é normalizado para só dígitos. |

## Exemplo de resposta (dados fictícios)

```json
{
  "data": {
    "cpf": "00000000000",
    "nome": "FULANO DE TAL",
    "data_nascimento": "12/04/1985",
    "idade": "41 anos",
    "base": "cpf-basico"
  },
  "consulta_id": "…"
}
```

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 200 | Consulta concluída. Resultado em `data`. | Grave o `consulta_id` junto do resultado. |
| 400 | Erro de validação: CPF ausente, fora do formato ou não encontrado na base. Não é cobrado. | Corrija o dado. Não repita igual. |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |
| 402 | Conta pré-paga sem saldo. | Recarregue no painel. |
| 429 | Limite de requisições ou teto de consultas da conta. | Espere e reduza o ritmo. |
| 503 | `upstream_unavailable`: a fonte não respondeu agora. **Não é cobrado.** | Repita a **mesma** requisição depois do `Retry-After` (em segundos). Não troque o dado. |

## Armadilhas

- Os dígitos verificadores **não** são conferidos antes da consulta: valide o DV do seu lado antes de gastar.
- `data_nascimento` é texto dd/mm/aaaa e `idade` é texto com a unidade ("41 anos").
- Não traz nome da mãe. Essa é outra API (veja https://getbyte.co/apis).
- CPF é dado pessoal: use só com base legal (LGPD) e não grave a resposta em log.

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave # e também: export CPF=<cpf_do_titular>

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta do serviço. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro.
