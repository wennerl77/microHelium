-- =============================================================================
-- FASE FINAL - MARATONA TURING 2026: PROBLEM BANK
-- Carga idempotente das 22 questões (sem dependência de usuário)
-- =============================================================================

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'I01',
    'As fornadas de Turing',
    'Em Bletchley Park, Alan Turing era tão zeloso com sua bebida quente que costumava acorrentar a própria caneca ao aquecedor com um cadeado. Na manhã fria da Grande Final em Ouro Branco, porém, ele destrancou a caneca e se uniu ao mascote PATO na cantina do campus para recepcionar as delegações do IFMG com café coado e pão de queijo quentinho.

Chegaram **N** competidores para o credenciamento, e o PATO prometeu entregar exatamente **K** pães de queijo para cada um. A estufa da cantina já possui **E** unidades prontas, e cada nova fornada assa um tabuleiro inteiro com **F** pães de queijo (não é possível assar frações de uma fornada, mesmo que sobrem unidades ao final). Se o estoque pronto já atender a todos os competidores, não falta nenhum pão de queijo e nenhuma nova fornada é necessária.

Dados **N**, **K**, **E** e **F**, ajude Turing e o PATO a descobrir quantos pães de queijo ainda faltam e qual é o número mínimo de novas fornadas necessárias.',
    'Uma linha com quatro inteiros **N**, **K**, **E** e **F**, representando, respectivamente, o número de competidores, a quantidade de pães de queijo prometida a cada um, os pães de queijo já prontos na estufa e a capacidade de cada nova fornada.',
    'Na primeira linha, imprima quantos pães de queijo faltam além dos já prontos na estufa (`0` caso o estoque atual já seja suficiente). Na segunda linha, imprima o número mínimo de novas fornadas necessárias.',
    '10 3 8 10
',
    '22
3
',
    '- `1 ≤ N, K ≤ 10^4`
- `0 ≤ E ≤ 10^8`
- `1 ≤ F ≤ 10^4`',
    5,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'easy',
    '["maratona-turing", "fase-final", "nivel-1", "iniciante", "matematica"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'I02',
    'Os carimbos de Hopper',
    'Grace Hopper, a lendária almirante da Marinha dos EUA que popularizou o termo *bug* ao encontrar uma mariposa presa nos relés do computador Mark II, foi escalada para conferir as guias de viagem das caravanas de Betim, Ibirité, Ipatinga, Itabirito e Ponte Nova na chegada ao IFMG Ouro Branco. Logo surgiu um impasse: os motoristas mineiros carimbaram as datas no padrão brasileiro, enquanto os marinheiros convidados usaram o padrão estadunidense.

Cada bilhete traz dois inteiros **A** e **B** referentes ao ano não bissexto de 2026, cujos meses de `1` a `12` têm `31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30` e `31` dias, respectivamente. Um par `(dia, mes)` é válido quando `1 ≤ mes ≤ 12` e `1 ≤ dia` não excede os dias daquele mês. No padrão brasileiro (`BR`), lê-se `(A, B)` como `(dia, mes)`; no estadunidense (`EUA`), lê-se `(A, B)` como `(mes, dia)`. O carimbo é classificado como `BR` se for válido apenas no padrão brasileiro, `EUA` se for válido apenas no estadunidense, `AMBIGUA` se for válido em ambos (inclusive quando **A = B** em uma data válida) ou `INVALIDA` se não for válido em nenhum dos dois.

Dados os inteiros **A** e **B** impressos em um bilhete, ajude Grace Hopper a classificar o carimbo.',
    'Uma linha com dois inteiros **A** e **B**, que são os números carimbados no bilhete.',
    'Imprima uma única linha contendo `BR`, `EUA`, `AMBIGUA` ou `INVALIDA`.',
    '24 11
',
    'BR
',
    '- `1 ≤ A, B ≤ 99`',
    5,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'easy',
    '["maratona-turing", "fase-final", "nivel-1", "iniciante", "ad-hoc"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'I03',
    'Os crachás de Ada',
    'Ada Lovelace, célebre por escrever o primeiro algoritmo da história para a Máquina Analítica de Charles Babbage, posicionou-se na portaria do ginásio do IFMG Ouro Branco ao lado do mascote PATO e de uma bandeja de pastéis de angu vindos de Itabirito para auditar os crachás das delegações recém-chegadas.

Cada crachá traz um código sem espaços que é autêntico apenas se tiver exatamente `8` caracteres (posições `1` a `8`) e cumprir quatro regras: as posições `1` a `3` contêm letras maiúsculas (`A`–`Z`); a posição `4` contém um hífen (`-`); as posições `5` a `8` contêm dígitos decimais (`0`–`9`); e o dígito da posição `8` é igual ao resto da divisão por `10` da soma dos valores numéricos dos dígitos nas posições `5`, `6` e `7`.

Dada a lista com os **N** códigos de crachás apresentados na portaria, ajude Ada e o PATO a determinar quantos crachás são autênticos.',
    'A primeira linha contém um inteiro **N**, a quantidade de crachás a serem verificados. As **N** linhas seguintes contêm, cada uma, uma cadeia de caracteres **S** sem espaços, representando o código impresso em um crachá.',
    'Imprima um único inteiro: a quantidade total de crachás autênticos.',
    '5
OBR-2473
PAT-9874
bet-1236
ITA-1239
IPG-12A3
',
    '2
',
    '- `1 ≤ N ≤ 1000`
