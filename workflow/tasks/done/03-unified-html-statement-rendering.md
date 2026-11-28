# Renderização Única Obrigatória em HTML + CSS (Prova, Treino e Banco)

**Slug:** `03-unified-html-statement-rendering`
**Status:** `done`
**Created:** 2026-11-24
**Reviewed:** 2026-11-24

---

## Context

Com `problem_statements` (Task 01) e `problem_assets` (Task 02) prontos, todas as telas que exibem enunciados — Prova (`exercises/show.blade.php`), Listagem (`exercises/index.blade.php`), Modo Treino (`Practice.vue`) e Banco de Problemas (`problem-bank.blade.php`) — devem renderizar obrigatoriamente como HTML + CSS usando um único componente Blade e um único componente Vue.

## Problem

Atualmente cada tela renderiza `description` como texto plano escapado (`{{ ... }}` ou `whitespace-pre-wrap`), com tratamentos diferentes em cada arquivo.

## Expected outcome

- Todo enunciado exibido na Prova, Treino e Banco é renderizado como HTML sanitizado + CSS escopado em `.problem-statement-html`.
- O visual herda automaticamente o tema claro/escuro da plataforma, respeitando acessibilidade e a CSP (`nonce` em Blade e `adoptedStyleSheets` em Vue).
- Listagens e resumos exibem texto limpo (`plainSummary()`) sem tags HTML vazando.

## Acceptance criteria

- [ ] AC-1: Componente único Blade `<x-problem-statement :statement="$problem->statement" />` criado e usado em `resources/views/exercises/show.blade.php`, injetando `<style nonce="{{ $cspNonce }}">` quando houver CSS e renderizando o HTML sanitizado.
- [ ] AC-2: Componente único Vue `ProblemStatementView.vue` criado e usado em `resources/js/features/Practice.vue` (e futuramente no Polygon), aplicando CSS escopado via `adoptedStyleSheets` (sem violar CSP) e renderizando HTML sanitizado.
- [ ] AC-3: `resources/css/app.css` define estilos base acessíveis para `.problem-statement-html` usando variáveis do tema (claro/escuro), responsividade de `img` (`max-width: 100%; height: auto;`), tabelas, listas, código e citações.
- [ ] AC-4: `resources/views/exercises/index.blade.php` e `app/Http/Controllers/FrontendApi/PracticeController.php` usam `plainSummary()` para resumos sem tags HTML.
- [ ] AC-5: `resources/views/backend/problem-bank.blade.php` renderiza o preview HTML sanitizado no modal de visualização.
- [ ] AC-6: Testes Feature em `tests/Feature/HtmlStatementRenderingTest.php` e teste frontend em `tests/Frontend/` validando renderização HTML+CSS, CSP nonce e ausência de XSS.

---

## Technical approach

Centralizar a renderização em apenas dois componentes espelho: `resources/views/components/problem-statement.blade.php` (SSR Blade) e `resources/js/components/ProblemStatementView.vue` (Vue islands), alimentados sempre pelo `ProblemStatement` sanitizado via `StatementSanitizer`.

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `resources/views/components/problem-statement.blade.php` | new | Componente único Blade para renderização HTML+CSS com nonce |
| `resources/js/components/ProblemStatementView.vue` | new | Componente único Vue para renderização HTML+CSS (Treino e Polygon) |
| `resources/css/app.css` | modify | Estilos base claro/escuro para `.problem-statement-html` |
| `app/Http/Controllers/ProblemController.php` | modify | Carregar relação `statement` e passar dados sanitizados |
| `resources/views/exercises/show.blade.php`, `index.blade.php` | modify | Usar `<x-problem-statement />` e `plainSummary()` |
| `app/Http/Controllers/FrontendApi/PracticeController.php`, `Practice.vue` | modify | Retornar `statement_html`/`statement_css` e usar `<ProblemStatementView />` |
| `resources/views/backend/problem-bank.blade.php` | modify | Exibir HTML sanitizado no modal do banco |
| `tests/Feature/HtmlStatementRenderingTest.php` | new | Testes de renderização, tema/CSP e sanitização |

**Key decisions:**

| Decision | Alternative | Reason |
|----------|-------------|--------|
| `adoptedStyleSheets` no Vue | `<style>` inline no template Vue | Evita violação de `style-src 'nonce-...'` da CSP e funciona em light/dark mode |
| Um componente Blade + um Vue | Replicar `v-html`/`{!! !!}` em cada view | Garante ponto único de sanitização e estilização |

---

## Implementation steps

- Adicionar estilos base `.problem-statement-html` em `resources/css/app.css`.
- Criar `problem-statement.blade.php` e `ProblemStatementView.vue`.
- Atualizar `ProblemController`, `exercises/show.blade.php`, `exercises/index.blade.php`, `PracticeController`, `Practice.vue` e `problem-bank.blade.php`.
- Criar testes Feature e Frontend e executar `php artisan test`, `npm run test:frontend` e `npm run build`.

## Out of scope

- Editor HTML+CSS e upload de imagens no Polygon (Task 04).

## Done criteria

`php artisan test tests/Feature/HtmlStatementRenderingTest.php`, `npm run test:frontend`, `npm run build`, `composer analyse` e `./vendor/bin/pint --test` passam sem erros.
