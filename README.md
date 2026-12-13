# Painel de Vendas

O Painel de Vendas reúne em um só lugar as compras que chegam pelo WooCommerce ou pela API. Depois de entrar, dá para abrir uma compra, conferir o histórico de um cliente e ver quanto foi vendido em um período.

## Como a compra chega ao painel

```mermaid
flowchart LR
    Loja["Loja WooCommerce"] -->|Webhook de pedido| Laravel["Laravel"]
    Origem["Outra origem de compras"] -->|API de registro| Laravel
    Laravel -->|Grava e consulta| Banco[("PostgreSQL")]
    Painel["Painel em React"] -->|Consulta vendas após o login| Laravel
```

O Laravel confere a assinatura do webhook ou o token da API antes de gravar a compra. Quando você abre o painel, o React consulta os dados pelo Laravel.

## O que você precisa para rodar

Instale PHP 8.5 com `pdo_pgsql` e `bcmath`, Composer 2, Node.js 24 com npm e PostgreSQL. Para conhecer as telas, dá para começar com as compras de exemplo. A loja WordPress entra no teste do envio automático. O recebimento do webhook também pode ser testado pelo Postman.

| Área | Versões usadas na validação |
|---|---|
| Ambiente | Windows, PHP 8.5.13, Composer 2.11.3, Node.js 24.19.0 e npm 11.17.0 |
| Backend e banco | Laravel 13.46.0, PostgreSQL 18.6 e PHPUnit 12.5.48 |
| Frontend | React 19.3.1, TypeScript 5.9.3, Vite 8.4.2, Bootstrap 5.3.9 e Chart.js 4.6.3 |
| Loja de demonstração | WordPress 7.2, WooCommerce 11.3.1, Brazilian Market on WooCommerce 4.0.2 e MariaDB 12.3.3 |

## Rodar o projeto

### Criar o banco

Se usa o DBeaver, abra uma conexão administrativa com o PostgreSQL e crie o banco `painel_vendas`. Use um usuário que possa criar tabelas no esquema `public`. Se preferir o terminal, conecte-se ao banco `postgres` como administrador pelo `psql` e rode o bloco abaixo. O comando `\password` pede a senha no terminal.

```sql
CREATE ROLE painel_vendas_app LOGIN;
\password painel_vendas_app
CREATE DATABASE painel_vendas OWNER painel_vendas_app;
REVOKE CONNECT ON DATABASE painel_vendas FROM PUBLIC;
```

### Configurar o projeto

Abra o PowerShell na pasta do projeto, instale as dependências e copie o arquivo de exemplo.

```powershell
composer install
npm ci
Copy-Item .env.example .env
```

No `.env`, coloque o endereço e a porta do seu PostgreSQL em `DB_HOST` e `DB_PORT`. Preencha `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD` com os dados do banco. Para rodar na porta padrão do projeto, deixe `APP_URL=http://127.0.0.1:8000`.

```shell
php artisan key:generate
php artisan migrate

# Rode se quiser começar com algumas compras fictícias
php artisan db:seed
```

### Abrir o painel