- `1 ≤ |S| ≤ 20`
- Cada código **S** contém apenas caracteres ASCII visíveis (códigos `33` a `126`), sem espaços.',
    5,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'easy',
    '["maratona-turing", "fase-final", "nivel-1", "iniciante", "ad-hoc"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'I04',
    'Telescópios na serra',
    'Katherine Johnson, a matemática da NASA que calculou à mão as trajetórias da missão Apollo 11 até a Lua, subiu a Serra de Ouro Branco na véspera da Grande Final para guiar uma noite de observação astronômica com o mascote PATO e as equipes de Ouro Preto e Congonhas. Rigorosa com cada casa decimal, ela fez questão de conferir a calibração dos instrumentos trazidos pelos campi.

Estão disponíveis **N** telescópios numerados de `1` a **N**, onde o *i*-ésimo equipamento possui índice de calibração focal **A_i**. Para montar uma estação dupla sem distorção nas imagens, Katherine precisa escolher dois telescópios distintos (em posições `i ≠ j`) cuja diferença absoluta `|A_i - A_j|` seja a menor possível — podendo ser `0` caso existam dois equipamentos com o mesmo índice.

Dados os índices de calibração dos **N** telescópios, ajude Katherine a encontrar a menor diferença absoluta possível entre dois equipamentos escolhidos.',
    'A primeira linha contém um inteiro **N**, a quantidade de telescópios disponíveis. A segunda linha contém **N** inteiros **A_1, A_2, ..., A_N**, que são os índices de calibração focal de cada telescópio.',
    'Imprima um único inteiro: a menor diferença absoluta possível entre os índices de dois telescópios distintos da lista.',
    '5
40 12 85 19 60
',
    '7
',
    '- `2 ≤ N ≤ 10^5`
- `1 ≤ A_i ≤ 10^9`',
    5,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'medium',
    '["maratona-turing", "fase-final", "nivel-1", "iniciante", "vetor"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'I05',
    'O grito cifrado de Joan',
    'Joan Clarke, a brilhante criptoanalista que desvendava comunicações secretas em Bletchley Park na Segunda Guerra Mundial, sentou-se nas arquibancadas do ginásio em Ouro Branco ao lado do mascote PATO para procurar senhas escondidas nos gritos entoados pelas torcidas de Ibirité, Ipatinga e demais campi do IFMG.

Uma palavra-chave **P** está camuflada como subsequência no grito **S** (indexado de `1` a `|S|`) se existem posições `1 ≤ i_1 < i_2 < ... < i_{|P|} ≤ |S|` cujos caracteres em **S**, lidos nessa ordem, formam **P**. Quando **P** ocorre como subsequência de **S**, Joan registra a menor posição final `i_{|P|}` onde **P** se completa; caso contrário, ela registra o maior inteiro `k` (`0 ≤ k < |P|`) tal que os `k` primeiros caracteres de **P** aparecem como subsequência em **S**.

Dados o grito da torcida **S** e a palavra-chave **P**, ajude Joan Clarke e o PATO a analisar a mensagem.',
    'A primeira linha contém a cadeia de caracteres **S**, representando o grito da torcida. A segunda linha contém a cadeia de caracteres **P**, representando a palavra-chave combinada pelo PATO.',
    'Se **P** for subsequência de **S**, imprima `SIM` na primeira linha e, na segunda linha, a menor posição final em **S** (entre `1` e `|S|`) onde **P** se completa. Caso contrário, imprima `NAO` na primeira linha e, na segunda linha, o comprimento do maior prefixo de **P** que aparece como subsequência em **S**.',
    'VAMOPAOQUEIJOTURINGOOB
PATO
',
    'SIM
20
',
    '- `1 ≤ |S|, |P| ≤ 2·10^5`
- **S** e **P** contêm apenas letras maiúsculas do alfabeto inglês (`A`–`Z`), sem espaços.',
    5,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'medium',
    '["maratona-turing", "fase-final", "nivel-1", "iniciante", "string"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'I06',
    'O doce de leite de von Neumann',
    'John von Neumann espantava colegas em Princeton ao resolver séries infinitas de cabeça antes mesmo de terminarem a pergunta, entretendo-se com cálculos mentais até em filas de refeitório. No almoço da Grande Final em Ouro Branco, enquanto aguardava sua tigela de doce de leite trazido pela delegação de Ponte Nova com queijo meia-cura, ele fixou os olhos no número impresso em sua senha.

Todo inteiro **N** maior ou igual a `2` pode ser decomposto como produto de números primos (inteiros maiores que `1` divisíveis apenas por `1` e por si mesmos). Para passar o tempo na fila, von Neumann decidiu determinar quantos fatores primos **distintos** dividem **N** (contando cada primo uma única vez, mesmo que se repita) e qual é o **maior fator primo** de **N**. Por exemplo, como `12 = 2 × 2 × 3`, há `2` fatores primos distintos (`2` e `3`) e seu maior fator primo é `3`.

Dado o inteiro **N**, ajude von Neumann a informar a quantidade de fatores primos distintos e o maior fator primo de **N**.',
    'Uma linha com um inteiro **N**, o número da senha de atendimento.',
    'Na primeira linha, imprima a quantidade de fatores primos distintos de **N**. Na segunda linha, imprima o maior fator primo de **N**.',
    '12
',
    '2
