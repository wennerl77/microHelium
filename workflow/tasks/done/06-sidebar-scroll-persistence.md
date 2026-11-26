# Sidebar mantém a posição do scroll entre páginas

**Slug:** `06-sidebar-scroll-persistence`
**Status:** `done`
**Created:** 2026-11-25
**Reviewed:** 2026-11-25

---

## Context

A navegação é feita em Blade, e cada item da sidebar é um `<a href>` comum. Cada clique recarrega o documento inteiro. A sidebar (`resources/views/layouts/app.blade.php:24-293`) tem altura `100dvh` (`resources/css/app.css:262`). Quem rola é o `<nav class="flex-1 overflow-y-auto py-4">` interno (linha 30), não a janela.

## Problem

Ao clicar em qualquer item, a sidebar volta para o topo. Para admins com menu longo, isso obriga a rolar de novo a cada navegação. O scroll restoration do navegador só atua na janela e só em voltar/avançar. O projeto não guarda essa posição em lugar nenhum (não há `sessionStorage` em `resources/js`).

## Expected outcome

A sidebar abre na página nova exatamente na posição em que o usuário deixou, sem salto visível.

## Acceptance criteria

- [ ] AC-1: Rolar a sidebar até um item no fim da lista (ex.: Administração → Submissões) e clicar nele: a próxima página abre com a sidebar na mesma posição.
- [ ] AC-2: Sem "pulo" visual: a posição é aplicada antes da primeira pintura da sidebar.
- [ ] AC-3: Com o storage indisponível (aba privada ou dados bloqueados), a página funciona normalmente, só não restaura, e não há erro no console.
- [ ] AC-4: Sem posição salva (primeira visita), o item ativo é rolado para ficar visível (`block: 'nearest'`).
- [ ] AC-5: No mobile, a sidebar em off-canvas continua abrindo e fechando normalmente.

---

## Technical approach

Guardar o `scrollTop` do `<nav>` em `sessionStorage`, com throttle no `scroll` e gravação final no `pagehide`. A restauração é feita por um script inline com nonce, colocado logo após o `</nav>` para rodar antes da pintura. A lógica fica num módulo pequeno que pode ser testado.

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `resources/views/layouts/app.blade.php` | modify | `id="sidebar-nav"` no `<nav>` + script inline de restauração com `@cspNonce` |
| `resources/js/ui/sidebar-scroll.js` | new | `saveSidebarScroll(el, storage)`, `restoreSidebarScroll(el, storage)`, chave `microhelium.sidebar-scroll` |
| `resources/js/ui.js` | modify | Liga os listeners `scroll` (throttle com `requestAnimationFrame`) e `pagehide` |
| `tests/Frontend/sidebar-scroll.test.js` | new | Salvar e restaurar, storage que lança exceção, ausência de valor |

**Key decisions:**

| Decision | Alternative | Reason |
|----------|-------------|--------|
| `sessionStorage` | `localStorage` | É por aba: abas diferentes não brigam pela posição, e uma aba nova começa limpa |
| Script inline logo após o `</nav>` | Restaurar em `ui.js` (módulo deferido) | O módulo Vite roda depois da pintura, e o usuário veria o salto |
| Navegação continua com recarga completa | Transformar a sidebar em SPA/Turbo | Mudança enorme para um problema pequeno |

---

## ⚠️ Pontos críticos

1. **CSP:** o projeto tem CSP rígida (ver `tests/Feature/SecurityHeadersTest.php`). Um script inline **sem** `@cspNonce` é bloqueado e falha em silêncio. O script novo precisa usar o mesmo atributo de nonce que os outros scripts inline das views. Conferir no console que não aparece violação.
2. **Storage pode lançar exceção:** todo `getItem`/`setItem` dentro de try/catch, tanto no script inline quanto no módulo. Valor inválido (não numérico ou negativo) é ignorado.
3. **O script inline duplica um pouco da lógica do módulo:** mantê-lo mínimo (ler chave → `parseInt` → aplicar) e usar a mesma chave. A constante fica documentada nos dois lugares com um comentário cruzado.
4. **Não restaurar na janela:** só no `#sidebar-nav`. Não mexer no scroll da página principal.
5. **Layouts sem sidebar:** `auth.blade.php` e `errors/layout.blade.php` não têm sidebar. O módulo tem que sair sem erro quando `#sidebar-nav` não existe.
6. **Task 11 (menus agrupados):** a sidebar vai crescer. O `id` do `<nav>` não pode mudar, e o comportamento precisa continuar com os novos grupos.

---

## Implementation steps

1. Criar `resources/js/ui/sidebar-scroll.js` com as funções puras.
2. Em `app.blade.php`:
   - colocar `id="sidebar-nav"`;
   - adicionar o script inline mínimo com nonce logo após o `</nav>`;
   - adicionar o fallback `scrollIntoView` do item `aria-current="page"` quando não houver valor.
3. Em `ui.js`, importar o módulo e ligar os listeners.
4. Escrever o teste frontend; rodar a suíte e conferir manualmente nos dois temas e no mobile.

## Out of scope

- Manter o estado aberto/fechado de grupos (não há grupos colapsáveis hoje).
- Persistir o scroll da página principal.

## Done criteria

- `tests/Frontend/sidebar-scroll.test.js` passa.
- `npm run test:frontend`, `npm run build` e `php artisan test` passam (inclusive `SecurityHeadersTest`).
- Manual: como admin, rolar até o fim da sidebar, clicar num item e ver que a posição se mantém; sem erro de CSP no console.
