# Centro Único de Enunciados (`problem_statements`) e Sanitizador HTML/CSS

**Slug:** `01-problem-statements-center-and-sanitizer`
**Status:** `done`
**Created:** 2026-11-24
**Reviewed:** 2026-11-24

---

## Context

Atualmente, os enunciados das questões ficam espalhados e duplicados em `polygon_exercises`, `problem_bank` e `problems` como texto plano/Markdown (`description`, `input_description`, `output_description`). Esta task cria o **centro único** (`problem_statements` e `problem_assets`) e o serviço único de sanitização (`StatementSanitizer`), que serão a única fonte de verdade para todas as camadas da plataforma.

## Problem

Não existe uma tabela centralizada para enunciados ricos em HTML + CSS e imagens, nem um sanitizador único que garanta segurança contra XSS e conformidade com a CSP (`style-src 'self' 'nonce-...'`) ao renderizar HTML e CSS no DOM.

## Expected outcome

- Todos os enunciados (inclusive os legados, convertidos na migration) passam a residir na tabela `problem_statements`, referenciados por `statement_id` em `polygon_exercises`, `problem_bank` e `problems`.
- Existe um único serviço `StatementSanitizer` capaz de sanitizar HTML (allowlist estrita) e escopar CSS em `.problem-statement-html`.

## Acceptance criteria

- [ ] AC-1: Tabelas `problem_statements` (`id`, `html` `longText`, `css` `longText` nullable, `created_by`, timestamps) e `problem_assets` (`id`, `uuid` unique, `statement_id` FK cascade, `disk_path`, `original_name`, `mime_type`, `size_bytes`, `uploaded_by`, timestamps) criadas via migration.
- [ ] AC-2: Coluna `statement_id` (nullable FK -> `problem_statements.id`) adicionada em `polygon_exercises`, `problem_bank` e `problems`, com data migration convertendo os registros existentes em HTML semântico (`<p>` / `<section>`) na tabela `problem_statements`.
- [ ] AC-3: Models `ProblemStatement`, `ProblemAsset` e trait/relação compartilhada `statement()` em `Problem`, `ProblemBank` e `PolygonExercise` (sem duplicar lógica de resumo ou clonagem — centralizados em `ProblemStatement::plainSummary()` e `ProblemStatement::duplicate()`).
- [ ] AC-4: `StatementSanitizer` remove tags/atributos perigosos (`<script>`, `<iframe>`, `on*`, `style=`, `javascript:`), preserva tags semânticas, tabelas, listas, fórmulas/símbolos e `<img>` válidos, e prefixa seletores CSS em `.problem-statement-html` removendo `@import`, `expression()` e `url()` externos.
- [ ] AC-5: Testes unitários em `tests/Unit/StatementSanitizerTest.php` e `tests/Unit/ProblemStatementModelTest.php` cobrindo sanitização, escopo de CSS, `plainSummary()` e `duplicate()`.

---

## Technical approach

Criar uma tabela central `problem_statements` com `HasMany` para `problem_assets`, conectada via `statement_id` aos três domínios (`PolygonExercise`, `ProblemBank`, `Problem`), evitando N tratamentos distintos. Toda sanitização de HTML/CSS passa exclusivamente por `App\Services\Statements\StatementSanitizer`.

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `database/migrations/*_create_problem_statements_and_assets_tables.php` | new | Cria centro único de enunciados, assets e migra dados legados para HTML |
| `app/Models/ProblemStatement.php` | new | Model central com `assets()`, `plainSummary()` e `duplicate()` |
| `app/Models/ProblemAsset.php` | new | Model de imagens vinculadas a `problem_statements` |
| `app/Models/Concerns/HasProblemStatement.php` | new | Trait compartilhada para relação `statement()` sem duplicação |
| `app/Models/Problem.php`, `ProblemBank.php`, `PolygonExercise.php` | modify | Adiciona `statement_id` e usa `HasProblemStatement` |
| `app/Services/Statements/StatementSanitizer.php` | new | Sanitizador único de HTML e CSS escopado compatível com CSP |
| `tests/Unit/StatementSanitizerTest.php`, `ProblemStatementModelTest.php` | new | Cobertura unitária obrigatória |

**Key decisions:**

| Decision | Alternative | Reason |
|----------|-------------|--------|
| Tabela central `problem_statements` + `duplicate()` no publish | Duplicar colunas `html`/`css` em 3 tabelas | Elimina N tratamentos e mantém rascunhos do Polygon isolados de provas ao vivo |
| Converter enunciados legados para HTML na migration | Manter flag `text` vs `html` | Todo exercício exibido passa a ser obrigatoriamente tratado como HTML |
| CSS em campo `css` escopado (sem `style=` inline) | `<iframe>` isolado | Herda tema claro/escuro e fontes nativamente, respeitando `style-src 'nonce-...'` da CSP |

---

## Implementation steps

- Criar migration de schema + data migration convertendo `description` / `input_description` / `output_description` existentes para registros em `problem_statements`.
- Implementar `ProblemStatement`, `ProblemAsset` e trait `HasProblemStatement` nos três models consumidores.
- Implementar `StatementSanitizer` usando `DOMDocument` + parser/scoper de CSS.
- Escrever testes unitários e rodar `php artisan test`, `composer analyse` e `./vendor/bin/pint --test`.

## Out of scope

- Upload HTTP e entrega de imagens (Task 02).
- Alteração de views Blade/Vue e editor do Polygon (Tasks 03 e 04).

## Done criteria

`php artisan test tests/Unit/StatementSanitizerTest.php tests/Unit/ProblemStatementModelTest.php`, `composer analyse` e `./vendor/bin/pint --test` passam sem erros.