Com o PostgreSQL ligado, rode `npm run watch`. Esse comando sobe o Laravel e o Vite juntos. Use **Ctrl + C** no terminal quando quiser parar os dois. [Abrir o Painel de Vendas](http://127.0.0.1:8000/entrar)

Se quiser usar o frontend compilado, pare o `watch` e rode os comandos abaixo. A primeira linha remove o marcador do Vite caso o Windows tenha deixado esse arquivo após encerrar o servidor.

```powershell
if (Test-Path public/hot) { Remove-Item -LiteralPath public/hot }
npm run build
php artisan serve
```

## Entrar no painel

Com `APP_ENV=local`, o `php artisan migrate` já cria a conta de exemplo. O e-mail e a senha aparecem na tela de entrada. Se preferir usar só uma conta sua, defina `DEMONSTRACAO_LOGIN=false` antes de rodar as migrations.

Para criar uma conta pelo terminal, rode o comando abaixo.

```shell
php artisan usuarios:criar operador@example.test
```

Informe o nome e escolha a senha no terminal. A senha fica oculta durante a digitação e é salva como hash.

Para redefinir a senha de uma conta existente, use `php artisan usuarios:criar operador@example.test --redefinir-senha` com o e-mail cadastrado.

## Registrar uma compra pela API

Defina `COMPRAS_TOKEN` no `.env`. Ao enviar um `POST /api/compras/registrar`, passe esse mesmo valor em `Authorization: Bearer <token>` e use `Content-Type: application/json`. O exemplo abaixo registra dois cadernos com R$ 5,00 de desconto.

```json
{
    "codigo_referencia": "LOJA-001",
    "data_compra": "2026-12-09T13:00:00-03:00",
    "valor_total": "45.00",
    "desconto": "5.00",
    "observacoes": "Entrega de demonstração.",
    "cliente": {
        "nome": "Cliente Exemplo",
        "email": "comprador@example.test",
        "cpf": "123.456.789-09"
    },
    "produtos": [
        {"nome": "Caderno", "quantidade": 2, "valor_unitario": "25.00"}
    ]
}
```

A primeira vez que você envia a compra, a API responde `201` com `situacao: registrada`. Envie o mesmo exemplo de novo para conferir o `200` com `situacao: duplicada`. Se o token estiver errado, a resposta é `401`. Se algum campo estiver inválido, a resposta é `422`.

Preencha `valor_total` com o valor final do pedido, já com o desconto aplicado. O total de cada item é calculado multiplicando a quantidade pelo valor unitário.

O último recebimento aceito atualiza o cadastro associado ao CPF. Nome e e-mail ficam registrados também na compra para preservar o histórico. Produtos com `id_externo` preservam sua identidade quando o nome muda. Sem esse identificador, nomes equivalentes em caixa e espaços são agrupados no catálogo da API.

## Integrar o WooCommerce

Você pode testar o recebimento do pedido pelo Postman ou usar uma loja WooCommerce para conferir o envio automático.

### Testar o webhook pelo Postman

Com o Laravel rodando, preencha `WOOCOMMERCE_SEGREDO` no `.env` com um segredo de teste. No Postman, crie e selecione um ambiente local com a variável `woocommerce_segredo` e coloque nela o mesmo valor.

1. Crie uma requisição `POST http://127.0.0.1:8000/api/integracoes/woocommerce`.
2. Em **Headers**, coloque `Content-Type: application/json` e `X-WC-Webhook-Topic: order.updated`. Em **Body → raw → JSON**, cole o pedido fictício abaixo.

```json
{
    "id": 900001,
    "status": "processing",
    "currency": "BRL",
    "date_created_gmt": "2026-12-09T16:00:00",
    "discount_total": "5.00",
    "total": "55.00",
    "customer_note": "Pedido fictício para testar o webhook.",
    "billing": {
        "first_name": "Cliente",
        "last_name": "Exemplo",
        "email": "comprador@example.test",
        "cpf": "123.456.789-09"
    },
    "line_items": [
        {"product_id": 90001, "name": "Caderno", "quantity": 2, "total": "45.00"},
        {"product_id": 90002, "name": "Caneta", "quantity": 1, "total": "10.00"}
    ]
}
```

3. Em **Scripts → Pre-request** (ou **Before request**), cole o script abaixo. Ele assina o JSON com o segredo do ambiente e coloca a assinatura no cabeçalho antes de enviar.

```javascript
const CryptoJS = pm.require('npm:crypto-js@4.2.0');
const segredo = pm.environment.get('woocommerce_segredo');

if (!segredo) {
    throw new Error('Preencha woocommerce_segredo no ambiente ativo.');
}

const corpo = pm.variables.replaceIn(pm.request.body.raw);
const assinatura = CryptoJS.HmacSHA256(corpo, segredo).toString(CryptoJS.enc.Base64);

pm.request.headers.upsert({
    key: 'X-WC-Webhook-Signature',
    value: assinatura,
});
```

4. Clique em **Send**. Para um ID novo, espere `201` com `situacao: registrada`. Envie de novo com o mesmo ID e espere `200` com `situacao: duplicada`. Em **Compras**, busque por `woocommerce:900001` e confira que existe uma única compra com dois itens. Se esse ID já estiver registrado, use outro número para repetir o teste desde o primeiro envio.

Esse teste simula o envio da loja. Para conferir o disparo automático de um pedido real de teste, siga o passo a passo abaixo.

### Testar o envio pela loja

Para validar o envio automático dos pedidos, usamos uma loja WooCommerce de teste em ambiente local. Durante a configuração da loja online, optamos por seguir com a instalação local para testar a integração sem configurar meios de pagamento nem realizar transações reais. Para testar apenas o recebimento do webhook, siga o exemplo com Postman na seção anterior.

Use uma loja de teste em uma instalação separada de WordPress com PHP, `mysqli` e MySQL ou MariaDB. O painel usa seu próprio PostgreSQL. Se a loja estiver em outra máquina, use uma URL HTTPS que ela consiga acessar.

1. Em uma loja WordPress separada, ative WooCommerce e Brazilian Market on WooCommerce. Configure o checkout clássico para solicitar CPF de pessoa física e use BRL.
2. Em WooCommerce → Configurações → Avançado → Webhooks, crie um webhook ativo de **Pedido atualizado**. A URL de entrega termina em `/api/integracoes/woocommerce` e precisa ser alcançável pela loja. Use HTTPS para uma loja externa.
3. Preencha o campo **Segredo** do webhook com o mesmo valor que você configurou em `WOOCOMMERCE_SEGREDO` no Laravel. Use um usuário da loja com acesso aos pedidos como proprietário do webhook.
4. Crie um pedido fictício e mude o estado para **Processando**. Confira a entrega no log do WooCommerce e procure `woocommerce:<id-do-pedido>` na tabela `compras`.

Ao ativar o webhook, o WooCommerce envia um ping. O Laravel responde `200` sem criar uma compra. Quando chega um pedido, o Laravel confere a assinatura usando o corpo original da requisição. Pedidos em processamento ou concluídos podem ser importados. Os demais estados recebem `204`.

O CPF vem de `billing.cpf` ou dos metadados do pedido. O painel guarda o valor de cada item já com o desconto da loja e arredonda o valor unitário para duas casas. Para testar a duplicidade, atualize o mesmo pedido e confira se o webhook recebe `200` com `situacao: duplicada` e se a compra aparece uma só vez no painel.

Exemplo de resposta ao registrar a compra pela API. No webhook, a referência segue o formato `woocommerce:<id-do-pedido>`.

```json
{"codigo_referencia":"LOJA-001","situacao":"registrada"}
```

## O que dá para fazer no painel

- **Visão geral** mostra os indicadores e gráficos de venda. Com as duas datas preenchidas, o card **Total de compras** compara o valor com o período anterior de mesma duração.
- **Compras** permite buscar por período, cliente, código de referência ou total da compra. Digite o nome, CPF ou e-mail atual no seletor e escolha o cliente. A listagem mostra todas as compras dele que correspondem aos filtros, inclusive pedidos feitos com um e-mail anterior. Clique no cabeçalho da coluna para ordenar e na referência da compra para ver os itens e valores.
- **Clientes** permite buscar por nome e pelo total das compras. Clique no nome para abrir o cadastro atual ou em **Ver compras** para abrir o histórico. No detalhe da compra, o nome e o e-mail são os que ficaram registrados no pedido.
- **Produtos** mostra quantas unidades foram vendidas, o total e a média por compra. Dá para buscar pelo nome, pelo valor total vendido ou pelos dois juntos.
- **Relatórios** mostra o resumo das vendas e permite alternar entre **Por cliente** e **Por produto**. Clique em **Buscar** para aplicar os filtros e depois em **Exportar PDF** para baixar o relatório.

Em Visão geral, Compras e Relatórios, use **Compras a partir de** e **Compras até** para escolher o período. Dá para preencher só uma das datas. Para consultar um dia, coloque a mesma data nos dois campos. As tabelas mostram até 10 registros por página.

## Rotas usadas pelo painel

As consultas usam a sessão do painel. O cliente JavaScript chama os endpoints na mesma origem após o login. Sem sessão, a API retorna `401`. Em uma consulta paginada, `data` contém os registros e `meta` traz `current_page`, `last_page`, `per_page` e `total`.

| Consulta | Endpoint | Parâmetros |
|---|---|---|
| Compras | `GET /consultas/compras` | `codigo_referencia`, `nome_cliente` parcial, `email_cliente` exato, `cpf`, `data_compra`, `valor_total` exato, `ordenar_por`, `direcao`, `page`, `por_pagina` |
| Detalhe | `GET /consultas/compras/{id}` | ID interno da compra |
| Clientes | `GET /consultas/clientes` | `busca` por nome ou prefixo de CPF, com ou sem pontuação, `valor_total` exato, `page`, `por_pagina`. Com `para_selecao=1`, aceita também e-mail e retorna nome, CPF e e-mail |
| Cadastro do cliente | `GET /consultas/clientes/{id}` | ID do cliente. Retorna o cadastro atual no modal de Clientes |
| Produtos | `GET /consultas/produtos` | `busca` por nome, `valor_total` exato, `page`, `por_pagina` |
| Resumo | `GET /consultas/indicadores` | Quantidades, valores, descontos e série diária |

Compras, clientes, produtos e resumo também aceitam `data_inicio`, `data_fim`, `cliente_id` e `produto_id`. Datas usam `AAAA-MM-DD`, no horário de Brasília, e as duas pontas do período incluem o dia inteiro. Para consultar o histórico de um cliente, use `GET /consultas/compras?cliente_id=3`. A ordenação padrão é a compra mais recente primeiro. Também é possível ordenar por `valor_total`, `codigo_referencia`, `nome_cliente` ou `desconto`.

- **Compras e descontos.** A API soma os valores finais e os descontos de cada compra uma vez. As médias dividem os totais pelo número de compras, incluindo compras sem desconto.
- **Produtos.** O valor total soma os valores líquidos gravados nas linhas. A média geral divide esse total pelo número de compras do recorte. Para cada produto, divide pelo número de compras distintas que o contêm. Unidades vendidas somam as quantidades. Produtos distintos contam os identificadores únicos.
- **Cliente.** A API soma o total das compras do cliente e divide pelo número de compras dele no recorte.
- **Filtro por produto.** Os indicadores de compras e de clientes consideram o valor integral dos pedidos que contêm o produto. Os indicadores de itens usam apenas as linhas do produto filtrado.

Com o seeder inicial, sem pedidos da integração, o resumo retorna cinco compras, total de `"230.00"`, ticket médio de `"46.00"` e descontos de `"15.00"`. Valores monetários são strings decimais com duas casas.

## Rodar os testes

Crie o banco e o usuário `painel_vendas_teste`. Pelo `psql`, conectado como administrador:

```sql
CREATE ROLE painel_vendas_teste LOGIN;
\password painel_vendas_teste
CREATE DATABASE painel_vendas_teste OWNER painel_vendas_teste;
REVOKE CONNECT ON DATABASE painel_vendas_teste FROM PUBLIC;
```

Copie `.env.testing.example` para `.env.testing` e configure host, porta e senha. O PHPUnit fixa o nome e o usuário do banco de testes. A suíte usa transações e desfaz os registros criados pelos testes. Execute as migrations de teste em uma base vazia.

```shell
php artisan key:generate --env=testing
php artisan migrate --env=testing
php artisan test
npm run tipagem
```

## Algumas decisões do projeto

- Laravel mantém os Models Eloquent em `app/Models` e organiza as regras de recebimento em serviços. React usa as respostas da API e a sessão Laravel. As migrations definem chaves estrangeiras, restrições e índices.
- O recebimento valida CPF e campos monetários antes de gravar. A transação registra cliente, compra, produtos e itens como uma unidade. A restrição única de referência protege também reenvios concorrentes.
- O PostgreSQL armazena valores em colunas decimais. BCMath calcula valores de linha em PHP. As compras são gravadas em UTC e agrupadas no horário de Brasília para o painel.
- O escopo é BRL, CPF de pessoa física e importação da primeira versão elegível de cada pedido. Alterações de pedidos já importados, estornos e processamento de pagamentos ficam fora do fluxo atual.
- O Dompdf gera o relatório de vendas a partir de uma view Blade. Os diferenciais pendentes são Docker, mensageria, coleção Postman, OpenAPI e diagrama do banco.

## Uso de IA

Durante o desenvolvimento, utilizei inteligência artificial como ferramenta de apoio na discussão de soluções, revisão de código e elaboração de alguns testes automatizados. A documentação foi inicialmente escrita por mim e posteriormente revisada com auxílio de IA para aprimorar a clareza e a precisão técnica das instruções de instalação e execução do projeto.

