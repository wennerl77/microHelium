# Provas: cancelar, remover time e refazer com filtros

**Slug:** `05-exam-cancel-remove-team-retake`
**Status:** `done`
**Created:** 2026-11-25
**Reviewed:** 2026-11-25

---

## Context

Uma prova é um `Contest` com `exam_template_id`. Quem cria é `ExamScheduler::schedule()` (`app/Services/ExamScheduler.php`), que monta tudo numa transação:

- o contest;
- as questões copiadas do banco;
- uma conta `User` (team) por `SchoolTeam` elegível;
- um `ExamParticipation` por time.

Não existe "tentativa" por aluno. O time faz login com a conta gerada, e a prova abre pelo horário do contest.

Hoje não existe nenhuma ação para desfazer um agendamento. Se o admin agenda a prova para a turma/escola errada, a única saída é mexer direto no banco de dados.

## Problem

Duas coisas impedem que um time faça outra prova:

- a chave única `exam_participations(school_team_id, phase)`, em `database/migrations/2026_10_18_000200_create_schools_tables.php:94-98`;
- o filtro `eligibleTeams()`, que usa `whereDoesntHave('participations', phase)`.

Como `ExamScheduleController::store()` nunca passa `$phase` (é sempre 1), **um time agendado uma vez nunca mais pode ser agendado**. Também não há como cancelar uma prova nem tirar um time dela.

## Expected outcome

O admin consegue:

- **cancelar uma prova inteira**, o que libera os times e desativa as contas geradas;
- **remover um time específico** de uma prova, a partir de uma tela de detalhe;
- **reagendar times que já fizeram prova**, escolhendo quem entra por uma lista de times com filtros (Todos / Nunca fizeram / Já fizeram).

Tudo isso sem acessar o banco.

## Acceptance criteria

- [ ] AC-1: Em **Provas** (`/backend/exams`), cada linha tem as ações **Ver** e **Cancelar**. Cancelar pede confirmação mostrando quantos times e quantas submissões existem. Ao confirmar:
  - as contas dos times ficam `is_enabled=false`;
  - os `ExamParticipation` da prova são apagados (os times ficam livres);
  - o contest fica `is_active=false` e com soft delete;
  - grava um `ContestLog`;
  - a prova some da lista.
- [ ] AC-2: `GET /backend/exams/{contest}` mostra o detalhe da prova:
  - template, início e duração;
  - a lista de times com escola, login, conta ativa (sim/não) e nº de submissões.
  - Cada time tem o botão **Remover da prova**, que desativa a conta, apaga a participação e grava um log.
- [ ] AC-3: Em **Agendar prova**, depois de escolher o template e as escolas, aparece a lista de times do nível do template com:
  - filtros *Todos* / *Nunca fizeram prova* / *Já fizeram (refazer)*;
  - busca por nome do time;
  - botões "Selecionar visíveis" e "Limpar";
  - um selo **"já fez: <nome da prova> em <data>"** em cada time com histórico.
  - Por padrão vêm marcados só os times que nunca fizeram prova.
- [ ] AC-4: Um time que já fez prova pode ser agendado de novo quando marcado explicitamente. Recebe **conta nova**, credenciais novas e uma nova `ExamParticipation`. O mesmo time não pode entrar duas vezes na **mesma** prova.
- [ ] AC-5: O servidor rejeita com erro de validação, nunca 500:
  - `team_ids` de escola não selecionada ou de nível diferente do template;
  - lista de times vazia.
- [ ] AC-6: Excluir uma prova pelos caminhos genéricos de contest tem o mesmo efeito do cancelar (participações apagadas, contas desativadas). Os caminhos são `DELETE /backend/contest/{id}/delete` (web) e `DELETE` via `Api/ContestController::destroy`.
- [ ] AC-7: Depois de cancelar a prova, `SchoolController::destroy`/`destroyTeam` voltam a permitir remover a escola ou o time (o bloqueio por "já participou de prova" deixa de valer para provas canceladas).

---

## Technical approach

