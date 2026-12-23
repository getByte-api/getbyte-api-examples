# Situação cadastral do CPF (nome e nascimento) — exemplos de integração

Esta é a opção da getByte para consultar a **situação cadastral do CPF** na Receita Federal. O nome e a data de nascimento entram e voltam o CPF, o nome da mãe, `situacao_cadastral` (por exemplo `REGULAR`) e `indicio_obito`. A chamada **não recebe o CPF**. Acesso liberado empresa por empresa, com termo de finalidade.

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/cpf/nome-nascimento`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY` (conta **Consultas**, com esta API liberada)
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/cpf-por-nome-e-nascimento

Consulta básica por CPF (nome, nascimento e idade, **sem** situação cadastral): [`consulta-cpf`](../consulta-cpf).

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `nome` | string | sim | Nome e sobrenome, com ou sem acento. Nome de uma palavra só volta 400. |
| `data_nascimento` | string | sim | `AAAA-MM-DD` ou `DD/MM/AAAA`. |
| `nome_mae` | string | não | Nome completo da mãe. Estreita a busca quando há homônimos. |

## Exemplo de resposta (dados fictícios)

```json
{
  "data": {
    "total": 1,
    "pessoas": [
      {
        "cpf": "00000000000",
        "nome": "FULANO EXEMPLO DE TAL",
        "data_nascimento": "1980-03-05",
        "nome_mae": "BELTRANA EXEMPLO DE TAL",
        "situacao_cadastral": "REGULAR",
        "indicio_obito": false
      }
    ]
  },
  "consulta_id": "…"
}
```

| campo | o que é |
|---|---|
| `total` | Quantas pessoas a busca devolveu. Até 5 quando há homônimos nascidos no mesmo dia. |
| `pessoas[]` | Cada pessoa: `cpf`, `nome`, `data_nascimento`, `nome_mae` (quando a base tem), `situacao_cadastral` e `indicio_obito`. |
| `situacao_cadastral` | Situação do CPF na Receita, por exemplo `REGULAR`. |
| `indicio_obito` | Indício de óbito (`true` / `false`). |

## Homônimos (`total > 1`)

Quando mais de uma pessoa tem o mesmo nome e a mesma data de nascimento, `total` vem maior que 1 e `pessoas[]` traz até 5 registros. Não escolha o primeiro item no automático.

1. Se você tem o nome da mãe, reenvie a consulta com `nome_mae`. Isso estreita a busca.
2. Se ainda houver mais de um, mostre a lista para conferência humana (CPF, nome da mãe, situação) em vez de gravar um CPF só.
3. `nome_mae` nulo num dos itens não prova que aquela pessoa é a certa: a base pode não ter o nome da mãe.

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 200 | Consulta concluída. Resultado em `data`. | Grave o `consulta_id` junto do resultado. Trate `total > 1` como lista, não como um único CPF. |
| 400 | Erro de validação: nome incompleto, data inválida ou campo ausente. Não é cobrado. | Corrija o dado. Não repita igual. |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |
| 402 | Conta pré-paga sem saldo. | Recarregue no painel. |
| 403 | Sem liberação da empresa ou sem aceite do termo de finalidade. Não é cobrado. | Peça a liberação no painel (Consultas → Serviços) ou em hey@getbyte.co. Não repita igual. |
| 404 | Nenhuma pessoa com aquele nome e data. Não é cobrado. | Trate como resposta ("não consta"). |
| 429 | Limite de requisições ou teto de consultas da conta. | Espere e reduza o ritmo. |
| 503 | `upstream_unavailable`: a fonte não respondeu agora. **Não é cobrado.** | Repita a **mesma** requisição depois do `Retry-After` (em segundos). Não troque o dado. |

O **403** é o erro comum no primeiro teste: a chave vale, mas a empresa ainda não tem liberação ou não aceitou o termo. Sem a liberação a chamada responde 403.

## Armadilhas

- A chamada pede `nome` e `data_nascimento`. Não envie CPF neste endpoint.
- Esta é a API da getByte para situação cadastral do CPF. A [`consulta-cpf`](../consulta-cpf) recebe o CPF e devolve nome, nascimento e idade, sem `situacao_cadastral`.
- Não traz endereço, telefone nem parentes, e não emite comprovante com código de controle nem PDF da Receita.
- Cache de 7 dias por nome e data: repetir no prazo devolve o mesmo resultado e é cobrado igual.
- Nome, nascimento, CPF e nome da mãe são dados pessoais: use só com base legal e com a finalidade do termo (LGPD). Marketing e prospecção não são permitidos. Não grave a resposta em log.

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave
# opcional, para estreitar homônimos:
# export NOME_MAE="Beltrana Exemplo de Tal"

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

Os exemplos usam o nome fictício `Fulano Exemplo de Tal` e a data `1980-03-05`. A chave sai do painel da getByte, na conta do serviço. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro. Esta API só responde depois da liberação da empresa e do aceite do termo.
