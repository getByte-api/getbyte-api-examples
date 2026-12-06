# Sintegra (inscrição estadual) — exemplos de integração

A inscrição estadual da empresa e a situação dela na Sefaz do estado: se está habilitada, desde quando, regime de apuração, Simples/SIMEI e obrigatoriedade de NF-e.

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/cnpj/sintegra`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY`
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/consulta-sintegra

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `cnpj` | string | sim | CNPJ da empresa, com ou sem máscara. |
| `uf` | string | sim | Sigla do estado cujo Sintegra será consultado (ex.: SP). Sem ela a chamada volta 400. |

## Exemplo de resposta (dados fictícios)

```json
{
  "data": {
    "cnpj": "11222333000181",
    "razao_social": "EMPRESA EXEMPLO LTDA",
    "inscricao_estadual": "123456789",
    "situacao_cadastral": "Habilitada",
    "habilitada": true,
    "data_situacao": "2010-01-01",
    "regime_apuracao": "Regime Periódico de Apuração",
    "simples_nacional": {
      "optante": false,
      "situacao": "Situacao nao informada"
    },
    "nfe": {
      "obrigatoria": null,
      "obrigatoria_desde": null,
      "credenciada_desde": null
    },
    "endereco": {
      "municipio": "SAO PAULO",
      "uf": "SP",
      "codigo_ibge": "3550308"
    }
  },
  "consulta_id": "…"
}
```

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 200 | Consulta concluída. Resultado em `data`. | Grave o `consulta_id` junto do resultado. |
| 400 | Erro de validação: CNPJ ou UF ausente ou inválido. Não é cobrado. | Corrija o dado. Não repita igual. |
| 404 | `not_found`: a empresa não tem inscrição estadual nesse estado (comum em empresa só de serviço). Não é cobrado. | Trate como resposta ("não consta"). |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |
| 402 | Conta pré-paga sem saldo. | Recarregue no painel. |
| 429 | Limite de requisições ou teto de consultas da conta. | Espere e reduza o ritmo. |
| 503 | `upstream_unavailable`: a fonte não respondeu agora. **Não é cobrado.** | Repita a **mesma** requisição depois do `Retry-After` (em segundos). Não troque o dado. |

## Armadilhas

- A UF é obrigatória: a inscrição estadual existe por estado.
- Empresa só de serviço não tem inscrição estadual: a resposta é 404 `not_found`, e isso é a resposta certa.
- Alguns estados demoram na primeira consulta de um CNPJ novo. Use timeout de pelo menos 60 segundos.
- Use `habilitada` (booleano) para decidir; `situacao_cadastral` é texto padronizado e o texto original do estado vem em `situacao_original`.

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta do serviço. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro.
