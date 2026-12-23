# Quadro societário (QSA) — exemplos de integração

O quadro societário atual da empresa: nome, qualificação, documento mascarado e data de entrada de cada sócio e administrador.

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/cnpj/qsa`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY`
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/quadro-societario

Ficha cadastral da empresa (sem sócios): [`consulta-cnpj`](../consulta-cnpj).

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `cnpj` | string | sim | Com ou sem máscara; é normalizado para só dígitos. |

## Exemplo de resposta (dados fictícios)

```json
{
  "data": {
    "cnpj": "11222333000181",
    "total": 1,
    "socios": [
      {
        "nome": "FULANO EXEMPLO DE TAL",
        "qualificacao": "Sócio-Administrador",
        "tipo_documento": "cpf",
        "documento_mascarado": "***.000.000-**",
        "desde": "2019-10-24"
      }
    ]
  },
  "consulta_id": "…"
}
```

| campo | o que é |
|---|---|
| `socios[].nome` | Nome do sócio ou administrador. |
| `socios[].qualificacao` | Papel na sociedade (`Sócio`, `Sócio-Administrador`, `Diretor`, `Presidente`…). |
| `socios[].documento_mascarado` | CPF do sócio pessoa física, mascarado. Sócio pessoa jurídica sai com o CNPJ. |
| `socios[].desde` | Data de entrada na sociedade (`AAAA-MM-DD`). |
| `total` | Quantos sócios e administradores estão no quadro atual. |

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 200 | Consulta concluída. Resultado em `data`. | Grave o `consulta_id` junto do resultado. |
| 400 | Erro de validação: CNPJ ausente, fora do formato ou com dígito verificador inválido. Não é cobrado. | Corrija o dado. Não repita igual. |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |
| 402 | Conta pré-paga sem saldo. | Recarregue no painel. |
| 404 | `not_found`: CNPJ inexistente. Não é cobrado. | Trate como resposta ("não consta"). |
| 429 | Limite de requisições ou teto de consultas da conta. | Espere e reduza o ritmo. |
| 503 | `upstream_unavailable`: a fonte não respondeu agora. **Não é cobrado.** | Repita a **mesma** requisição depois do `Retry-After` (em segundos). Não troque o dado. |

## Armadilhas

- Só o quadro **atual**. Sócio que já saiu não aparece nesta API.
- O CPF do sócio sai mascarado; o nome sai, e é dado pessoal do lado de quem recebe.
- A [`consulta-cnpj`](../consulta-cnpj) não traz sócios. Esta pasta é a consulta de QSA.
- Cache de 7 dias por CNPJ: repetir no prazo devolve o mesmo resultado e é cobrado igual.
- Datas vêm em AAAA-MM-DD.

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta do serviço. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro.