3
',
    '- `2 ≤ N ≤ 10^12`',
    5,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'medium',
    '["maratona-turing", "fase-final", "nivel-1", "iniciante", "matematica"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'I07',
    'As antenas de Hedy Lamarr',
    'Hedy Lamarr, estrela de Hollywood e coinventora do salto em frequência que serviu de base para o Wi-Fi e o Bluetooth, foi convidada a auditar o sinal sem fio das bancadas no ginásio do IFMG Ouro Branco antes da abertura oficial com as delegações.

O ginásio é representado por uma grade de **N** linhas por **M** colunas, onde `.` indica uma mesa, `#` uma pilastra de concreto e um dígito de `1` a `9` uma antena de alcance **d** igual a esse dígito. A partir de sua célula, cada antena propaga sinal em linha reta nas quatro direções cardeais (cima, baixo, esquerda e direita), percorrendo de `1` até **d** células em cada direção. Se a onda encontrar uma pilastra (`#`) ou o limite da grade, ela para imediatamente naquela direção; mesas (`.`) e outras antenas não bloqueiam a passagem do sinal. Apenas células `.` contam como mesas: sem o salto em frequência ativo, uma mesa alcançada pelo sinal de exatamente `1` antena tem conexão estável, e uma mesa alcançada por `2` ou mais antenas sofre interferência.

Dado o mapa do ginásio, ajude Hedy Lamarr a determinar quantas mesas têm conexão estável e quantas sofrem interferência.',
    'A primeira linha contém dois inteiros **N** e **M**, que são, respectivamente, o número de linhas e o de colunas do mapa. Em seguida, há **N** linhas, cada uma com uma cadeia de **M** caracteres pertencentes ao conjunto `{., #, 1, 2, 3, 4, 5, 6, 7, 8, 9}`.',
    'Imprima uma única linha com dois inteiros separados por espaço: a quantidade de mesas (`.`) com conexão estável seguida da quantidade de mesas (`.`) que sofrem interferência.',
    '4 5
.2#..
.....
...3.
.....
',
    '8 1
',
    '- `1 ≤ N, M ≤ 500`
- O mapa contém no máximo `5000` antenas.',
    5,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'medium',
    '["maratona-turing", "fase-final", "nivel-1", "iniciante", "ad-hoc"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'I08',
    'Feira de bottons do PATO',
    'Guido van Rossum, criador da linguagem Python — batizada não por causa de cobras, mas em homenagem ao grupo humorístico britânico *Monty Python* —, encantou-se com o mascote PATO na Grande Final em Ouro Branco e assumiu a feira de souvenirs montada pelas delegações de Betim e Conselheiro Lafaiete.

Acabou de chegar uma caixa com **N** bottons numerados de `1` a **N**, onde o *i*-ésimo botton traz gravado o código numérico de sua edição **A_i**. Para organizar o mostruário e as trocas em dupla, Guido precisa descobrir quantas edições distintas existem na caixa e qual é a quantidade máxima de pares de bottons de mesma edição que podem ser formados, usando cada botton em no máximo um par.

Dados os códigos dos **N** bottons recebidos, ajude Guido a calcular o número de edições distintas e o total máximo de pares idênticos que podem ser montados.',
    'A primeira linha contém um inteiro **N**, a quantidade de bottons na caixa. A segunda linha contém **N** inteiros **A_1, A_2, ..., A_N**, que são os códigos de edição de cada botton.',
    'Imprima dois inteiros separados por um espaço: o número de edições distintas presentes na caixa e a quantidade máxima de pares de bottons de mesma edição que podem ser formados.',
    '8
10 20 10 30 20 10 40 10
',
    '4 3
',
    '- `1 ≤ N ≤ 2·10^5`
- `1 ≤ A_i ≤ 10^9`',
    5,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'medium',
    '["maratona-turing", "fase-final", "nivel-1", "iniciante", "vetor"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'I09',
    'Os apitos de Babbage',
    'Charles Babbage, inventor da Máquina Analítica a vapor, era tão obcecado por cronometragem que certa vez construiu fornos experimentais em Londres apenas para medir o tempo exato de cocção de biscoitos. Na Grande Final em Ouro Branco, encantado com o perfume da cantina do IFMG, ele sincronizou seu relógio de bolso com os dois apitos a vapor da cozinha.

Durante os minutos inteiros de `1` até **T** (inclusive), dois apitos marcam o ritmo da cantina: a cada **A** minutos (`A, 2A, 3A, ...`) soa o apito do café coado fresco, e a cada **B** minutos (`B, 2B, 3B, ...`) soa o apito da fornada de broa de fubá. Babbage quer saber em quantos minutos do intervalo `[1, T]` os dois apitos tocam **simultaneamente** e em quantos minutos toca **pelo menos um** deles (contando uma única vez cada minuto em que ambos coincidem).

Dados **A**, **B** e **T**, ajude Babbage a calcular em quantos minutos os dois apitos soam juntos e em quantos minutos soa ao menos um deles.',
    'Uma linha com três inteiros **A**, **B** e **T**, representando, respectivamente, o intervalo em minutos do café, o intervalo em minutos da broa de fubá e a duração total observada em minutos.',
    'Na primeira linha, imprima a quantidade de minutos entre `1` e **T** (inclusive) em que os dois apitos tocam simultaneamente. Na segunda linha, imprima a quantidade de minutos entre `1` e **T** (inclusive) em que toca pelo menos um dos dois apitos.',
    '4 6 30
',
    '2
