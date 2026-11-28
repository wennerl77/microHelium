# Alinhar `ProblemControllerTest` com o middleware `auth` e `EnsureContestRunningForTeams`

**Slug:** `fix-problem-controller-test-contest-gate`
**Status:** `done`
**Created:** 2026-11-27
**Reviewed:** 2026-11-27

---

## Context

Follow-up da revisão da task `16-full-contest-lock-pato-screen` (`full-contest-lock-pato-screen`). Todas as ACs da task original foram implementadas e `ContestGateMiddlewareTest` (7/7), `contest-timer.test.js` (6/6), `npm run build` e `pint --test` passam. Porém, o critério de pronto exigia que `ProblemControllerTest` passasse integralmente, e atualmente **13 testes falham** em `tests/Feature/ProblemControllerTest.php`.

## Problem

1. `tests/Feature/ProblemControllerTest.php:313` (`test_the_statement_is_withheld_until_the_contest_starts`): espera `404` em `GET /exercise/{$problem->id}/enunciado` e `exercises.show` em `GET /exercise/{$problem->id}` para um usuário `team` antes do início da prova, mas `EnsureContestRunningForTeams` intercepta a requisição e retorna `200` com a view `contest-gate` (comportamento esperado pelo bloqueio total).
2. 12 testes de visitante (guest) em `tests/Feature/ProblemControllerTest.php` falham com `302` (redirect para `/login`) porque as rotas `/exercises`, `/exercise/{problem}` e `/exercise/{problem}/enunciado` em `routes/web.php` exigem `auth` middleware.

## Expected outcome

`tests/Feature/ProblemControllerTest.php` passa integralmente (`100%` dos casos) refletindo o comportamento atual de autenticação (`auth`) e bloqueio pré/pós-prova (`EnsureContestRunningForTeams`).

## Acceptance criteria

- [x] AC-1: `test_the_statement_is_withheld_until_the_contest_starts` em `tests/Feature/ProblemControllerTest.php` está atualizado para validar que `team` antes do início recebe `contest-gate` (ou testa a liberação de enunciado via `score`/`staff` ou API/controller conforme aplicável) sem quebrar a regra de sigilo.
- [x] AC-2: Os 12 testes de visitante em `tests/Feature/ProblemControllerTest.php` passam com a suíte `php artisan test tests/Feature/ProblemControllerTest.php` verde.

---

## Technical approach

Atualizar `tests/Feature/ProblemControllerTest.php` para alinhar os cenários de guest (usando usuário autenticado ou validando redirect para `/login`, conforme regra de negócio vigente em `routes/web.php`) e o cenário `test_the_statement_is_withheld_until_the_contest_starts` com o middleware `EnsureContestRunningForTeams`.

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `tests/Feature/ProblemControllerTest.php` | modify | Alinhar expectativas com `auth` e `EnsureContestRunningForTeams` |

**Key decisions:**

| Decision | Alternative | Reason |
|----------|-------------|--------|
| Atualizar os testes para refletir `auth` + `EnsureContestRunningForTeams` | Remover `auth` ou abrir exceções no gate | O bloqueio total para `team` e a exigência de `auth` são requisitos confirmados |

---

## Implementation steps

- Revisar os 13 testes que falham em `tests/Feature/ProblemControllerTest.php`.
- Atualizar `test_the_statement_is_withheld_until_the_contest_starts` e os cenários de acesso em `tests/Feature/ProblemControllerTest.php`.
- Rodar `php artisan test tests/Feature/ProblemControllerTest.php tests/Feature/ContestGateMiddlewareTest.php` e `./vendor/bin/pint --test tests/Feature/ProblemControllerTest.php`.

## Out of scope

- Alterar o comportamento de `EnsureContestRunningForTeams` ou remover `auth` das rotas de `/exercises`.

## Done criteria

`php artisan test tests/Feature/ProblemControllerTest.php tests/Feature/ContestGateMiddlewareTest.php` passa sem falhas.
