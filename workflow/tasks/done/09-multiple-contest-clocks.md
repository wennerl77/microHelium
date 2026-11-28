# Relógios para várias competições simultâneas

**Slug:** `09-multiple-contest-clocks`
**Status:** `done`
**Created:** 2026-11-25
**Reviewed:** 2026-11-26

---

## Context

A meta de "múltiplas competições simultâneas" está em `workflow/definition.md`. O relógio da sidebar (`<contest-timer>`, em `resources/js/components/ContestTimer.vue`) é montado sem props e busca `GET /api/contest/current` (`routes/api.php` ~L251-309) a cada 60 s.

O endpoint escolhe **um** contest:
- usa o `users.contest_id` do usuário;
- se não houver, cai em `Contest::competition()->where('is_active', true)->visibleTo($user)->first()`.

Esse `first()` não tem `orderBy` nem filtro de encerrados.

`ExamScheduler` (prova), `ConfigurationController`, `ContestWizardController` e o update de contest criam ou deixam vários contests com `is_active=true` ao mesmo tempo.

## Problem

Com mais de uma competição ativa, o relógio mostra um contest arbitrário. Se esse contest já terminou e continua `is_active`, o relógio fica **travado em "Competição encerrada 00:00:00"**: cada atualização de 60 s devolve o mesmo contest, e as provas em andamento nunca aparecem.

Admin e juiz, que não têm `contest_id`, sempre caem nesse `first()`.

## Expected outcome

- **Conta de time:** vê só o relógio do próprio contest, como hoje, mas sem travar em contest errado.
- **Admin, juiz, staff e site:** veem **um** relógio na sidebar (o selecionado). Há também um controle compacto **"▾ N competições"**, que abre uma lista com todas as competições ativas, onde dá para trocar qual relógio acompanhar.
- A sidebar não fica sobrecarregada: a lista vem fechada por padrão e tem altura máxima.

## Acceptance criteria

- [ ] AC-1: Uma conta de time vê só o relógio do próprio contest e **nunca** vê nome ou horário de outra competição. Não aparece o controle de lista.
- [ ] AC-2: Admin, juiz, staff e site com mais de uma competição visível veem:
  - o relógio da competição selecionada, com o **nome** dela acima do tempo;
  - o botão "▾ N competições", que abre uma lista com nome, estado (Em andamento / Começa em / Encerrada) e mini-contagem de cada uma.
  - Clicar num item troca o relógio principal.
  - A escolha fica lembrada no navegador (localStorage).
- [ ] AC-3: Saem da lista os contests finalizados (`is_finalized`) e os encerrados há mais de 30 minutos. Um contest encerrado nunca fica como relógio principal enquanto houver outro em andamento, a menos que o usuário o selecione explicitamente.
- [ ] AC-4: Ordem da lista:
  1. em andamento (o que termina antes primeiro);
  2. próximos (o que começa antes primeiro);
  3. encerrados recentes.
- [ ] AC-5: Se a competição selecionada sair da lista, o relógio passa para a primeira da ordem.
- [ ] AC-6: `GET /api/contest/current` mantém **exatamente** o mesmo formato de resposta (inclusive `{}` quando não há contest), mas o fallback passa a usar a ordem do AC-4 em vez de um `first()` arbitrário.
- [ ] AC-7: Com uma competição só, o card fica igual ao atual: sem botão de lista e sem espaço extra.

---

## Technical approach

Um helper compartilhado monta o payload de relógio e a lista ordenada de contests visíveis por perfil. Uma rota nova `GET /api/contest/clocks` devolve essa lista, e `/contest/current` passa a usar o mesmo helper. No frontend:
- `ContestTimer.vue` aceita um contest pronto via prop;
- um componente novo de sidebar busca a lista, mostra o selecionado e exibe a lista num disclosure acessível.

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `app/Support/ContestClockPayload.php` | new | `forContest(Contest): array` (payload atual) e `orderedActiveFor(?User): Collection` (filtro por perfil + ordem) |
| `routes/api.php` | modify | Nova `GET /contest/clocks`, com o mesmo middleware de sessão (`web`) de `/contest/current`; `/current` usa o helper |
| `resources/js/components/ContestTimer.vue` | modify | Prop opcional `contest` (objeto já carregado): quando vem, não faz fetch próprio |
| `resources/js/components/SidebarContestClock.vue` | new | Fetch de `/api/contest/clocks` a cada 60 s; relógio selecionado + disclosure com a lista |
| `resources/js/app.js` (~L76-96) | modify | Registrar a ilha `sidebar-contest-clock` |
| `resources/views/layouts/app.blade.php` (~L27) | modify | Trocar `<contest-timer>` por `<sidebar-contest-clock>`; o eyebrow continua "RELÓGIO DA COMPETIÇÃO" |
| `resources/css/app.css` | modify | Estilo da lista dentro de `.sidebar-contest` (claro e escuro, reaproveitando a task 08) |
| `tests/Feature/CurrentContestStateTest.php` | modify | Casos de `/clocks` e do novo fallback de `/current` |
| `tests/Frontend/sidebar-contest-clock.test.js` | new | Seleção, fallback, persistência e lista oculta com um contest só |

