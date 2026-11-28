# Editor HTML + CSS no Polygon e Publicação Unificada via `statement_id`

**Slug:** `04-polygon-html-css-editor-and-publish`
**Status:** `done`
**Created:** 2026-11-24
**Reviewed:** 2026-11-24

---

## Context

O Polygon (`PolygonWorkspace.vue`) é a ferramenta de autoria de questões da plataforma. Hoje ele edita campos separados em Markdown (`description`, `input_description`, `output_description`, `notes`), e os serviços de publicação (`PolygonPublishService`, `ContestWizardController`, `PracticePublisher`) concatenam texto manualmente em múltiplos lugares.

## Problem

Autores não conseguem escrever HTML + CSS nem subir imagens no Polygon, e a publicação ainda duplica lógica de montagem de texto em vez de apenas propagar o `ProblemStatement` central.

## Expected outcome

- No Polygon, o autor edita a questão em **HTML + CSS** com barra rápida (negrito, itálico, tabela, sub/sobrescrito, símbolos especiais, bloco de código), **upload de imagem** integrado a `/backend/problem-assets` e **Live Preview** usando o mesmo `<ProblemStatementView />` da Task 03.
- Toda publicação (`Polygon -> ProblemBank -> Problem` ou `Practice`) clona/propaga o `ProblemStatement` via `ProblemStatement::duplicate()`, eliminando concatenações manuais de Markdown.

## Acceptance criteria

- [ ] AC-1: `PolygonWorkspace.vue` oferece editor de **HTML** e **CSS** da questão, barra de atalhos de formatação/símbolos, botão de upload de imagem (`POST /backend/problem-assets`) inserindo `<img src="/problem-assets/{uuid}" alt="...">` e Live Preview usando `<ProblemStatementView />`.
- [ ] AC-2: `PolygonExerciseController` lê e persiste `html` e `css` no `ProblemStatement` associado ao `PolygonExercise`, passando pelo `StatementSanitizer`.
- [ ] AC-3: `PolygonPublishService`, `ContestWizardController::addProblemsFromBank()` e `PracticePublisher` usam `ProblemStatement::duplicate()` e associam `statement_id` (sem concatenação de `## Entrada` / `## Saída` em Markdown).
- [ ] AC-4: Testes Feature cobrindo criação/edição no Polygon e publicação ponta a ponta (Polygon -> Banco -> Prova) preservando HTML, CSS e assets.

---

## Technical approach

Atualizar o editor do Polygon para trabalhar diretamente com `statement.html` e `statement.css`, reutilizando `<ProblemStatementView />` para o preview e `ProblemStatement::duplicate()` em todos os fluxos de publicação para eliminar código duplicado.

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `resources/js/features/PolygonWorkspace.vue` | modify | Editor HTML + CSS, upload de imagem e Live Preview unificado |
| `app/Http/Controllers/Backend/PolygonExerciseController.php` | modify | Persistir `html` e `css` no `ProblemStatement` vinculado |
| `app/Services/Polygon/PolygonPublishService.php` | modify | Propagar `statement_id` via `duplicate()` ao publicar no Banco/Prova |
| `app/Http/Controllers/Backend/ContestWizardController.php` | modify | Propagar `statement_id` via `duplicate()` ao adicionar do Banco |
| `app/Services/Practice/PracticePublisher.php` | modify | Propagar `statement_id` via `duplicate()` ao publicar no Treino |
| `tests/Feature/PolygonHtmlPublishTest.php` | new | Teste ponta a ponta de autoria e publicação |

**Key decisions:**

| Decision | Alternative | Reason |
|----------|-------------|--------|
| Reutilizar `<ProblemStatementView />` no preview do Polygon | Preview customizado separado | Garante fidelidade 100% entre o que o autor vê e o que o aluno vê |
| `ProblemStatement::duplicate()` na publicação | Compartilhar mesmo `statement_id` entre rascunho e prova | Evita que edição no rascunho do Polygon altere uma prova em andamento |

---

## Implementation steps

- Atualizar `PolygonExerciseController` para retornar e salvar `statement.html` e `statement.css`.
- Atualizar `PolygonWorkspace.vue` com editor HTML+CSS, toolbar de atalhos/símbolos, upload de imagem e `<ProblemStatementView />`.
- Refatorar `PolygonPublishService`, `ContestWizardController` e `PracticePublisher` para usar `ProblemStatement::duplicate()`.
- Escrever testes Feature e rodar toda a suíte (`php artisan test`, `composer analyse`, `./vendor/bin/pint --test`, `npm run test:frontend`, `npm run build`).

## Out of scope

- Editor WYSIWYG pesado de terceiros (TinyMCE/CKEditor), mantendo editor HTML+CSS direto, leve e compatível com a CSP.

## Done criteria

Toda a suíte de testes (`php artisan test`, `composer analyse`, `./vendor/bin/pint --test`, `npm run test:frontend`, `npm run build`) passa sem erros.