10
',
    '- `1 ≤ A, B ≤ 10^9`
- `1 ≤ T ≤ 10^18`',
    5,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'medium',
    '["maratona-turing", "fase-final", "nivel-1", "iniciante", "matematica"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'I10',
    'A fita circular de Zuse',
    'Konrad Zuse, o engenheiro alemão que construiu seus primeiros computadores na sala dos pais perfurando películas descartadas de cinema de 35 mm em vez de papel, trouxe uma leitora mecânica de fita circular para a feira tecnológica da Grande Final em Ouro Branco, atraindo curiosos das delegações de Ipatinga e Ouro Preto.

A fita circular possui **N** quadros numerados de `1` a **N** no sentido horário (depois de **N** vem `1`, e antes de `1` vem **N**), cada um contendo `0` ou `1`. O cabeçote começa no quadro `1` com sentido horário e processa, da esquerda para a direita, uma cadeia **C** de **M** instruções: `A` avança `1` quadro no sentido atual; `G` inverte o sentido atual (entre horário e anti-horário) sem sair do lugar; `P` inverte o estado do quadro atual (`0` vira `1` e `1` vira `0`); `S` avança **K** quadros no sentido atual se o quadro atual contiver `1` (e nada faz se contiver `0`); e `I`, caso o quadro atual contenha `0`, faz a próxima instrução de **C** ser ignorada sem surtir efeito algum — inclusive se ela for outro `I` (se contiver `1` ou se `I` for a última instrução, nada extra ocorre).

Dados a fita inicial **F**, o deslocamento **K** e a sequência **C**, ajude Konrad Zuse a descobrir o quadro final sob o cabeçote e o estado final da fita.',
    'A primeira linha contém três inteiros **N**, **M** e **K**, representando, respectivamente, o número de quadros da fita, o número de instruções e o tamanho do salto. A segunda linha contém uma cadeia binária **F** de comprimento **N** (`0` ou `1`), descrevendo os quadros de `1` a **N**. A terceira linha contém uma cadeia **C** de comprimento **M** formada apenas pelas letras `A`, `G`, `P`, `S` e `I`.',
    'Na primeira linha, imprima um inteiro entre `1` e **N** indicando o quadro sobre o qual o cabeçote termina. Na segunda linha, imprima a cadeia binária de comprimento **N** representando o estado final dos quadros de `1` a **N**.',
    '5 8 12
01001
PASGIPAP
',
    '3
11101
',
    '- `1 ≤ N, M ≤ 2·10^5`
- `1 ≤ K ≤ 10^9`',
    5,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'medium',
    '["maratona-turing", "fase-final", "nivel-1", "iniciante", "ad-hoc"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'I11',
    'Lagoas para o PATO',
    'Radia Perlman, consagrada como a "Mãe da Internet" por criar o protocolo *Spanning Tree* que impediu pacotes de dados de girarem em ciclos infinitos nas redes, saiu para caminhar após uma chuva torrencial na Serra de Ouro Branco. Ao ver poças cristalinas espalhadas pelo gramado da Grande Final, ela decidiu mapear o terreno para lançar a frota de patinhos de borracha do mascote PATO.

O terreno é uma grade de **N** linhas por **M** colunas, onde `.` indica solo seco e `A` indica água. Duas células `A` fazem parte da mesma lagoa quando compartilham um lado diretamente acima, abaixo, à esquerda ou à direita (células que se tocam apenas na diagonal não são conectadas). O tamanho de uma lagoa é o total de células `A` que a compõem; caso não haja água na grade, a quantidade de lagoas e o maior tamanho são ambos `0`.

Dado o mapa do gramado, ajude Radia a determinar quantas lagoas distintas se formaram e qual é o tamanho da maior delas.',
    'A primeira linha contém dois inteiros **N** e **M**, que são, respectivamente, o número de linhas e o número de colunas do mapa. Cada uma das próximas **N** linhas contém uma sequência de **M** caracteres (`.` ou `A`), sem espaços, descrevendo o terreno.',
    'Imprima dois inteiros separados por um espaço: a quantidade total de lagoas distintas e o número de células da maior lagoa (`0 0` se não houver água).',
    '4 5
AA..A
AA..A
..AA.
...A.
',
    '3 4
',
    '- `1 ≤ N, M ≤ 1000`
- A grade contém apenas os caracteres `.` e `A`.',
    8,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'hard',
    '["maratona-turing", "fase-final", "nivel-1", "iniciante", "matriz"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'I12',
    'Balanço energético',
    'Dennis Ritchie, criador da linguagem C e co-criador do Unix — célebre por sua aversão a qualquer desperdício de recursos —, instalou um sensor no ginásio da Grande Final em Ouro Branco para medir a vibração das bancadas de Ibirité, Congonhas e demais campi a cada aparição do mascote PATO.

Em cada um dos **N** minutos consecutivos de prova (numerados de `1` a **N**), o medidor registrou o saldo líquido de energia **A_i**, que pode ser positivo, zero ou negativo. Minimalista até nos relatórios, Dennis quer escolher um intervalo contínuo e não vazio de minutos `[L, R]` (`1 ≤ L ≤ R ≤ N`) cuja soma `A_L + A_{L+1} + ... + A_R` seja a maior possível.

