# Bloquear acesso de competidores antes do início e após o término com tela do Pato

**Slug:** `full-contest-lock-pato-screen`
**Status:** `done`
**Created:** 2026-11-27
**Reviewed:** 2026-11-27
**Outcome:** rejected — follow-up: 17-fix-problem-controller-test-contest-gate.md

---

## Context

Atualmente `Contest::maySeeProblems()` verifica apenas `$this->hasStarted()`, o que continua retornando `true` depois que a competição termina. Além disso, o usuário solicitou que **tudo** seja bloqueado para competidores tanto **antes do início** quanto **após o término** da competição, exibindo exclusivamente a tela da logo do Pato da home (`<pato-stage>`) com a mensagem apropriada (e cronômetro regressivo antes do início), sem acesso a problemas, placar, submissões, clarificações ou qualquer outra ação.

> **Premissa registrada:** O bloqueio total aplica-se a usuários competidores (`TYPE_TEAM`, não-staff e não-score) em competições reais (`is_practice = false`). Contas staff (`admin`, `judge`, `staff`, `site`) e de projeção (`score`), além das rotas `/logout`, `/login`, `/api/contest/current`, `/backend/*` e `/judge/*`, permanecem acessíveis para operação do evento.

## Problem

Quando a competição ainda não começou ou já acabou, os alunos continuam acessando páginas da plataforma (inclusive visualizando a lista e o enunciado dos problemas após o término), em vez de ficarem bloqueados vendo apenas a tela do Pato com o aviso correspondente.

## Expected outcome

- **Antes de começar:** qualquer acesso de competidor exibe uma tela bloqueada com o mascote Pato (`<pato-stage>`), mensagem informando que a competição ainda não começou, o cronômetro regressivo até o início (recarregando automaticamente ao zerar) e apenas a opção de sair (`/logout`).
- **Após acabar:** qualquer acesso de competidor exibe uma tela bloqueada com o mascote Pato (`<pato-stage>`), mensagem dizendo que os resultados estão sendo computados e logo logo saberão o resultado, bloqueando qualquer outra ação (apenas `/logout` disponível).

## Acceptance criteria

- [x] AC-1: `Contest::maySeeProblems(?User $user)` retorna `false` para não-staff quando a competição já encerrou (`! ContestClock::isRunningFor(...)`), bloqueando também `/api/problems*` e downloads de enunciados.
- [x] AC-2: Middleware aplicado às rotas web autenticadas de competidores intercepta usuários `TYPE_TEAM` sempre que o contest associado não for `is_practice` e estiver fora da janela de execução (`upcoming` ou `ended`).
- [x] AC-3: No estado `upcoming`, requisições `GET` renderizam `contest-gate.blade.php` com `<pato-stage></pato-stage>`, mensagem de aguardo, `<contest-timer :reload-on-transition="true">` e botão de logout, sem menu lateral ou links de navegação; requisições de escrita (`POST`/`PUT`/`DELETE`) retornam `403`/redirect.
- [x] AC-4: No estado `ended`, requisições `GET` renderizam `contest-gate.blade.php` com `<pato-stage></pato-stage>`, mensagem *"Estamos computando os resultados e logo logo vocês saberão o resultado"* e botão de logout, sem menu lateral ou links de navegação; requisições de escrita retornam `403`/redirect.
- [x] AC-5: `ContestTimer.vue` suporta `:reload-on-transition="true"` para recarregar automaticamente a página quando o cronômetro cruza `upcoming -> live` ou `live -> ended`.
- [x] AC-6: Usuários staff (`admin`, `judge`, `staff`, `site`) e rotas administrativas (`/backend/*`, `/judge/*`) não são bloqueados pelo middleware.

---

## Technical approach

Atualizar `Contest::maySeeProblems()` para exigir `ContestClock::isRunningFor()` para não-staff, criar o middleware `EnsureContestRunningForTeams` aplicado às rotas de competidores em `routes/web.php` (e bloqueio correspondente nos endpoints de API de problemas), e criar a view minimalista `resources/views/contest-gate.blade.php` reutilizando `<pato-stage>` e `<contest-timer>`.

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `app/Models/Contest.php` | modify | Exigir `ContestClock::isRunningFor()` em `maySeeProblems()` para não-staff |
| `app/Http/Middleware/EnsureContestRunningForTeams.php` | new | Bloquear todas as rotas web de competidores fora do horário da prova |
| `bootstrap/app.php` / `routes/web.php` | modify | Registrar e aplicar o middleware nas rotas de competidores |
| `resources/views/contest-gate.blade.php` | new | Tela bloqueada com `<pato-stage>`, mensagem (`upcoming`/`ended`), timer e logout |
| `resources/js/components/ContestTimer.vue` | modify | Adicionar prop `reloadOnTransition` para recarregar na virada de fase |
| `tests/Feature/ContestGateMiddlewareTest.php` | new | Testar bloqueio total antes/depois, isenção de staff e `maySeeProblems()` pós-término |
| `tests/Feature/ProblemControllerTest.php` | modify | Garantir alinhamento com bloqueio pós-término |

**Key decisions:**

| Decision | Alternative | Reason |
|----------|-------------|--------|
| Middleware centralizado nas rotas web de competidor | Verificar em cada controller individualmente | Garante bloqueio uniforme de todas as telas sem risco de esquecer alguma rota |
| View dedicada sem sidebar/navbar (`contest-gate.blade.php`) | Reutilizar `layouts.app` completo | Impede navegação lateral e garante que somente o Pato, a mensagem e logout fiquem visíveis |

---

## Implementation steps

- Atualizar `Contest::maySeeProblems()` para usar `ContestClock::isRunningFor()`.
- Criar `EnsureContestRunningForTeams` e registrá-lo nas rotas de competidores em `routes/web.php` (excluindo `/logout`).
- Criar `resources/views/contest-gate.blade.php` usando o layout mínimo (sem sidebar) com `<pato-stage>` e `<contest-timer>`.
- Adicionar `reloadOnTransition` em `ContestTimer.vue`.
- Criar `tests/Feature/ContestGateMiddlewareTest.php` e validar testes existentes + `npm run build` + PHPStan + Pint.

## Out of scope

- Bloqueio da tela pública de `/login` ou das rotas administrativas `/backend/*` e `/judge/*`.

## Done criteria

`ContestGateMiddlewareTest` e `ProblemControllerTest` passam integralmente, `npm run build` compila sem erros, e competidores ficam restritos à tela do Pato antes do início e após o término da competição.
