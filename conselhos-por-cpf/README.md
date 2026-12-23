# Conselhos de classe por CPF — exemplos de integração

Um CPF entra e voltam os registros da pessoa em conselhos de classe, em qualquer estado, com a situação de cada um e se algum está ativo hoje.

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/cpf/conselhos`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY`
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/conselhos-por-cpf

Conferência pelo número do registro, no conselho na hora (CRM, CRO, CRBM, CRF e OAB): [`registro-profissional`](../registro-profissional).

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `cpf` | string | sim | Com ou sem pontuação. Os dígitos verificadores são conferidos. |

## Exemplo de resposta (dados fictícios)

```json
{
  "data": {
    "cpf": "00000000000",
    "possui_registro": true,
    "possui_registro_ativo": true,
    "total_registros": 2,
    "total_ativos": 1,
    "registros": [
      {
        "conselho": "CFM",
        "uf": "DF",
        "numero": "1111",
        "categoria": "MEDICO(A)",
        "situacao": "ATIVO",
        "ativo": true,
        "inscricao_em": "2003-08-20",
        "atualizado_em": "2026-03-17"
      },
      {
        "conselho": "OAB",
        "uf": "PR",
        "numero": "00000",
        "categoria": "ADVOGADO",
        "situacao": "CANCELADO",
        "ativo": false,
        "inscricao_em": "2010-04-12",
        "atualizado_em": "2026-03-17"
      }
    ]
  },
  "consulta_id": "…"
}
```

| campo | o que é |
|---|---|
| `possui_registro_ativo` | `true` quando algum registro está ativo hoje. Use este campo para decidir. |
| `registros[]` | Conselho, UF, número, categoria, situação e datas de cada registro. |
| `total_registros` / `total_ativos` | Quantos registros a pessoa tem e quantos estão ativos. |
| `possui_registro` | `false` quando o CPF não tem registro em conselho. A consulta é cobrada. |

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 200 | Consulta concluída. Resultado em `data`. | Grave o `consulta_id` junto do resultado. CPF sem registro também é 200, com `possui_registro: false`. |
| 400 | Erro de validação: CPF ausente, fora do formato ou com dígito verificador inválido. Não é cobrado. | Corrija o dado. Não repita igual. |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |
| 402 | Conta pré-paga sem saldo. | Recarregue no painel. |
| 429 | Limite de requisições ou teto de consultas da conta. | Espere e reduza o ritmo. |
| 503 | `upstream_unavailable`: a fonte não respondeu agora. **Não é cobrado.** | Repita a **mesma** requisição depois do `Retry-After` (em segundos). Não troque o dado. |

## Armadilhas

- A busca é por CPF. Não recebe o número do registro nem o nome.
- É uma base atualizada periodicamente, não o conselho ao vivo: cada registro traz `atualizado_em`. Para conferir um registro pelo número na hora, use [`registro-profissional`](../registro-profissional).
- Use `possui_registro_ativo` (e `registros[].ativo`) para decidir; `situacao` é o texto publicado.
- CPF sem registro volta 200 e é cobrado. CPF com dígito inválido é recusado antes e não é cobrado.
- Cache de 24 horas por CPF: repetir no prazo devolve o mesmo resultado e é cobrado igual.
- CPF é dado pessoal: use só com base legal (LGPD) e não grave a resposta em log.

## Validar o CPF antes de consultar

A API confere o dígito verificador e responde 400 para CPF com DV errado ou com todos os dígitos iguais. Os exemplos em Python, Node.js e PHP já fazem a checagem e param sem chamar o gateway. O `curl.sh` só lembra de validar o DV antes.

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave # e também: export CPF=<cpf_do_titular>

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta do serviço. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro.