Dados os saldos registrados nos **N** minutos, ajude Dennis Ritchie a determinar a maior soma possível em um intervalo contínuo não vazio.',
    'A primeira linha contém um inteiro **N**, a quantidade de minutos monitorados. A segunda linha contém **N** inteiros **A_1, A_2, ..., A_N**, que são os saldos de energia medidos em cada minuto, em ordem cronológica.',
    'Imprima um único inteiro: a maior soma possível de um trecho contínuo não vazio da sequência.',
    '8
-2 5 -1 6 -8 4 3 -2
',
    '10
',
    '- `1 ≤ N ≤ 2·10^5`
- `-10^9 ≤ A_i ≤ 10^9`',
    5,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'hard',
    '["maratona-turing", "fase-final", "nivel-1", "iniciante", "vetor"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'T01',
    'O duelo de Shannon',
    'Claude Shannon, pioneiro das máquinas jogadoras de xadrez e famoso por pedalar de monociclo fazendo malabarismos pelos corredores do Bell Labs, resolveu arbitrar um duelo rápido de cartões entre as equipes **A** e **B** logo após o feijão tropeiro do almoço na Grande Final em Ouro Branco.

As duas equipes iniciam o duelo com `0` pontos e sequência de vitórias consecutivas igual a `0`. Na *i*-ésima rodada, **A** joga um cartão **X_i** e **B** joga simultaneamente um cartão **Y_i**: se **X_i = Y_i**, há empate na rodada, ninguém pontua e as sequências de ambas as equipes são zeradas. Caso contrário, vence a rodada quem jogou o maior valor: a equipe vencedora soma `1` ponto base, soma `2` pontos extras de quebra se a sequência da adversária era maior ou igual a `3` antes da rodada, aumenta sua própria sequência em `1` (somando mais `1` ponto de embalo se essa nova sequência for maior ou igual a `3`) e zera a sequência da adversária.

Dados os cartões jogados nas **N** rodadas, ajude Claude Shannon a calcular o placar final e anunciar o resultado do duelo.',
    'A primeira linha contém um inteiro **N**, o número de rodadas. Cada uma das **N** linhas seguintes contém dois inteiros **X_i** e **Y_i**, os valores jogados respectivamente pelas equipes **A** e **B** na *i*-ésima rodada.',
    'Na primeira linha, imprima dois inteiros separados por espaço: a pontuação final da equipe **A** e a pontuação final da equipe **B**. Na segunda linha, imprima `A` se a equipe **A** tiver mais pontos, `B` se a equipe **B** tiver mais pontos ou `EMPATE` se ambas terminarem com a mesma pontuação.',
    '6
10 5
8 3
7 6
9 2
4 5
6 6
',
    '6 3
A
',
    '- `1 ≤ N ≤ 10^5`
- `1 ≤ X_i, Y_i ≤ 1000`',
    5,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'easy',
    '["maratona-turing", "fase-final", "nivel-2", "tecnico", "ad-hoc"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'T02',
    'Os bilhetes de Noether',
    'Emmy Noether revolucionou a álgebra moderna e a física ao demonstrar que toda simetria esconde uma lei de conservação, debatendo teoremas em caminhadas tão empolgadas que seus grampos de cabelo ficavam pelo caminho. Em visita à Grande Final em Ouro Branco, diante da rifa solidária de uma cesta de queijos artesanais da serra organizada pelos estudantes do IFMG, ela enxergou uma elegante simetria nos canhotos.

A rifa possui **N** bilhetes numerados com todos os inteiros de `1` até **N** e utiliza uma chave inteira positiva **K**. Dois bilhetes distintos `(a, b)`, com `1 ≤ a < b ≤ N`, formam um **par simétrico** quando a soma `a + b` é um múltiplo exato de **K** (resto `0` na divisão por **K**). Cada par é contado uma única vez com `a < b`, e nenhum bilhete forma par consigo mesmo.

Dados o total de bilhetes **N** e a chave **K**, ajude Noether a determinar quantos pares simétricos distintos existem na rifa.',
    'Uma linha com dois inteiros **N** e **K**, representando, respectivamente, a quantidade de bilhetes numerados de `1` a **N** e o valor da chave de divisibilidade.',
    'Imprima um único inteiro: a quantidade total de pares `(a, b)` com `1 ≤ a < b ≤ N` tais que `a + b` é múltiplo de **K**.',
    '7 4
',
    '5
',
    '- `2 ≤ N ≤ 10^9`
- `1 ≤ K ≤ 2·10^5`',
    5,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'medium',
    '["maratona-turing", "fase-final", "nivel-2", "tecnico", "matematica"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'T03',
    'Listagens de Margaret',
    'Margaret Hamilton, engenheira-chefe do software de bordo da missão Apollo 11 — eternizada na clássica fotografia ao lado de uma pilha de listagens impressas da sua própria altura —, visitou a central de logística da Grande Final em Ouro Branco e achou o acúmulo de pastas de entrega de balões do mascote PATO alto demais até para os padrões da NASA.

Para compactar a papelada dos campi do IFMG, Margaret montou uma bancada vertical inicialmente vazia que recebe **N** pastas uma a uma, sempre depositadas no topo. A *i*-ésima pasta chega com nível inteiro **A_i**; logo após ser colocada no topo, se houver ao menos duas pastas na bancada e as duas do topo tiverem o mesmo nível `X`, ambas se fundem em uma única pasta de nível `X + 1` no topo. Essa fusão repete-se em cascata enquanto as duas pastas do topo tiverem níveis iguais, antes que a próxima pasta da fila seja colocada.

