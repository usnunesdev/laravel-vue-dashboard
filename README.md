# Painel Financeiro

Aplicação didática para aulas de desenvolvimento de software. O painel reúne receitas, despesas e lançamentos realizados para explorar filtros compartilháveis, agregações SQL e uma interface em Vue 3. Usa somente dados fictícios e não é um sistema comercial.

![Visão geral do painel financeiro](docs/img/painel-visao-geral.png)

## Funcionalidades

- Resumo de receitas, despesas e resultado calculado sobre todos os registros do período.
- Filtros por datas, categoria, tipo e busca, sincronizados com o endereço da página.
- Cadastro, edição e exclusão de lançamentos com valores guardados em centavos.
- Gráfico mensal, composição de despesas por categoria e tabela paginada.
- Acesso por sessão e isolamento dos dados por usuário.

## Tecnologias

PHP 8.4, Laravel 13, PostgreSQL 18, Vue 3, Vite, Tailwind CSS 4 e Chart.js.

## Executar localmente

Requer Composer 2, Node.js 24.15 ou superior, Docker Compose e as extensões PHP `pdo_pgsql`, `intl`, `mbstring` e `zip`.

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
docker compose up -d database
npm ci
npm run build
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Abra `http://127.0.0.1:8000/login` e entre com `docente@example.test` e `AulaDemo!2026`. O seed cria doze meses de lançamentos sintéticos, incluindo receitas de R$ 15.000,00 e despesas de R$ 5.000,00 no mês atual.

## API

As rotas JSON usam a sessão autenticada da mesma origem: `GET /api/v1/categories`, `GET /api/v1/dashboard`, `GET /api/v1/transactions`, `POST /api/v1/transactions`, `PATCH /api/v1/transactions/{id}` e `DELETE /api/v1/transactions/{id}`. O painel solicita o resumo e a tabela separadamente; a paginação afeta só a tabela.

Exemplo: `GET /api/v1/dashboard?from=2026-12-01&to=2026-12-31` retorna `data.summary` com `income_cents`, `expense_cents` e `net_cents`, além das séries mensais e das despesas por categoria.

As imagens em [`docs/img`](docs/img) mostram a tela inicial, uma validação do formulário e o layout estreito.