Remover a trava de "uma prova por fase" no banco e no scheduler. A seleção de times passa a ser explícita (`team_ids`), com o histórico de participações visível. Duas operações novas e transacionais em `ExamScheduler` (`cancel`, `removeTeam`) são usadas pelo controller e pelos caminhos genéricos de exclusão de contest.

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `database/migrations/2026_11_25_000100_drop_phase_unique_from_exam_participations.php` | new | Remove `unique(school_team_id, phase)`; mantém `unique(school_team_id, contest_id)` |
| `app/Services/ExamScheduler.php` | modify | `candidateTeams()`, `schedule(..., array $teamIds)`, `provisionTeam()`, `cancel()`, `removeTeam()` |
| `app/Http/Controllers/Backend/ExamScheduleController.php` | modify | `create` com candidatos e histórico; `store` valida `team_ids`; novos `show`, `cancel`, `removeTeam` |
| `routes/web.php` (bloco `/exams`, ~L390) | modify | `GET /exams/{contest}`, `POST /exams/{contest}/cancel`, `DELETE /exams/{contest}/teams/{team}` |
| `resources/views/backend/exams/index.blade.php` | modify | Ações Ver / Cancelar |
| `resources/views/backend/exams/create.blade.php` | modify | Lista de times com filtros, busca, seleção e selo de histórico |
| `resources/views/backend/exams/show.blade.php` | new | Detalhe da prova e remoção de time |
| `routes/web.php` (`DELETE /backend/contest/{id}/delete`, ~L553) | modify | Chamar `ExamScheduler::cancel()` antes, quando o contest for uma prova |
| `app/Http/Controllers/Api/ContestController.php` (`destroy`, ~L116) | modify | Idem |
| `tests/Feature/Backend/ExamScheduleTest.php` | modify | Reescrever o teste de bloqueio e adicionar os novos |

**Key decisions:**

| Decision | Alternative | Reason |
|----------|-------------|--------|
| Cancelar = soft delete + participações apagadas + contas desativadas | Apagar o contest de verdade | Preserva runs e logs para auditoria; o delete real hoje deixa logins ativos |
| Seleção explícita de times (`team_ids`) | Manter "todos os elegíveis da escola" | O admin precisa escolher quem refaz e corrigir turma errada sem levar a escola inteira |
| Refazer gera conta nova | Reaproveitar a conta da prova anterior | A conta antiga está ligada a outro contest (`users.contest_id`, site); reaproveitar misturaria submissões e placar |
| Manter a coluna `phase` | Dropar a coluna | Menor risco; segue disponível como informação e para uso futuro |
| Desativar a conta ao remover o time | Apagar o `User` | Runs referenciam o usuário; apagar quebraria histórico e placar |

---

## ⚠️ Pontos críticos

1. **Migration e FK no MySQL/PostgreSQL:** a FK `school_team_id` precisa de um índice que comece por ela.
   - O `unique(school_team_id, contest_id)` cobre isso e **tem que continuar existindo**. Conferir no schema antes de dropar o outro índice; se não estiver lá, criar `index(school_team_id)` antes do drop.
   - Rodar `migrate`, `migrate:rollback` e `migrate` de novo no SQLite (testes) e no PostgreSQL (dev via docker).
   - O `down()` falha se já existirem duplicatas `(school_team_id, phase)`. Documentar isso no próprio `down()` com um comentário e falhar com mensagem clara.
2. **Ordem das rotas:** `GET /exams/{contest}` tem que ser declarada **depois** de `GET /exams/create`, e com `->whereNumber('contest')`, senão "create" vira id.
3. **Escopo das ações:** `show`, `cancel` e `removeTeam` só funcionam para contests com `exam_template_id` não nulo; em qualquer outro, 404. Sem isso, a rota vira um "apagar contest" genérico.
   - `removeTeam` também tem que conferir que o time tem participação **nesta** prova; se não tiver, 404.
4. **Submissões não somem:**
   - cancelar faz soft delete e **não** toca em `runs`;
   - remover um time com submissões pede confirmação explícita mostrando a contagem;
   - a conta é desativada, nunca apagada.
   - `EnsureAccountIsEnabled` (`app/Http/Middleware/EnsureAccountIsEnabled.php`) derruba a sessão aberta já na próxima requisição; cobrir com teste.