Dada a sequência de níveis das **N** pastas recebidas, ajude Margaret a determinar quantas pastas restarão na bancada ao final do processo e quais serão os seus níveis, da base para o topo.',
    'A primeira linha contém um inteiro **N**, a quantidade de pastas recebidas. A segunda linha contém **N** inteiros **A_1, A_2, ..., A_N**, que são os níveis de cada pasta na ordem em que chegam à bancada.',
    'Na primeira linha, imprima um inteiro **K**, a quantidade de pastas restantes na bancada ao final. Na segunda linha, imprima **K** inteiros separados por espaço representando os níveis das pastas finais, em ordem da base para o topo.',
    '4
3 2 1 1
',
    '1
4
',
    '- `1 ≤ N ≤ 2·10^5`
- `1 ≤ A_i ≤ 10^9`',
    5,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'medium',
    '["maratona-turing", "fase-final", "nivel-2", "tecnico", "estruturas"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'T04',
    'O painel de Hamming',
    'Richard Hamming, criador dos célebres códigos corretores de erros no Bell Labs, admirava em Ouro Branco um painel quadrado de azulejos de pedra-sabão esculpido por artesãos de Congonhas e Ouro Preto a pedido do mascote PATO, enquanto a oficina anotava cada rotação e espelhamento aplicados à peça.

O painel é uma matriz de **N** linhas (de `1` a **N**, de cima para baixo) por **N** colunas (de `1` a **N**, da esquerda para a direita). A partir da disposição inicial, executa-se da esquerda para a direita uma cadeia **S** de **Q** comandos sobre o painel atual: `D` gira o painel `90°` no sentido horário, levando `(i, j)` para `(j, N + 1 - i)`; `E` gira `90°` no sentido anti-horário, levando `(i, j)` para `(N + 1 - j, i)`; `H` espelha horizontalmente (inverte as colunas), levando `(i, j)` para `(i, N + 1 - j)`; e `V` espelha verticalmente (inverte as linhas), levando `(i, j)` para `(N + 1 - i, j)`.

Dados o painel inicial e a sequência de **Q** comandos, ajude Richard Hamming a determinar a disposição final do painel.',
    'A primeira linha contém dois inteiros **N** e **Q**, que são, respectivamente, a dimensão do painel e a quantidade de comandos. As **N** linhas seguintes contêm **N** inteiros cada, os valores **A_ij** inicialmente na linha **i** e coluna **j**. A última linha contém uma cadeia **S** de comprimento **Q**, formada apenas pelos caracteres `D`, `E`, `H` e `V`.',
    'Imprima **N** linhas, cada uma contendo **N** inteiros separados por espaço, representando o estado final do painel após todos os **Q** comandos.',
    '3 2
1 2 3
4 5 6
7 8 9
DH
',
    '1 4 7
2 5 8
3 6 9
',
    '- `1 ≤ N ≤ 500`
- `1 ≤ Q ≤ 2·10^5`
- `1 ≤ A_ij ≤ 10^6`',
    5,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'medium',
    '["maratona-turing", "fase-final", "nivel-2", "tecnico", "ad-hoc"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'G01',
    'Os volumes de Knuth',
    'Donald Knuth, autor da monumental série *The Art of Computer Programming* e famoso por premiar com cheques de US$ 2,56 quem encontra qualquer falha em seus livros, foi convidado a supervisionar a edição especial dos anais da Grande Final em Ouro Branco, reunindo crônicas dos campi do IFMG e ilustrações do mascote PATO.

Os anais contam com **N** capítulos numerados em sequência de `1` a **N**, onde o *i*-ésimo capítulo possui **A_i** páginas. Knuth precisa dividir todos os capítulos em **no máximo K** volumes não vazios, mantendo rigorosamente a ordem original e sem partir nenhum capítulo ao meio — isto é, cada volume recebe um bloco contínuo de capítulos consecutivos. Para que nenhum exemplar entorte a prateleira, ele deseja minimizar a quantidade de páginas do volume mais grosso da coleção.

Dados o total de capítulos **N**, o limite **K** de volumes e o número de páginas de cada capítulo, ajude Knuth a determinar a menor soma máxima de páginas possível em um volume.',
    'A primeira linha contém dois inteiros **N** e **K**, que são, respectivamente, a quantidade de capítulos e o número máximo de volumes permitidos. A segunda linha contém **N** inteiros **A_1, A_2, ..., A_N**, que representam o número de páginas de cada capítulo na ordem de publicação.',
    'Imprima um único inteiro: a menor quantidade máxima de páginas possível para o volume mais volumoso da divisão.',
    '5 3
7 2 5 10 8
',
    '14
',
    '- `1 ≤ K ≤ N ≤ 2·10^5`
- `1 ≤ A_i ≤ 10^9`',
    8,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'medium',
    '["maratona-turing", "fase-final", "nivel-3", "graduacao", "vetor"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'G02',
    'Placar dinâmico de Tarjan',
    'Robert Tarjan, vencedor do Prêmio Turing e lendário arquiteto de algoritmos enxutos, assumiu a auditoria em tempo real do painel eletrônico da Grande Final em Ouro Branco. Enquanto o mascote PATO corre entre os corredores entregando balões às delegações de Betim, Ponte Nova e demais campi do IFMG, Tarjan exige que cada estatística pedida pelo locutor seja respondida sem um único milissegundo de desperdício.

