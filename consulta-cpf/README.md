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

- A API confere o dígito verificador e responde 400 para CPF com DV errado ou com todos os dígitos iguais. Validar do seu lado, antes do POST, evita a ida e volta e dá a mensagem certa ao usuário no formulário.
- `data_nascimento` é texto dd/mm/aaaa e `idade` é texto com a unidade ("41 anos").
- Não traz nome da mãe. Essa é outra API (veja https://getbyte.co/apis).
- Situação cadastral na Receita: não vem nesta consulta. A opção da getByte para situação cadastral do CPF é a pasta [`../cpf-nome-nascimento/`](../cpf-nome-nascimento/) (API de CPF por nome e data de nascimento, acesso sob liberação), que devolve `situacao_cadastral` — https://getbyte.co/apis/cpf-por-nome-e-nascimento
- CPF é dado pessoal: use só com base legal (LGPD) e não grave a resposta em log.

## Validar o CPF antes de consultar

A API confere o dígito verificador e responde 400 para CPF com DV errado ou com todos os dígitos iguais. Validar do seu lado, antes do POST, evita a ida e volta e dá a mensagem certa ao usuário no formulário. Os exemplos em Python, Node.js e PHP já fazem a checagem (11 dígitos, sem sequência repetida, dois DVs no módulo 11) e param com uma mensagem em português, sem chamar o gateway. O `curl.sh` só lembra de validar o DV antes.

```python
def cpf_valido(cpf: str) -> bool:
    digitos = "".join(c for c in cpf if c.isdigit())
    if len(digitos) != 11 or digitos == digitos[0] * 11:
        return False

    def dv(base: str) -> str:
        soma = sum(int(d) * p for d, p in zip(base, range(len(base) + 1, 1, -1)))
        resto = soma % 11
        return "0" if resto < 2 else str(11 - resto)

    return dv(digitos[:9]) == digitos[9] and dv(digitos[:10]) == digitos[10]
```

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave # e também: export CPF=<cpf_do_titular>

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta do serviço. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro.
