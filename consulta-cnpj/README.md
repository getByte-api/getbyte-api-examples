# Consulta CNPJ básico — exemplos de integração

Identidade cadastral de uma empresa na Receita Federal: razão social, situação, porte, natureza jurídica, CNAE, Simples/MEI e endereço.

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/cnpj/basico`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY`
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/consulta-cnpj

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `cnpj` | string | sim | Com ou sem máscara (14 a 18 caracteres); é normalizado para só dígitos. |

## Exemplo de resposta (dados fictícios)

```json
{
  "data": {
    "cnpj": "11222333000181",
    "razao_social": "EMPRESA EXEMPLO LTDA",
    "nome_fantasia": null,
    "situacao": "Ativa",
    "abertura": "2015-10-05",
    "porte": "Microempresa (ME)",
    "natureza_juridica": "Sociedade Empresária Limitada",
    "simples": true,
    "mei": false,
    "atividade_principal": {
      "codigo": "6319400",
      "descricao": "Portais, provedores de conteúdo…"
    },
    "endereco": {
      "municipio": "CURITIBA",
      "uf": "PR",
      "cep": "80000000"
    }
  },
  "consulta_id": "…"
}
```

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 200 | Consulta concluída. Resultado em `data`. | Grave o `consulta_id` junto do resultado. |
| 400 | Erro de validação: CNPJ ausente, fora do formato, com dígito verificador inválido ou não encontrado. Não é cobrado. | Corrija o dado. Não repita igual. |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |
| 402 | Conta pré-paga sem saldo. | Recarregue no painel. |
| 429 | Limite de requisições ou teto de consultas da conta. | Espere e reduza o ritmo. |
| 503 | `upstream_unavailable`: a fonte não respondeu agora. **Não é cobrado.** | Repita a **mesma** requisição depois do `Retry-After` (em segundos). Não troque o dado. |

## Armadilhas

- Os dígitos verificadores são conferidos antes de consultar: CNPJ errado volta 400 na hora, sem gastar.
- A resposta não traz sócios, e-mail nem telefone. Para sócios, veja a API de Quadro Societário em https://getbyte.co/apis/quadro-societario e os exemplos em [`../quadro-societario/`](../quadro-societario/).
- `situacao` é texto já traduzido (`Ativa`, `Baixada`, `Inapta`, `Suspensa`, `Nula`).
- Datas vêm em AAAA-MM-DD e campos sem valor vêm `null`.

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta do serviço. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro.