O salão conta com **N** bancadas alinhadas e numeradas de `1` a **N**, que iniciam a competição com pontuações **A_1, A_2, ..., A_N**. Ao longo da prova ocorrem **Q** eventos em ordem cronológica: um evento `1 P X` registra um ajuste na bancada **P**, somando o inteiro **X** (positivo, zero ou negativo) à sua pontuação atual; já um evento `2 L R` consulta a soma total das pontuações atuais das bancadas situadas no intervalo contínuo de **L** até **R**, inclusive.

Dadas as pontuações iniciais das **N** bancadas e a sequência de **Q** eventos, ajude Tarjan a responder com exatidão a cada consulta de intervalo realizada.',
    'A primeira linha contém dois inteiros **N** e **Q**, que são, respectivamente, o número de bancadas e a quantidade de eventos. A segunda linha contém **N** inteiros **A_1, A_2, ..., A_N**, representando a pontuação inicial de cada bancada. Cada uma das próximas **Q** linhas descreve um evento no formato `1 P X` (somar **X** à pontuação da bancada **P**) ou `2 L R` (consultar a soma atual da bancada **L** até a bancada **R**, inclusive).',
    'Para cada evento do tipo `2 L R`, imprima uma linha contendo a soma atual das pontuações das bancadas de **L** até **R**.',
    '5 5
10 20 30 40 50
2 1 3
1 2 15
2 1 3
1 4 -10
2 2 5
',
    '60
75
145
',
    '- `1 ≤ N, Q ≤ 2·10^5`
- `-10^9 ≤ A_i, X ≤ 10^9`
- `1 ≤ P ≤ N`
- `1 ≤ L ≤ R ≤ N`
- Há pelo menos um evento do tipo `2`.',
    8,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'hard',
    '["maratona-turing", "fase-final", "nivel-3", "graduacao", "estruturas"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'G03',
    'O cupom de Dijkstra',
    'Edsger Dijkstra, célebre pioneiro da computação que declarou guerra ao comando `goto` em nome de trajetos bem estruturados, está percorrendo as estradas serranas de Minas rumo à Grande Final em Ouro Branco. Antes de partir, ele recebeu da organização um cupom VIP estampado com o mascote PATO, válido para acelerar um único trecho entre os campi do IFMG.

A malha rodoviária interliga **N** campi numerados de `1` a **N** por meio de **M** estradas de mão dupla; cada estrada conecta diretamente dois campi **U** e **V** nos dois sentidos e demanda **W** minutos de viagem. Partindo do campus `1` rumo ao campus-sede **N**, Dijkstra pode usar o cupom **no máximo uma vez** em todo o trajeto: ao aplicá-lo em uma estrada de duração **W**, aquela travessia passa a custar `⌊W / 2⌋` minutos (divisão inteira arredondada para baixo). Podem existir múltiplas estradas entre um mesmo par de campi.

Dada a malha rodoviária entre os campi, ajude Dijkstra a encontrar o menor tempo total em minutos para ir do campus `1` ao campus **N** usando o cupom no máximo uma vez, ou informe `-1` se for impossível chegar.',
    'A primeira linha contém dois inteiros **N** e **M**, que são, respectivamente, o número de campi e a quantidade de estradas. Cada uma das próximas **M** linhas contém três inteiros **U**, **V** e **W**, indicando uma estrada de mão dupla entre os campi **U** e **V** com tempo de travessia **W** minutos.',
    'Imprima um único inteiro: o menor tempo total em minutos para viajar do campus `1` ao campus **N** usando o cupom no máximo uma vez, ou `-1` se não existir caminho entre eles.',
    '5 5
1 2 4
2 3 4
3 5 4
1 4 1
4 5 15
',
    '8
',
    '- `2 ≤ N ≤ 10^5`
- `0 ≤ M ≤ 2·10^5`
- `1 ≤ U, V ≤ N`, com `U ≠ V`
- `1 ≤ W ≤ 10^9`',
    8,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'hard',
    '["maratona-turing", "fase-final", "nivel-3", "graduacao", "grafo"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'G04',
    'A revanche de Newton',
    'Na etapa local da Maratona, o disparo de canhão de Sir Isaac Newton no alto da Serra de Ouro Branco foi resolvido tão depressa pelas equipes do IFMG que o físico inglês quase engasgou com seu chá e sua fatia de rocambole mineiro. Decidido a defender a reputação de quem formulou o cálculo antes dos vinte e cinco anos, Newton voltou ao campus com uma bancada de pêndulos para um desafio puramente aritmético.

A bancada contém **N** pêndulos numerados de `1` a **N**, onde o *i*-ésimo pêndulo oscila com período inteiro **A_i**. Considere todos os pares de índices `(i, j)` com `1 ≤ i < j ≤ N`: o par `(i, j)` entra em **ressonância harmônica** quando **A_i** divide exatamente **A_j** ou **A_j** divide exatamente **A_i** (inclusive quando **A_i = A_j**). Além disso, a **sintonia** de um par `(i, j)` é o maior inteiro positivo que divide simultaneamente **A_i** e **A_j**, mesmo que nenhum dos dois divida o outro.

Dados **N** e os períodos dos pêndulos, ajude Newton a encontrar o número total de pares em ressonância harmônica e a maior sintonia possível entre dois pêndulos distintos.',
    'A primeira linha contém um inteiro **N**, a quantidade de pêndulos. A segunda linha contém **N** inteiros **A_1, A_2, ..., A_N**, que são os períodos de cada pêndulo.',
    'Na primeira linha, imprima a quantidade de pares `(i, j)` com `1 ≤ i < j ≤ N` em ressonância harmônica. Na segunda linha, imprima a maior sintonia possível entre todos os pares `(i, j)` com `1 ≤ i < j ≤ N`.',
    '4