5. **Transação:** `cancel()` e `removeTeam()` rodam inteiras em `DB::transaction`. Se algo falhar no meio, nada muda. Remover o último time **não** cancela a prova sozinho; a tela só mostra o aviso "prova sem times".
6. **Credenciais:** continuam sendo mostradas uma única vez (`scheduled.blade.php`) e nunca ficam gravadas em texto puro.
7. **Validação de `team_ids`:**
   - cada id tem que existir;
   - tem que pertencer a uma das `school_ids` enviadas;
   - tem que ter o `level` do template.
   - Tudo dentro da transação de `schedule()`, para evitar corrida entre a tela e o envio. Ids duplicados no array são descartados com `array_unique`.
8. **Caminhos de exclusão de contest:** a API faz soft delete e hoje deixa as participações, o que mantém os times presos; a rota web faz delete real e deixa as contas de time habilitadas sem contest. Os dois passam a chamar `ExamScheduler::cancel()` quando `exam_template_id` estiver preenchido.
   - Não mudar o comportamento desses caminhos para contests comuns.
9. **Teste que trava o comportamento antigo:** `test_team_cannot_enter_a_second_exam_in_same_phase` (`ExamScheduleTest.php:106`) tem que ser **reescrito** como "refazer só quando marcado explicitamente", não só apagado.
   - `test_schedule_creates_contest_with_ordered_problems_and_only_matching_level_teams` passa a enviar `team_ids`.
10. **Prova em andamento:** cancelar uma prova que já começou é permitido, mas a confirmação diz claramente "a prova está em andamento; os times perderão acesso imediatamente".
11. **Pré-visualização em `create`:** a contagem `$preview[$school->id]` ("N time(s) elegíveis") passa a contar os times do nível, com o detalhe "X nunca fizeram".

---

## Implementation steps

1. Criar a migration e validar `up`/`down` em SQLite e PostgreSQL.
2. `ExamScheduler`:
   - `candidateTeams(ExamTemplate, array $schoolIds)`: carrega `school`, `members` e `participations.contest`. Não precisa de `withTrashed`, porque as participações de provas canceladas já foram apagadas;
   - `schedule()` recebe `array $teamIds` e valida;
   - extrair `provisionTeam()`;
   - implementar `cancel()` e `removeTeam()`.
3. `ExamScheduleController`:
   - `create` com candidatos e histórico;
   - `store` com a regra de validação `team_ids` (`required|array|min:1`, `team_ids.*` integer);
   - `show`, `cancel`, `removeTeam` com flash de sucesso/erro em português.
4. Rotas, na ordem certa e com `whereNumber`.
5. Views: ações em `index`, lista filtrável em `create` (JS inline com `@cspNonce`, no mesmo padrão do script atual de selecionar escolas) e a nova `show`.
6. Ligar `cancel()` nos dois caminhos genéricos de exclusão de contest.
7. Testes, depois a suíte completa e a análise estática.

## Out of scope

- Adicionar times a uma prova já agendada (o caminho é cancelar ou remover e reagendar).
- Unificar `School` com `Organization` ou mudar o modelo de times (ver task 11).
- Tentativa individual por aluno (o modelo é por time).

## Done criteria

- `tests/Feature/Backend/ExamScheduleTest.php` cobre:
  - cancelar (libera os times, desativa as contas, preserva os runs);
  - remover um time;
  - refazer explícito;
  - rejeição de time de outra escola ou nível;
  - rejeição do mesmo time duas vezes na mesma prova;
  - 404 em contest que não é prova;
  - `show` renderiza;
  - exclusão via API e via web limpando as participações;
  - remoção de escola depois de cancelar.
- Passam:
  - `php artisan test`;
  - `composer analyse` e `./vendor/bin/pint --test` nos arquivos tocados;
  - `npm run test:frontend`, `npm run build`;
  - `migrate:rollback`.
- Manual: agendar N1 para a escola A → cancelar → reagendar os mesmos times; remover um time de uma prova agendada; filtro "Já fizeram" lista e permite refazer.
