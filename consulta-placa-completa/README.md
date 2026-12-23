# Consulta de placa completa — exemplos de integração

Cadastro do veículo pela placa com chassi, número do motor e código FIPE: marca, modelo, anos, potência, cilindradas, município e UF de jurisdição. Aceita placa antiga (ABC1234) e Mercosul (ABC1D23).

- **Endpoint:** `POST https://gateway.getbyte.co/api/v1/vehicles/data-complete`
- **Autenticação:** `Authorization: Bearer $GETBYTE_API_KEY`
- **Página da API (preço, campos e perguntas frequentes):** https://getbyte.co/apis/consulta-placa-completa
- **Guia:** https://getbyte.co/blog/melhor-api-de-consulta-de-placa-e-fipe

Cadastro sem a segunda base: [`consulta-placa`](../consulta-placa). Valor FIPE: [`consulta-fipe`](../consulta-fipe). Débitos: [`debitos-veiculares`](../debitos-veiculares).

## Corpo da requisição (JSON)

| campo | tipo | obrigatório | observação |
|---|---|---|---|
| `plate` | string | sim | Placa no padrão antigo ou Mercosul. |

## Exemplo de resposta (dados fictícios)

```json
{
  "data": {
    "placa": "ABC1D23",
    "chassi": "9BD000000T0000000",
    "marca": "Fiat",
    "modelo": "Fastback 1.0 200 Turbo Flex Aut",
    "ano_fabricacao": 2025,
    "ano_modelo": "2026",
    "numero_motor": "000000000000000",
    "potencia": 130,
    "cilindradas": "999",
    "municipio": "SAO JOSE DOS PINHAIS",
    "uf_jurisdicao": "PR",
    "codigo_fipe": "001568-7",
    "base": "completa"
  },
  "consulta_id": "…"
}
```

| campo | o que é |
|---|---|
| `chassi` / `numero_motor` | Identificação do veículo. O número do motor depende do registro e pode vir `null`. |
| `marca` / `modelo` / `codigo_fipe` | Modelo com versão e motorização, e o código FIPE. |
| `ano_fabricacao` / `ano_modelo` | Anos do veículo. |
| `potencia` / `cilindradas` | Dados técnicos do registro. |
| `municipio` / `uf_jurisdicao` | Onde o veículo está registrado. |

## Erros que importam

| HTTP | O que significa | O que fazer |
|---|---|---|
| 200 | Consulta concluída. Resultado em `data`. | Grave o `consulta_id` junto do resultado. |
| 400 | Erro de validação: placa ausente, inválida ou não encontrada na base. Não é cobrado. | Corrija o dado. Não repita igual. |
| 401 | Chave ausente, inválida ou de outro tipo de conta. | Confira `GETBYTE_API_KEY`. |
| 402 | Conta pré-paga sem saldo. | Recarregue no painel. |
| 429 | Limite de requisições ou teto de consultas da conta. | Espere e reduza o ritmo. |
| 503 | `upstream_unavailable`: a fonte não respondeu agora. **Não é cobrado.** | Repita a **mesma** requisição depois do `Retry-After` (em segundos). Não troque o dado. |

## Armadilhas

- O formato é o mesmo da [`consulta-placa`](../consulta-placa) (`/vehicles/data-v2`). Quem já integrou troca o endereço e passa a receber chassi, número do motor e código FIPE com mais frequência.
- `numero_motor` vem `null` em parte dos veículos. Chave com `null` não é erro.
- Não traz proprietário nem restrições (roubo e furto, gravame, Renajud).
- `codigo_fipe` identifica o modelo; o valor de mercado do mês está em [`consulta-fipe`](../consulta-fipe).
- Erro de validação é **400** (não 422) e o corpo é `errors.fields`.
- Cache de 5 dias por placa: repetir no prazo devolve o mesmo resultado e é cobrado igual.

## Rodando os exemplos

```bash
export GETBYTE_API_KEY=sua_chave

./curl.sh
node node.mjs              # Node.js 18+
python3 python.py          # pip install requests
php php.php                # PHP 8 com a extensão curl
```

A chave sai do painel da getByte, na conta do serviço. Ainda não tem conta? Cadastre-se em https://getbyte.co/cadastro.