4 6 4 12
',
    '4
6
',
    '- `2 ≤ N ≤ 2·10^5`
- `1 ≤ A_i ≤ 2·10^5`',
    5,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'medium',
    '["maratona-turing", "fase-final", "nivel-3", "graduacao", "matematica"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'G05',
    'A assinatura de Liskov',
    'Barbara Liskov, vencedora do Prêmio Turing e pioneira na abstração de dados — célebre pelo princípio de substituição que impede subclasses rebeldes de quebrarem sistemas inteiros —, acompanhou a Grande Final em Ouro Branco e descobriu que o mascote PATO autenticava com um carimbo triplo os pacotes da rede entre Ouro Branco e Conselheiro Lafaiete.

Cada pacote carrega uma cadeia **S** de letras minúsculas, indexada de `1` a `|S|`. Uma substring contígua não vazia **T** de comprimento **L** é uma **assinatura válida** se aparece simultaneamente no início de **S** (como prefixo, começando em `1`), no final de **S** (como sufixo, começando em `|S| - L + 1`) e em pelo menos uma posição **estritamente interna** — isto é, começando em algum índice `i` com `2 ≤ i ≤ |S| - L` (mesmo que essa ocorrência interna se sobreponha parcialmente ao prefixo ou ao sufixo).

Dada a cadeia **S** transmitida pelo PATO, ajude Barbara Liskov a encontrar a maior assinatura válida presente no pacote, ou informe caso nenhuma exista.',
    'Uma única linha contendo a cadeia **S**, formada apenas por letras minúsculas do alfabeto inglês (`a`–`z`), sem espaços.',
    'Imprima uma única linha contendo a maior substring não vazia que seja uma assinatura válida de **S**. Caso não exista nenhuma assinatura válida, imprima `NAO`.',
    'patonopatoopato
',
    'pato
',
    '- `3 ≤ |S| ≤ 5·10^5`
- **S** contém apenas letras minúsculas (`a`–`z`).',
    8,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'hard',
    '["maratona-turing", "fase-final", "nivel-3", "graduacao", "string"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    'G06',
    'A estratégia de Bellman e Torvalds',
    'Richard Bellman, pai do princípio da otimalidade, e Linus Torvalds, criador do Linux e do Git — sempre implacável contra *commits* apressados —, juntaram forças para encarar a bateria de 5 horas de problemas preparada pelo mascote PATO na Grande Final em Ouro Branco, dosando código pesado, cafés expresso e pães de queijo quentinhos.

A prova tem **N** rodadas consecutivas (de `1` a **N**); a dupla inicia antes da rodada `1` com fadiga `f = 0` (sem *sprint* anterior) e deve manter a fadiga sempre no intervalo `0 ≤ f ≤ K`. Na *i*-ésima rodada, escolhe-se exatamente uma ação: **ritmo constante**, que soma **A_i** pontos e muda a fadiga para `f + 1` (válido se `f + 1 ≤ K`); ***sprint* de expresso**, que soma **B_i** pontos e muda a fadiga para `f + 2` (válido se `f + 2 ≤ K` e a rodada `i - 1` **não** foi um *sprint*); ou **pausa do pão de queijo**, que soma **C_i** pontos e reduz a fadiga para `max(0, f - D)`. Os valores **A_i**, **B_i** e **C_i** podem ser positivos, nulos ou negativos, e ao fim da rodada **N** a fadiga pode ter qualquer valor entre `0` e **K**.

Dados os parâmetros de fadiga e as pontuações das três ações em cada rodada, ajude Bellman e Torvalds a determinar a maior pontuação total possível ao final das **N** rodadas.',
    'A primeira linha contém três inteiros **N**, **K** e **D**, representando, respectivamente, o número de rodadas, o limite máximo de fadiga e a recuperação de fadiga por pausa. Em seguida, há **N** linhas, cada uma contendo três inteiros **A_i**, **B_i** e **C_i**, correspondentes às pontuações do ritmo constante, do *sprint* de expresso e da pausa do pão de queijo na *i*-ésima rodada.',
    'Imprima uma única linha com um inteiro: a maior pontuação total possível ao final das **N** rodadas.',
    '3 2 1
6 10 0
4 5 1
3 20 0
',
    '27
',
    '- `1 ≤ N ≤ 5·10^4`
- `2 ≤ K ≤ 8`
- `1 ≤ D ≤ K`
- `-10^9 ≤ A_i, B_i, C_i ≤ 10^9`',
    8,
    256,
    'Maratona Turing 2026 - Fase Final',
    NULL,
    'hard',
    '["maratona-turing", "fase-final", "nivel-3", "graduacao", "programacao-dinamica"]',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    input_description = VALUES(input_description),
    output_description = VALUES(output_description),
    sample_input = VALUES(sample_input),
    sample_output = VALUES(sample_output),
    notes = VALUES(notes),
    time_limit = VALUES(time_limit),
    memory_limit = VALUES(memory_limit),
    source = VALUES(source),
    difficulty = VALUES(difficulty),
    tags = VALUES(tags),
    is_active = 1,
    updated_at = NOW();

