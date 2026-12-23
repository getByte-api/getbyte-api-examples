# Registro profissional (CRM, CRO, CRBM, CRF e OAB) — exemplos de integração

O registro de um profissional no conselho de classe — CRM (medicina), CRO (odontologia), CRBM (biomedicina), CRF (farmácia) e OAB (advocacia): nome, situação e especialidades.

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/conselhos/registro`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY`
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/registro-profissional

Para saber em quais conselhos uma pessoa tem registro a partir do CPF: [`../conselhos-por-cpf/`](../conselhos-por-cpf/).

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `council` | string | sim | Conselho: `crm`, `cro`, `crbm`, `crf` ou `oab`. |
| `number` | string | sim | Número do registro. |
| `uf` | string | sim | Estado do conselho regional (ex.: PR). Na OAB, a seccional. |
| `city` | string | só no CRF | Cidade do registro. Obrigatória no CRF; ignorada nos outros conselhos. |

## Exemplo de resposta (dados fictícios)

```json
{
  "data": {
    "conselho": "CRM",
    "numero": "12345",
    "uf": "PR",
    "nome": "JOAO EXEMPLO",
    "situacao": "ATIVO",
    "ativo": true,
    "categoria": "MEDICO",
    "tipo_inscricao": "PRINCIPAL",
    "especialidades": [
      "DERMATOLOGIA - RQE N 00000"
    ]
  },
  "consulta_id": "…"
}
```

Na OAB a consulta devolve também a seccional em `organizacao`.

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 200 | Consulta concluída. Resultado em `data`. | Grave o `consulta_id` junto do resultado. |
| 400 | Erro de validação: conselho, número ou UF ausente ou inválido. Não é cobrado. | Corrija o dado. Não repita igual. |
| 404 | `not_found`: registro inexistente (no CRF, também cidade errada). Não é cobrado. | Trate como resposta ("não consta"). |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |
| 402 | Conta pré-paga sem saldo. | Recarregue no painel. |
| 429 | Limite de requisições ou teto de consultas da conta. | Espere e reduza o ritmo. |
| 503 | `upstream_unavailable`: a fonte não respondeu agora. **Não é cobrado.** | Repita a **mesma** requisição depois do `Retry-After` (em segundos). Não troque o dado. |

## Armadilhas

- O conselho responde devagar: de 20 a 30 segundos. Configure o timeout em 55 segundos ou mais.
- `council` aceita `crm`, `cro`, `crbm`, `crf` e `oab`.
- No CRF, `city` é obrigatória, e com a cidade errada a resposta é 404, igual a registro inexistente.
- Use `ativo` (booleano) para decidir; `situacao` é o texto do conselho.
- Esta API recebe o número do registro. Para listar os conselhos de um CPF, use [`../conselhos-por-cpf/`](../conselhos-por-cpf/).

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta do serviço. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro.