**Key decisions:**

| Decision | Alternative | Reason |
|----------|-------------|--------|
| Um relógio principal + lista colapsável | Um relógio por competição empilhados na sidebar | O usuário pediu explicitamente para não sobrecarregar a sidebar |
| Rota nova `/clocks` | Mudar `/current` para devolver uma lista | `/current` tem consumidores e um contrato fixado em teste (`{}` sem contest) |
| Seleção em `localStorage` | Preferência no servidor | É conveniência por navegador; não precisa de migration |
| Janela de 30 min para encerrados | Esconder assim que termina | O staff costuma acompanhar o encerramento logo depois do fim |

---

## ⚠️ Pontos críticos

1. **Isolamento entre competições (segurança, issue #254):**
   - **Conta de time:** `where('id', $user->contest_id)` e só isso. **Nunca** usar `visibleTo`, porque um competidor não pode ver nem o nome de outra prova.
   - **Anônimo:** só `is_public`.
   - **Staff/site:** `visibleTo($user)` (público + contests de que é membro).
   - **Admin/juiz:** todas as competições.
   - Um teste por perfil, incluindo "time de uma prova privada não vê outra prova privada ativa".
2. **Treino:** sempre `->competition()`; contests `is_practice` nunca entram na lista.
3. **Contrato de `/contest/current`:** a forma da resposta não muda (ver `CurrentContestStateTest::test_with_no_active_competition_the_body_is_an_empty_object`). O array atual repete as chaves `end_time` e `server_time`; ao extrair o helper, manter os mesmos valores. A única mudança é **qual** contest o fallback escolhe.
4. **Relógio do servidor:** manter a correção de `clockOffset` via `server_time` e o fim vindo de `end_time` do servidor (pausas da #198 e encerramento antecipado da #225). Com vários contests, um único `clockOffset` por resposta basta.
5. **Desempenho:** uma requisição a cada 60 s por aba, consulta sem N+1. `isRunning()`, `isFrozen()` e `end_time` não podem disparar consultas por contest; conferir com `DB::enableQueryLog` no teste.
   - Home, exercises e scoreboard continuam com o próprio `<contest-timer>`; isso é aceitável, mas não pode piorar.
6. **Acessibilidade:**
   - O botão do disclosure tem `aria-expanded` e `aria-controls`; fecha com Esc e com clique fora; o foco volta ao botão.
   - `role="timer"` só no relógio principal.
   - Os mini-relógios da lista não podem ser anunciados a cada segundo: `aria-hidden` no número + texto estático do estado.
7. **Altura da sidebar:** a lista aberta tem `max-height` com scroll interno e vem fechada a cada carregamento. A task 06 mede o scroll do `<nav>`, não do card, então as duas não conflitam.
8. **Storage:** `localStorage` em try/catch; um id salvo que não existe mais cai no AC-5.
9. **Tema:** a lista segue os tokens da task 08 nos dois temas (fazer a 08 antes).

---

## Implementation steps

1. Criar `ContestClockPayload` com testes de unidade da ordenação e do filtro por perfil.
2. Rota `/api/contest/clocks` com o mesmo middleware de `/contest/current`; refatorar `/current` para usar o helper; ajustar e acrescentar casos em `CurrentContestStateTest`.
3. `ContestTimer.vue`: prop `contest` (modo controlado, sem fetch).
4. `SidebarContestClock.vue`: fetch, seleção, persistência, disclosure; registrar em `app.js`; trocar no layout.
5. CSS da lista; teste frontend; conferir manualmente com duas provas ativas, como admin e como time.

## Out of scope

- Os outros pontos que escolhem um único contest com `first()`:
  - `HomeController.php:128`
  - `ScoreboardController.php:204`
  - `ProblemController.php:191`
  - `JudgeController.php:191`
  - `ClarificationController.php:80`
  - `StaffController.php:97`
  - `SosQueueController.php:116`
  - `JudgehostController.php:273`
  - `ContestReportController.php:120`
  - as rotas de freeze/end em `routes/web.php` ~L577/589

  Eles têm o mesmo problema de fundo e merecem uma task própria ("seletor de competição global").
- Mudar a regra de "ativar contest desativa os outros" (`routes/web.php` ~L461-464).

## Done criteria

- `CurrentContestStateTest` cobre:
  - isolamento por perfil;
  - ordem;
  - exclusão de finalizados e encerrados há mais de 30 min;
  - o formato inalterado de `/current`.
- O teste frontend cobre seleção, fallback e "sem lista com um contest".
- `php artisan test`, `npm run test:frontend`, `npm run build`, `composer analyse` e `./vendor/bin/pint --test` (arquivos tocados) passam.
- Manual: com duas provas ativas e uma encerrada há 5 min, o admin vê "▾ 3 competições" e alterna; o time vê só a sua; o relógio não trava na encerrada.
