# Implementar Modo Revelação do placar estilo SBC/BOCA

**Slug:** `icpc-boca-scoreboard-resolver`
**Status:** `done`
**Created:** 2026-11-27
**Reviewed:** 2026-11-27

---

## Context

Nas maratonas de programação da SBC / Maratona Mineira (usando BOCA/ICPC Resolver), a cerimônia de encerramento revela o placar congelado com emoção: começando pela última equipe da lista que possui submissões pendentes (`?`), cada pressionar de botão revela passo a passo as submissões ocultas; quando um problema tem múltiplas submissões no congelamento, cada clique decrementa uma tentativa até revelar o veredito final e, em caso de acerto que faça a equipe subir de posição, anima a subida da equipe ultrapassando os concorrentes acima.

> **Premissa registrada:** Para evitar vazamento de resultados antes da cerimônia e garantir performance instantânea (sem round-trips HTTP por clique), a rota do Modo Revelação (`/scoreboard/resolver`) será restrita a usuários staff (`admin`, `judge`, `staff`), recebendo um único payload JSON pré-calculado no servidor e executando toda a máquina de estados e animações FLIP 100% em memória no navegador.

## Problem

O sistema atualmente possui apenas um botão de "Revelar placar" que descongela tudo instantaneamente de uma vez, sem modo de revelação gradual, manual e animado estilo SBC/BOCA para projeção em telão.

## Expected outcome

Staff/organização consegue abrir o "Modo Revelação" em tela de telão, avançar manualmente (botão ou `Espaço`/`Enter`/`→`) revelando uma submissão pendente por vez de baixo para cima na tabela, vendo a contagem regressiva em células com múltiplas submissões, o veredito final (`AC`/`WA`), a animação da equipe subindo de posição quando ultrapassa concorrentes, e ao final publicar o placar oficial.

## Acceptance criteria

- [ ] AC-1: Rota `GET /scoreboard/resolver` acessível apenas para staff (`admin`, `judge`, `staff`); competidores e visitantes anônimos recebem `403` ou redirecionamento de autenticação.
- [ ] AC-2: O servidor carrega os runs do contest em uma única consulta, calcula o estado inicial congelado (idêntico ao `FrozenScoreboard`) e anexa a fila ordenada de `pending_runs` por célula `(user_id, problem_id)` respeitando as regras ICPC (para no primeiro AC).
- [ ] AC-3: A interface seleciona sempre a **última equipe** da classificação atual (de baixo para cima) que ainda possua alguma célula pendente (`pending > 0`), destacando a equipe e a célula ativa.
- [ ] AC-4: Cada acionamento manual (botão "Próxima revelação" ou teclas `Espaço`/`Enter`/`ArrowRight`) consome **uma** submissão pendente: se houver mais submissões naquela célula, decrementa o contador de pendentes mantendo o estado pendente; ao chegar na última (ou no AC), revela o resultado final (`AC` com balão/tempo ou `-tentativas` em vermelho).
- [ ] AC-5: Quando um `AC` altera a pontuação da equipe e a faz ganhar posições, a tabela reordena usando os critérios de desempate ICPC (`problems_solved DESC`, `total_time ASC`, `last_solved_time ASC`) com animação suave (FLIP `translateY`) movendo a equipe para cima e mantendo a equipe ativa visível na tela.
- [ ] AC-6: Após a movimentação, o cursor continua na última equipe da lista atualizada que ainda tenha pendências, até todas as células serem reveladas.
- [ ] AC-7: Botão de reiniciar simulação local e botão final para publicar o placar oficial (`unfreeze`) estão disponíveis na interface, além de link de acesso em `/scoreboard` e `/backend/contest/{contest}/operations` para staff quando congelado.

---

## Technical approach

Criar `ScoreboardResolverController` para montar o snapshot inicial congelado + fila de `pending_runs` em uma única query e renderizar `scoreboard-resolver.blade.php` acoplado a um módulo Vanilla JS/TS (`resources/js/ui/resolver.js`) que executa a máquina de estados em memória e anima reordenações via técnica FLIP (`getBoundingClientRect()` + CSS `transform`).

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `app/Http/Controllers/ScoreboardResolverController.php` | new | Preparar dados congelados + `pending_runs` por célula para o Resolver |
| `routes/web.php` | modify | Registrar `GET /scoreboard/resolver` protegido por `auth` e `role:admin,judge,staff` |
| `resources/views/scoreboard-resolver.blade.php` | new | View de telão do Modo Revelação |
| `resources/js/ui/resolver.js` | new | Máquina de estados passo-a-passo, atalhos de teclado e animação FLIP |
| `resources/js/app.js` / `resources/css/scoreboard.css` | modify | Inicializar resolver e estilos de destaque/transição FLIP |
| `resources/views/scoreboard.blade.php` | modify | Adicionar botão "Modo Revelação" visível apenas para staff quando congelado |
| `resources/views/backend/contest-operations.blade.php` | modify | Adicionar atalho "Abrir Modo Revelação" |
| `tests/Feature/ScoreboardResolverTest.php` | new | Testar autorização, payload inicial e ordem dos `pending_runs` |

**Key decisions:**

| Decision | Alternative | Reason |
|----------|-------------|--------|
| Estado e animações 100% no cliente após carga única | Requisição AJAX por clique | Performance instantânea no telão (padrão SBC/BOCA) sem risco de latência de rede |
| Animação via FLIP (`transform: translateY`) | Re-renderização sem transição | Permite animação fluida a 60fps em GPU mesmo com 50+ equipes |

---

## Implementation steps

- Criar `ScoreboardResolverController` reutilizando `FrozenScoreboard::cutoffSeconds()`, `ContestClock`, `Score::reduceCell()` e `ScoreboardRanking::apply()` para construir o estado inicial e `pending_runs`.
- Registrar a rota `GET /scoreboard/resolver` em `routes/web.php`.
- Implementar `resources/js/ui/resolver.js` com busca da última equipe pendente, revelação unitária de `pending_runs`, recálculo de ranking ICPC e animação FLIP.
- Criar `resources/views/scoreboard-resolver.blade.php` e adicionar estilos em `scoreboard.css`.
- Adicionar links de entrada em `scoreboard.blade.php` e `backend/contest-operations.blade.php`.
- Escrever testes feature em `tests/Feature/ScoreboardResolverTest.php` e rodar `npm run build` + PHPUnit + PHPStan + Pint.

## Out of scope

- Alteração automática do banco de dados a cada passo da animação (o estado oficial só muda quando o staff confirma a publicação/`unfreeze`).

## Done criteria

`ScoreboardResolverTest` passa, `npm run build` compila sem erros, e a revelação passo-a-passo funciona manualmente de baixo para cima com animação de subida de posição.
