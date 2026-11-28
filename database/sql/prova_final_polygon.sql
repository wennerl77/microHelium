-- FASE FINAL - MARATONA TURING 2026: POLYGON EXERCISES (rascunhos)
-- Requer @prova_owner_id (definido por ProvaPolygonSeeder).

DELETE FROM polygon_exercises WHERE short_name IN ('I01', 'I02', 'I03', 'I04', 'I05', 'I06', 'I07', 'I08', 'I09', 'I10', 'I11', 'I12', 'T01', 'T02', 'T03', 'T04', 'G01', 'G02', 'G03', 'G04', 'G05', 'G06');

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'As fornadas de Turing',
    'I01',
    'i01_as_fornadas_de_turing',
    5,
    256,
    1024,
    'Em Bletchley Park, Alan Turing era tão zeloso com sua bebida quente que costumava acorrentar a própria caneca ao aquecedor com um cadeado. Na manhã fria da Grande Final em Ouro Branco, porém, ele destrancou a caneca e se uniu ao mascote PATO na cantina do campus para recepcionar as delegações do IFMG com café coado e pão de queijo quentinho.

Chegaram **N** competidores para o credenciamento, e o PATO prometeu entregar exatamente **K** pães de queijo para cada um. A estufa da cantina já possui **E** unidades prontas, e cada nova fornada assa um tabuleiro inteiro com **F** pães de queijo (não é possível assar frações de uma fornada, mesmo que sobrem unidades ao final). Se o estoque pronto já atender a todos os competidores, não falta nenhum pão de queijo e nenhuma nova fornada é necessária.

Dados **N**, **K**, **E** e **F**, ajude Turing e o PATO a descobrir quantos pães de queijo ainda faltam e qual é o número mínimo de novas fornadas necessárias.',
    'Uma linha com quatro inteiros **N**, **K**, **E** e **F**, representando, respectivamente, o número de competidores, a quantidade de pães de queijo prometida a cada um, os pães de queijo já prontos na estufa e a capacidade de cada nova fornada.',
    'Na primeira linha, imprima quantos pães de queijo faltam além dos já prontos na estufa (`0` caso o estoque atual já seja suficiente). Na segunda linha, imprima o número mínimo de novas fornadas necessárias.',
    '- `1 ≤ N, K ≤ 10^4`
- `0 ≤ E ≤ 10^8`
- `1 ≤ F ≤ 10^4`',
    'Branco',
    '#F8FAFC',
    '#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);

    long long n = 1, k = 1, e = 0, f = 1;

    if (type == "manual") {
        n = opt<long long>(2);
        k = opt<long long>(3);
        e = opt<long long>(4);
        f = opt<long long>(5);
    } else if (type == "enough_exact") {
        n = rnd.next(1LL, 10000LL);
        k = rnd.next(1LL, 10000LL);
        e = n * k;
        f = rnd.next(1LL, 10000LL);
    } else if (type == "enough_more") {
        n = rnd.next(1LL, 5000LL);
        k = rnd.next(1LL, 5000LL);
        e = rnd.next(n * k + 1, 100000000LL);
        f = rnd.next(1LL, 10000LL);
    } else if (type == "exact_mult") {
        f = rnd.next(1LL, 10000LL);
        long long batches = rnd.next(1LL, 10000LL);
        long long faltam = f * batches;
        n = rnd.next(1LL, 10000LL);
        k = (faltam + n - 1) / n;
        if (k > 10000) { k = 10000; n = 10000; }
        long long total = n * k;
        e = (total >= faltam) ? (total - faltam) : 0;
        if (e > 100000000LL) e = 100000000LL;
    } else if (type == "rem_one") {
        f = rnd.next(2LL, 10000LL);
        n = rnd.next(1LL, 10000LL);
        k = rnd.next(1LL, 10000LL);
        long long total = n * k;
        if (total > 1) {
            long long m = rnd.next(0LL, (total - 1) / f);
            long long faltam = m * f + 1;
            e = total - faltam;
        }
    } else if (type == "rem_f_minus_1") {
        f = rnd.next(3LL, 10000LL);
        n = rnd.next(100LL, 10000LL);
        k = rnd.next(100LL, 10000LL);
        long long total = n * k;
        long long m = rnd.next(0LL, max(0LL, (total - f + 1) / f));
        long long faltam = m * f + (f - 1);
        if (faltam > total) faltam = total;
        e = total - faltam;
    } else if (type == "small") {
        n = rnd.next(1LL, 50LL);
        k = rnd.next(1LL, 50LL);
        e = rnd.next(0LL, 3000LL);
        f = rnd.next(1LL, 50LL);
    } else {
        n = rnd.next(1LL, 10000LL);
        k = rnd.next(1LL, 10000LL);
        e = rnd.next(0LL, 100000000LL);
        f = rnd.next(1LL, 10000LL);
    }

    cout << n << " " << k << " " << e << " " << f << "\\n";
    return 0;
}
',
    'gen manual 1 1 0 1 > $
gen manual 1 1 1 1 > $
gen manual 1 1 0 10000 > $
gen manual 1 1 100000000 10000 > $
gen manual 10000 10000 0 1 > $
gen manual 10000 10000 100000000 1 > $
gen manual 10000 10000 99999999 10000 > $
gen manual 10000 10000 0 10000 > $
gen manual 10000 10000 1 10000 > $
gen manual 1000 10 9999 10000 > $
gen manual 1000 10 5001 10000 > $
gen manual 1000 10 5000 10000 > $
gen manual 1000 10 4999 10000 > $
gen manual 1000 10 1 10000 > $
gen manual 500 20 10000 50 > $
gen manual 500 20 9999 50 > $
gen manual 100 100 0 9999 > $
gen small 1 > $
gen small 2 > $
gen small 3 > $
gen small 4 > $
gen small 5 > $
gen small 6 > $
gen small 7 > $
gen small 8 > $
gen small 9 > $
gen small 10 > $
gen small 11 > $
gen small 12 > $
gen small 13 > $
gen small 14 > $
gen small 15 > $
gen enough_exact 11 > $
gen enough_exact 22 > $
gen enough_exact 33 > $
gen enough_exact 44 > $
gen enough_exact 55 > $
gen enough_exact 66 > $
gen enough_exact 77 > $
gen enough_exact 88 > $
gen enough_exact 99 > $
gen enough_exact 110 > $
gen enough_exact 121 > $
gen enough_exact 132 > $
gen enough_exact 143 > $
gen enough_exact 154 > $
gen enough_more 17 > $
gen enough_more 34 > $
gen enough_more 51 > $
gen enough_more 68 > $
gen enough_more 85 > $
gen enough_more 102 > $
gen enough_more 119 > $
gen enough_more 136 > $
gen enough_more 153 > $
gen enough_more 170 > $
gen enough_more 187 > $
gen enough_more 204 > $
gen enough_more 221 > $
gen enough_more 238 > $
gen exact_mult 23 > $
gen exact_mult 46 > $
gen exact_mult 69 > $
gen exact_mult 92 > $
gen exact_mult 115 > $
gen exact_mult 138 > $
gen exact_mult 161 > $
gen exact_mult 184 > $
gen exact_mult 207 > $
gen exact_mult 230 > $
gen exact_mult 253 > $
gen exact_mult 276 > $
gen exact_mult 299 > $
gen rem_one 29 > $
gen rem_one 58 > $
gen rem_one 87 > $
gen rem_one 116 > $
gen rem_one 145 > $
gen rem_one 174 > $
gen rem_one 203 > $
gen rem_one 232 > $
gen rem_one 261 > $
gen rem_one 290 > $
gen rem_one 319 > $
gen rem_f_minus_1 31 > $
gen rem_f_minus_1 62 > $
gen rem_f_minus_1 93 > $
gen rem_f_minus_1 124 > $
gen rem_f_minus_1 155 > $
gen rem_f_minus_1 186 > $
gen rem_f_minus_1 217 > $
gen rem_f_minus_1 248 > $
gen rem_f_minus_1 279 > $
gen rem_f_minus_1 310 > $
gen rem_f_minus_1 341 > $
gen random 3895 > $
gen random 3936 > $
gen random 3977 > $
gen random 4018 > $
gen random 4059 > $
gen random 4100 > $
gen random 4141 > $
',
    '[{"input": "10 3 8 10\\n", "output": "22\\n3\\n", "is_sample": true}, {"input": "6 4 30 12\\n", "output": "0\\n0\\n", "is_sample": true}, {"input": "15 2 6 12\\n", "output": "24\\n2\\n", "is_sample": true}]',
    '#include <iostream>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    long long n, k, e, f;
    if (cin >> n >> k >> e >> f) {
        long long total = n * k;
        long long faltam = (total > e) ? (total - e) : 0;
        long long fornadas = (faltam == 0) ? 0 : (faltam + f - 1) / f;

        cout << faltam << "\\n" << fornadas << "\\n";
    }

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'Os carimbos de Hopper',
    'I02',
    'i02_os_carimbos_de_hopper',
    5,
    256,
    1024,
    'Grace Hopper, a lendária almirante da Marinha dos EUA que popularizou o termo *bug* ao encontrar uma mariposa presa nos relés do computador Mark II, foi escalada para conferir as guias de viagem das caravanas de Betim, Ibirité, Ipatinga, Itabirito e Ponte Nova na chegada ao IFMG Ouro Branco. Logo surgiu um impasse: os motoristas mineiros carimbaram as datas no padrão brasileiro, enquanto os marinheiros convidados usaram o padrão estadunidense.

Cada bilhete traz dois inteiros **A** e **B** referentes ao ano não bissexto de 2026, cujos meses de `1` a `12` têm `31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30` e `31` dias, respectivamente. Um par `(dia, mes)` é válido quando `1 ≤ mes ≤ 12` e `1 ≤ dia` não excede os dias daquele mês. No padrão brasileiro (`BR`), lê-se `(A, B)` como `(dia, mes)`; no estadunidense (`EUA`), lê-se `(A, B)` como `(mes, dia)`. O carimbo é classificado como `BR` se for válido apenas no padrão brasileiro, `EUA` se for válido apenas no estadunidense, `AMBIGUA` se for válido em ambos (inclusive quando **A = B** em uma data válida) ou `INVALIDA` se não for válido em nenhum dos dois.

Dados os inteiros **A** e **B** impressos em um bilhete, ajude Grace Hopper a classificar o carimbo.',
    'Uma linha com dois inteiros **A** e **B**, que são os números carimbados no bilhete.',
    'Imprima uma única linha contendo `BR`, `EUA`, `AMBIGUA` ou `INVALIDA`.',
    '- `1 ≤ A, B ≤ 99`',
    'Roxo',
    '#8B5CF6',
    '#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);

    int a = 1, b = 1;
    if (type == "manual") {
        a = opt<int>(2);
        b = opt<int>(3);
    } else if (type == "ambigua") {
        a = rnd.next(1, 12);
        b = rnd.next(1, 12);
    } else if (type == "br_only") {
        int dias[13] = {0, 31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31};
        b = rnd.next(1, 12);
        a = rnd.next(13, dias[b]);
    } else if (type == "eua_only") {
        int dias[13] = {0, 31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31};
        a = rnd.next(1, 12);
        b = rnd.next(13, dias[a]);
    } else if (type == "invalid") {
        a = rnd.next(13, 99);
        b = rnd.next(13, 99);
    } else {
        a = rnd.next(1, 99);
        b = rnd.next(1, 99);
    }

    cout << a << " " << b << "\\n";
    return 0;
}
',
    'gen manual 1 1 > $
gen manual 2 2 > $
gen manual 12 12 > $
gen manual 13 13 > $
gen manual 31 31 > $
gen manual 99 99 > $
gen manual 1 28 > $
gen manual 28 1 > $
gen manual 2 28 > $
gen manual 28 2 > $
gen manual 2 29 > $
gen manual 29 2 > $
gen manual 2 30 > $
gen manual 30 2 > $
gen manual 2 31 > $
gen manual 31 2 > $
gen manual 3 30 > $
gen manual 30 3 > $
gen manual 3 31 > $
gen manual 31 3 > $
gen manual 3 32 > $
gen manual 32 3 > $
gen manual 4 30 > $
gen manual 30 4 > $
gen manual 31 4 > $
gen manual 5 31 > $
gen manual 31 5 > $
gen manual 6 30 > $
gen manual 30 6 > $
gen manual 6 31 > $
gen manual 31 6 > $
gen manual 7 30 > $
gen manual 30 7 > $
gen manual 7 31 > $
gen manual 31 7 > $
gen manual 7 32 > $
gen manual 32 7 > $
gen manual 8 30 > $
gen manual 30 8 > $
gen manual 8 31 > $
gen manual 31 8 > $
gen manual 8 32 > $
gen manual 32 8 > $
gen manual 9 30 > $
gen manual 30 9 > $
gen manual 9 31 > $
gen manual 31 9 > $
gen manual 10 30 > $
gen manual 30 10 > $
gen manual 10 31 > $
gen manual 31 10 > $
gen manual 10 32 > $
gen manual 32 10 > $
gen manual 11 30 > $
gen manual 30 11 > $
gen manual 11 31 > $
gen manual 31 11 > $
gen manual 1 31 > $
gen manual 31 1 > $
gen manual 12 31 > $
gen manual 31 12 > $
gen manual 1 32 > $
gen manual 32 1 > $
gen manual 12 32 > $
gen manual 32 12 > $
gen manual 13 1 > $
gen manual 1 13 > $
gen manual 99 1 > $
gen manual 1 99 > $
gen manual 15 7 > $
gen manual 7 15 > $
gen manual 19 8 > $
gen manual 8 19 > $
gen manual 25 10 > $
gen manual 10 25 > $
gen manual 14 2 > $
gen manual 2 14 > $
gen manual 3 9 > $
gen manual 9 3 > $
gen manual 5 11 > $
gen manual 11 5 > $
gen manual 1 12 > $
gen manual 12 1 > $
gen manual 4 7 > $
gen manual 7 4 > $
gen manual 8 12 > $
gen manual 12 8 > $
gen manual 15 15 > $
gen manual 29 29 > $
gen manual 45 70 > $
gen manual 88 19 > $
gen manual 14 99 > $
gen manual 99 14 > $
gen manual 50 50 > $
gen manual 73 41 > $
gen manual 20 3 > $
gen manual 3 20 > $
gen manual 22 5 > $
gen manual 5 22 > $
gen manual 27 9 > $
gen manual 9 27 > $
gen manual 18 11 > $
',
    '[{"input": "24 11\\n", "output": "BR\\n", "is_sample": true}, {"input": "6 6\\n", "output": "AMBIGUA\\n", "is_sample": true}, {"input": "4 31\\n", "output": "INVALIDA\\n", "is_sample": true}]',
    '#include <iostream>

using namespace std;

bool data_valida(int dia, int mes) {
    static const int dias_mes[13] = {
        0, 31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31
    };
    if (mes < 1 || mes > 12) {
        return false;
    }
    return dia >= 1 && dia <= dias_mes[mes];
}

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int a, b;
    if (!(cin >> a >> b)) {
        return 0;
    }

    bool ok_br = data_valida(a, b);
    bool ok_eua = data_valida(b, a);

    if (ok_br && ok_eua) {
        cout << "AMBIGUA\\n";
    } else if (ok_br) {
        cout << "BR\\n";
    } else if (ok_eua) {
        cout << "EUA\\n";
    } else {
        cout << "INVALIDA\\n";
    }

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'Os crachás de Ada',
    'I03',
    'i03_os_crach_s_de_ada',
    5,
    256,
    1024,
    'Ada Lovelace, célebre por escrever o primeiro algoritmo da história para a Máquina Analítica de Charles Babbage, posicionou-se na portaria do ginásio do IFMG Ouro Branco ao lado do mascote PATO e de uma bandeja de pastéis de angu vindos de Itabirito para auditar os crachás das delegações recém-chegadas.

Cada crachá traz um código sem espaços que é autêntico apenas se tiver exatamente `8` caracteres (posições `1` a `8`) e cumprir quatro regras: as posições `1` a `3` contêm letras maiúsculas (`A`–`Z`); a posição `4` contém um hífen (`-`); as posições `5` a `8` contêm dígitos decimais (`0`–`9`); e o dígito da posição `8` é igual ao resto da divisão por `10` da soma dos valores numéricos dos dígitos nas posições `5`, `6` e `7`.

Dada a lista com os **N** códigos de crachás apresentados na portaria, ajude Ada e o PATO a determinar quantos crachás são autênticos.',
    'A primeira linha contém um inteiro **N**, a quantidade de crachás a serem verificados. As **N** linhas seguintes contêm, cada uma, uma cadeia de caracteres **S** sem espaços, representando o código impresso em um crachá.',
    'Imprima um único inteiro: a quantidade total de crachás autênticos.',
    '- `1 ≤ N ≤ 1000`
- `1 ≤ |S| ≤ 20`
- Cada código **S** contém apenas caracteres ASCII visíveis (códigos `33` a `126`), sem espaços.',
    'Verde',
    '#10B981',
    '#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

string make_valid() {
    string s = "";
    for (int i = 0; i < 3; ++i) s += (char)rnd.next(\'A\', \'Z\');
    s += \'-\';
    int d1 = rnd.next(0, 9);
    int d2 = rnd.next(0, 9);
    int d3 = rnd.next(0, 9);
    int d4 = (d1 + d2 + d3) % 10;
    s += (char)(\'0\' + d1);
    s += (char)(\'0\' + d2);
    s += (char)(\'0\' + d3);
    s += (char)(\'0\' + d4);
    return s;
}

string make_invalid(int kind) {
    string s = make_valid();
    if (kind == 0) {
        int dv = s[7] - \'0\';
        s[7] = (char)(\'0\' + (dv + rnd.next(1, 9)) % 10);
    } else if (kind == 1) {
        int pos = rnd.next(0, 2);
        s[pos] = (char)(\'a\' + (s[pos] - \'A\'));
    } else if (kind == 2) {
        s[rnd.next(0, 2)] = (char)rnd.next(\'0\', \'9\');
    } else if (kind == 3) {
        const char seps[] = {\'_\', \'+\', \'/\', \'=\', \'X\', \'0\'};
        s[3] = seps[rnd.next(0, 5)];
    } else if (kind == 4) {
        s[rnd.next(4, 7)] = (char)rnd.next(\'A\', \'Z\');
    } else if (kind == 5) {
        int len = rnd.next(1, 7);
        s = s.substr(0, len);
    } else if (kind == 6) {
        int extra = rnd.next(1, 12);
        for (int i = 0; i < extra; ++i) s += (char)rnd.next(\'0\', \'9\');
    } else if (kind == 7) {
        // Caracteres adjacentes às faixas ASCII (\'@\'=\'A\'-1, \'[\'=\'Z\'+1, \'/\'=\'0\'-1, \':\'=\'9\'+1)
        int mode = rnd.next(0, 3);
        if (mode == 0) s[rnd.next(0, 2)] = \'@\';
        else if (mode == 1) s[rnd.next(0, 2)] = \'[\';
        else if (mode == 2) s[rnd.next(4, 7)] = \'/\';
        else s[rnd.next(4, 7)] = \':\';
    } else if (kind == 8) {
        // Minúscula nas posições 5..8
        s[rnd.next(4, 7)] = (char)rnd.next(\'a\', \'z\');
    } else {
        // Múltiplos hífens com tamanho 8
        if (rnd.next(0, 1) == 0) s[1] = \'-\';
        else s[4] = \'-\';
    }
    return s;
}

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);

    if (type == "manual") {
        int n = opt<int>(2);
        cout << n << "\\n";
        for (int i = 0; i < n; ++i) {
            cout << opt<string>(3 + i) << "\\n";
        }
        return 0;
    }

    int n = opt<int>(2, 10);
    cout << n << "\\n";
    for (int i = 0; i < n; ++i) {
        if (type == "all_valid") {
            cout << make_valid() << "\\n";
        } else if (type == "all_invalid") {
            cout << make_invalid(rnd.next(0, 9)) << "\\n";
        } else if (type == "ascii_junk") {
            int len = rnd.next(1, 20);
            string s = "";
            for (int j = 0; j < len; ++j) s += (char)rnd.next(33, 126);
            cout << s << "\\n";
        } else {
            if (rnd.next(0, 1) == 0) cout << make_valid() << "\\n";
            else cout << make_invalid(rnd.next(0, 9)) << "\\n";
        }
    }
    return 0;
}
',
    'gen manual 1 AAA-0000 > $
gen manual 1 AAA-0099 > $
gen manual 1 ZZZ-9997 > $
gen manual 1 AAA-5500 > $
gen manual 4 @BC-1236 AB[-1236 ABC-/123 ABC-12:3 > $
gen manual 4 A-B-1236 AB--1236 ABC-1a34 abc-0000 > $
gen all_valid 1 101 > $
gen all_invalid 1 102 > $
gen ascii_junk 1 103 > $
gen all_valid 1000 104 > $
gen all_invalid 1000 105 > $
gen ascii_junk 1000 106 > $
gen mixed 1000 107 > $
gen all_valid 2 > $
gen all_invalid 2 > $
gen ascii_junk 2 > $
gen mixed 2 > $
gen all_valid 5 > $
gen all_invalid 5 > $
gen ascii_junk 5 > $
gen mixed 5 > $
gen all_valid 10 > $
gen all_invalid 10 > $
gen ascii_junk 10 > $
gen mixed 10 > $
gen all_valid 25 > $
gen all_invalid 25 > $
gen ascii_junk 25 > $
gen mixed 25 > $
gen all_valid 50 > $
gen all_invalid 50 > $
gen ascii_junk 50 > $
gen mixed 50 > $
gen all_valid 100 > $
gen all_invalid 100 > $
gen ascii_junk 100 > $
gen mixed 100 > $
gen all_valid 250 > $
gen all_invalid 250 > $
gen ascii_junk 250 > $
gen mixed 250 > $
gen all_valid 500 > $
gen all_invalid 500 > $
gen ascii_junk 500 > $
gen mixed 500 > $
gen all_valid 750 > $
gen all_invalid 750 > $
gen ascii_junk 750 > $
gen mixed 750 > $
gen all_valid 999 > $
gen all_invalid 999 > $
gen ascii_junk 999 > $
gen mixed 999 > $
gen mixed 881 689 > $
gen mixed 954 702 > $
gen mixed 30 715 > $
gen mixed 103 728 > $
gen mixed 176 741 > $
gen mixed 249 754 > $
gen mixed 322 767 > $
gen mixed 395 780 > $
gen mixed 468 793 > $
gen mixed 541 806 > $
gen mixed 614 819 > $
gen mixed 687 832 > $
gen mixed 760 845 > $
gen mixed 833 858 > $
gen mixed 906 871 > $
gen mixed 979 884 > $
gen mixed 55 897 > $
gen mixed 128 910 > $
gen mixed 201 923 > $
gen mixed 274 936 > $
gen mixed 347 949 > $
gen mixed 420 962 > $
gen mixed 493 975 > $
gen mixed 566 988 > $
gen mixed 639 1001 > $
gen mixed 712 1014 > $
gen mixed 785 1027 > $
gen mixed 858 1040 > $
gen mixed 931 1053 > $
gen mixed 7 1066 > $
gen mixed 80 1079 > $
gen mixed 153 1092 > $
gen mixed 226 1105 > $
gen mixed 299 1118 > $
gen mixed 372 1131 > $
gen mixed 445 1144 > $
gen mixed 518 1157 > $
gen mixed 591 1170 > $
gen mixed 664 1183 > $
gen mixed 737 1196 > $
gen mixed 810 1209 > $
gen mixed 883 1222 > $
gen mixed 956 1235 > $
gen mixed 32 1248 > $
gen mixed 105 1261 > $
gen mixed 178 1274 > $
gen mixed 251 1287 > $
gen mixed 324 1300 > $
gen mixed 397 1313 > $
',
    '[{"input": "5\\nOBR-2473\\nPAT-9874\\nbet-1236\\nITA-1239\\nIPG-12A3\\n", "output": "2\\n", "is_sample": true}, {"input": "3\\nBET-0000\\nPNV-5500\\nIBI-9997\\n", "output": "3\\n", "is_sample": true}, {"input": "4\\nOBR12360\\nOBR-123\\nOBR-12360\\nA1B-1236\\n", "output": "0\\n", "is_sample": true}]',
    '#include <iostream>
#include <string>

using namespace std;

bool cracha_autentico(const string& s) {
    if (s.size() != 8) {
        return false;
    }
    for (int i = 0; i < 3; i++) {
        if (s[i] < \'A\' || s[i] > \'Z\') {
            return false;
        }
    }
    if (s[3] != \'-\') {
        return false;
    }
    for (int i = 4; i < 8; i++) {
        if (s[i] < \'0\' || s[i] > \'9\') {
            return false;
        }
    }
    int soma = (s[4] - \'0\') + (s[5] - \'0\') + (s[6] - \'0\');
    int dv = s[7] - \'0\';
    return (soma % 10) == dv;
}

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n;
    if (!(cin >> n)) {
        return 0;
    }

    int validos = 0;
    for (int i = 0; i < n; i++) {
        string s;
        cin >> s;
        if (cracha_autentico(s)) {
            validos++;
        }
    }

    cout << validos << "\\n";
    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'Telescópios na serra',
    'I04',
    'i04_telesc_pios_na_serra',
    5,
    256,
    1024,
    'Katherine Johnson, a matemática da NASA que calculou à mão as trajetórias da missão Apollo 11 até a Lua, subiu a Serra de Ouro Branco na véspera da Grande Final para guiar uma noite de observação astronômica com o mascote PATO e as equipes de Ouro Preto e Congonhas. Rigorosa com cada casa decimal, ela fez questão de conferir a calibração dos instrumentos trazidos pelos campi.

Estão disponíveis **N** telescópios numerados de `1` a **N**, onde o *i*-ésimo equipamento possui índice de calibração focal **A_i**. Para montar uma estação dupla sem distorção nas imagens, Katherine precisa escolher dois telescópios distintos (em posições `i ≠ j`) cuja diferença absoluta `|A_i - A_j|` seja a menor possível — podendo ser `0` caso existam dois equipamentos com o mesmo índice.

Dados os índices de calibração dos **N** telescópios, ajude Katherine a encontrar a menor diferença absoluta possível entre dois equipamentos escolhidos.',
    'A primeira linha contém um inteiro **N**, a quantidade de telescópios disponíveis. A segunda linha contém **N** inteiros **A_1, A_2, ..., A_N**, que são os índices de calibração focal de cada telescópio.',
    'Imprima um único inteiro: a menor diferença absoluta possível entre os índices de dois telescópios distintos da lista.',
    '- `2 ≤ N ≤ 10^5`
- `1 ≤ A_i ≤ 10^9`',
    'Rosa',
    '#EC4899',
    '#include "testlib.h"
#include <iostream>
#include <vector>
#include <algorithm>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);

    vector<long long> a(n);
    if (type == "all_equal") {
        long long v = opt<long long>(3, 42);
        for (int i = 0; i < n; ++i) a[i] = v;
    } else if (type == "one_dup") {
        for (int i = 0; i < n; ++i) a[i] = 1000LL * (i + 1);
        a[n - 1] = a[0];
        shuffle(a.begin(), a.end());
    } else if (type == "extremes") {
        for (int i = 0; i < n; ++i) a[i] = (i % 2 == 0) ? 1LL : 1000000000LL;
    } else if (type == "distinct_spaced") {
        long long d = opt<long long>(3, 7321);
        long long step = max(2LL, 999999999LL / max(1, n));
        for (int i = 0; i < n; ++i) a[i] = 1LL + (long long)i * step;
        if (n >= 2) {
            long long td = max(1LL, d % 999999999LL);
            if (td % step == 0) td = (td + 1 <= 999999998LL) ? td + 1 : 1;
            a[n - 1] = a[0] + td;
        }
        shuffle(a.begin(), a.end());
    } else if (type == "near_1e9") {
        // Todos distintos próximos de 10^9 para pegar perda de precisão de float
        for (int i = 0; i < n; ++i) a[i] = 1000000000LL - (long long)i * 1000LL;
        if (n >= 3) a[n - 1] = 999999999LL; // diff = 1 entre 10^9 e 10^9-1
        shuffle(a.begin(), a.end());
    } else if (type == "distinct_random") {
        // Todos distintos sem colisões (evita ans=0 do Paradoxo do Aniversário)
        long long step = max(2LL, 999999999LL / max(1, n));
        for (int i = 0; i < n; ++i) {
            a[i] = 1LL + i * step + rnd.next(0LL, max(0LL, step - 2));
        }
        shuffle(a.begin(), a.end());
    } else if (type == "sorted_desc") {
        for (int i = 0; i < n; ++i) a[i] = rnd.next(1LL, 1000000000LL);
        sort(a.rbegin(), a.rend());
    } else {
        for (int i = 0; i < n; ++i) a[i] = rnd.next(1LL, 1000000000LL);
    }

    cout << n << "\\n";
    for (int i = 0; i < n; ++i) cout << a[i] << (i + 1 == n ? "" : " ");
    cout << "\\n";
    return 0;
}
',
    'gen all_equal 2 1 > $
gen all_equal 2 1000000000 > $
gen extremes 2 > $
gen one_dup 2 > $
gen near_1e9 3 > $
gen all_equal 100000 1000000000 > $
gen one_dup 100000 1 > $
gen distinct_spaced 100000 1 > $
gen distinct_spaced 100000 7321 > $
gen distinct_spaced 100000 9999 > $
gen near_1e9 100000 > $
gen distinct_random 100000 1 > $
gen sorted_desc 100000 1 > $
gen random 100000 1 > $
gen random 3 5 > $
gen distinct_spaced 3 5 > $
gen distinct_random 3 5 > $
gen one_dup 3 5 > $
gen sorted_desc 3 5 > $
gen random 5 7 > $
gen distinct_spaced 5 7 > $
gen distinct_random 5 7 > $
gen one_dup 5 7 > $
gen sorted_desc 5 7 > $
gen random 10 12 > $
gen distinct_spaced 10 12 > $
gen distinct_random 10 12 > $
gen one_dup 10 12 > $
gen sorted_desc 10 12 > $
gen random 50 52 > $
gen distinct_spaced 50 52 > $
gen distinct_random 50 52 > $
gen one_dup 50 52 > $
gen sorted_desc 50 52 > $
gen random 100 5 > $
gen distinct_spaced 100 5 > $
gen distinct_random 100 5 > $
gen one_dup 100 5 > $
gen sorted_desc 100 5 > $
gen random 500 17 > $
gen distinct_spaced 500 17 > $
gen distinct_random 500 17 > $
gen one_dup 500 17 > $
gen sorted_desc 500 17 > $
gen random 1000 32 > $
gen distinct_spaced 1000 32 > $
gen distinct_random 1000 32 > $
gen one_dup 1000 32 > $
gen sorted_desc 1000 32 > $
gen random 5000 55 > $
gen distinct_spaced 5000 55 > $
gen distinct_random 5000 55 > $
gen one_dup 5000 55 > $
gen sorted_desc 5000 55 > $
gen random 20000 20 > $
gen distinct_spaced 20000 20 > $
gen distinct_random 20000 20 > $
gen one_dup 20000 20 > $
gen sorted_desc 20000 20 > $
gen random 50000 47 > $
gen distinct_spaced 50000 47 > $
gen distinct_random 50000 47 > $
gen one_dup 50000 47 > $
gen sorted_desc 50000 47 > $
gen random 99999 91 > $
gen distinct_spaced 99999 91 > $
gen distinct_random 99999 91 > $
gen one_dup 99999 91 > $
gen sorted_desc 99999 91 > $
gen distinct_spaced 67413 897 > $
gen distinct_random 68390 910 > $
gen distinct_spaced 69367 923 > $
gen distinct_random 70344 936 > $
gen distinct_spaced 71321 949 > $
gen distinct_random 72298 962 > $
gen distinct_spaced 73275 975 > $
gen distinct_random 74252 988 > $
gen distinct_spaced 75229 1001 > $
gen distinct_random 76206 1014 > $
gen distinct_spaced 77183 1027 > $
gen distinct_random 78160 1040 > $
gen distinct_spaced 79137 1053 > $
gen distinct_random 80114 1066 > $
gen distinct_spaced 81091 1079 > $
gen distinct_random 82068 1092 > $
gen distinct_spaced 83045 1105 > $
gen distinct_random 84022 1118 > $
gen distinct_spaced 84999 1131 > $
gen distinct_random 85976 1144 > $
gen distinct_spaced 86953 1157 > $
gen distinct_random 87930 1170 > $
gen distinct_spaced 88907 1183 > $
gen distinct_random 89884 1196 > $
gen distinct_spaced 90861 1209 > $
gen distinct_random 91838 1222 > $
gen distinct_spaced 92815 1235 > $
gen distinct_random 93792 1248 > $
gen distinct_spaced 94769 1261 > $
gen distinct_random 95746 1274 > $
gen distinct_spaced 96723 1287 > $
gen distinct_random 97700 1300 > $
gen distinct_spaced 98677 1313 > $
',
    '[{"input": "5\\n40 12 85 19 60\\n", "output": "7\\n", "is_sample": true}, {"input": "4\\n100 50 200 100\\n", "output": "0\\n", "is_sample": true}, {"input": "2\\n1000000000 1\\n", "output": "999999999\\n", "is_sample": true}]',
    '#include <iostream>
#include <vector>
#include <algorithm>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n;
    if (!(cin >> n)) return 0;

    vector<long long> a(n);
    for (int i = 0; i < n; ++i) {
        cin >> a[i];
    }

    sort(a.begin(), a.end());

    long long ans = a[1] - a[0];
    for (int i = 2; i < n; ++i) {
        ans = min(ans, a[i] - a[i - 1]);
    }

    cout << ans << "\\n";

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'O grito cifrado de Joan',
    'I05',
    'i05_o_grito_cifrado_de_joan',
    5,
    256,
    1024,
    'Joan Clarke, a brilhante criptoanalista que desvendava comunicações secretas em Bletchley Park na Segunda Guerra Mundial, sentou-se nas arquibancadas do ginásio em Ouro Branco ao lado do mascote PATO para procurar senhas escondidas nos gritos entoados pelas torcidas de Ibirité, Ipatinga e demais campi do IFMG.

Uma palavra-chave **P** está camuflada como subsequência no grito **S** (indexado de `1` a `|S|`) se existem posições `1 ≤ i_1 < i_2 < ... < i_{|P|} ≤ |S|` cujos caracteres em **S**, lidos nessa ordem, formam **P**. Quando **P** ocorre como subsequência de **S**, Joan registra a menor posição final `i_{|P|}` onde **P** se completa; caso contrário, ela registra o maior inteiro `k` (`0 ≤ k < |P|`) tal que os `k` primeiros caracteres de **P** aparecem como subsequência em **S**.

Dados o grito da torcida **S** e a palavra-chave **P**, ajude Joan Clarke e o PATO a analisar a mensagem.',
    'A primeira linha contém a cadeia de caracteres **S**, representando o grito da torcida. A segunda linha contém a cadeia de caracteres **P**, representando a palavra-chave combinada pelo PATO.',
    'Se **P** for subsequência de **S**, imprima `SIM` na primeira linha e, na segunda linha, a menor posição final em **S** (entre `1` e `|S|`) onde **P** se completa. Caso contrário, imprima `NAO` na primeira linha e, na segunda linha, o comprimento do maior prefixo de **P** que aparece como subsequência em **S**.',
    '- `1 ≤ |S|, |P| ≤ 2·10^5`
- **S** e **P** contêm apenas letras maiúsculas do alfabeto inglês (`A`–`Z`), sem espaços.',
    'Ciano',
    '#06B6D4',
    '#include "testlib.h"
#include <iostream>
#include <string>
#include <vector>
#include <algorithm>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 20);
    int m = opt<int>(3, 5);

    string s = "", p = "";
    if (type == "equal") {
        for (int i = 0; i < n; ++i) s += (char)rnd.next(\'A\', \'Z\');
        p = s;
    } else if (type == "p_longer") {
        for (int i = 0; i < n; ++i) s += (char)rnd.next(\'A\', \'Z\');
        p = s;
        for (int i = n; i < m; ++i) p += (char)rnd.next(\'A\', \'Z\');
    } else if (type == "subseq_yes") {
        for (int i = 0; i < n; ++i) s += (char)rnd.next(\'A\', \'Z\');
        vector<int> idx = rnd.distinct(m, 0, n - 1);
        sort(idx.begin(), idx.end());
        for (int id : idx) p += s[id];
    } else if (type == "early_match") {
        // Completa bem cedo em S e repete P no fim (quebra busca reversa / falta de break)
        for (int i = 0; i < n; ++i) s += (char)rnd.next(\'A\', \'Z\');
        int prefix_len = min(n, max(m * 2, 30));
        vector<int> idx = rnd.distinct(m, 0, prefix_len - 1);
        sort(idx.begin(), idx.end());
        for (int id : idx) p += s[id];
        if (n >= m) {
            for (int i = 0; i < m; ++i) s[n - m + i] = p[i];
        }
    } else if (type == "sim_repeated") {
        // A...AB vs A...AB
        s = string(max(1, n - 1), \'A\') + "B";
        p = string(max(1, m - 1), \'A\') + "B";
    } else if (type == "repeated_hard") {
        s = string(max(1, n - 1), \'A\') + "B";
        p = string(max(1, m - 1), \'A\') + "Z";
    } else if (type == "nao_almost") {
        // Primeiros m-1 caracteres existem em S, ultimo nao existe
        for (int i = 0; i < n; ++i) s += (char)rnd.next(\'A\', \'Y\');
        int pick = max(1, m - 1);
        if (pick <= n) {
            vector<int> idx = rnd.distinct(pick, 0, n - 1);
            sort(idx.begin(), idx.end());
            for (int id : idx) p += s[id];
        } else {
            p = string(pick, \'A\');
        }
        p += \'Z\';
    } else if (type == "no_match") {
        for (int i = 0; i < n; ++i) s += (char)rnd.next(\'A\', \'M\');
        for (int i = 0; i < m; ++i) p += (char)rnd.next(\'N\', \'Z\');
    } else {
        for (int i = 0; i < n; ++i) s += (char)rnd.next(\'A\', \'Z\');
        for (int i = 0; i < m; ++i) p += (char)rnd.next(\'A\', \'Z\');
    }

    cout << s << "\\n" << p << "\\n";
    return 0;
}
',
    'gen equal 1 1 1 > $
gen no_match 1 1 2 > $
gen p_longer 1 5 3 > $
gen p_longer 1 200000 4 > $
gen p_longer 10 200000 5 > $
gen subseq_yes 200000 1 6 > $
gen early_match 200000 1 7 > $
gen early_match 200000 10 8 > $
gen early_match 200000 1000 9 > $
gen equal 200000 200000 10 > $
gen subseq_yes 200000 100000 11 > $
gen subseq_yes 200000 200000 12 > $
gen sim_repeated 200000 100000 13 > $
gen repeated_hard 200000 100000 14 > $
gen nao_almost 200000 100000 15 > $
gen no_match 200000 200000 16 > $
gen random 200000 50000 17 > $
gen early_match 5 2 6 > $
gen nao_almost 5 2 6 > $
gen repeated_hard 5 2 6 > $
gen no_match 5 2 6 > $
gen subseq_yes 5 2 6 > $
gen early_match 20 10 21 > $
gen nao_almost 20 10 21 > $
gen repeated_hard 20 10 21 > $
gen no_match 20 10 21 > $
gen subseq_yes 20 10 21 > $
gen early_match 100 50 4 > $
gen nao_almost 100 50 4 > $
gen repeated_hard 100 50 4 > $
gen no_match 100 50 4 > $
gen subseq_yes 100 50 4 > $
gen early_match 1000 500 31 > $
gen nao_almost 1000 500 31 > $
gen repeated_hard 1000 500 31 > $
gen no_match 1000 500 31 > $
gen subseq_yes 1000 500 31 > $
gen early_match 10000 5000 10 > $
gen nao_almost 10000 5000 10 > $
gen repeated_hard 10000 5000 10 > $
gen no_match 10000 5000 10 > $
gen subseq_yes 10000 5000 10 > $
gen early_match 50000 25000 46 > $
gen nao_almost 50000 25000 46 > $
gen repeated_hard 50000 25000 46 > $
gen no_match 50000 25000 46 > $
gen subseq_yes 50000 25000 46 > $
gen early_match 100000 50000 91 > $
gen nao_almost 100000 50000 91 > $
gen repeated_hard 100000 50000 91 > $
gen no_match 100000 50000 91 > $
gen subseq_yes 100000 50000 91 > $
gen early_match 199999 99999 83 > $
gen nao_almost 199999 99999 83 > $
gen repeated_hard 199999 99999 83 > $
gen no_match 199999 99999 83 > $
gen subseq_yes 199999 99999 83 > $
gen early_match 113701 55691 399 > $
gen nao_almost 115694 56668 406 > $
gen early_match 117687 57645 413 > $
gen nao_almost 119680 58622 420 > $
gen early_match 121673 59599 427 > $
gen nao_almost 123666 60576 434 > $
gen early_match 125659 61553 441 > $
gen nao_almost 127652 62530 448 > $
gen early_match 129645 63507 455 > $
gen nao_almost 131638 64484 462 > $
gen early_match 133631 65461 469 > $
gen nao_almost 135624 66438 476 > $
gen early_match 137617 67415 483 > $
gen nao_almost 139610 68392 490 > $
gen early_match 141603 69369 497 > $
gen nao_almost 143596 70346 504 > $
gen early_match 145589 71323 511 > $
gen nao_almost 147582 72300 518 > $
gen early_match 149575 73277 525 > $
gen nao_almost 151568 74254 532 > $
gen early_match 153561 75231 539 > $
gen nao_almost 155554 76208 546 > $
gen early_match 157547 77185 553 > $
gen nao_almost 159540 78162 560 > $
gen early_match 161533 79139 567 > $
gen nao_almost 163526 80116 574 > $
gen early_match 165519 81093 581 > $
gen nao_almost 167512 82070 588 > $
gen early_match 169505 83047 595 > $
gen nao_almost 171498 84024 602 > $
gen early_match 173491 85001 609 > $
gen nao_almost 175484 85978 616 > $
gen early_match 177477 86955 623 > $
gen nao_almost 179470 87932 630 > $
gen early_match 181463 88909 637 > $
gen nao_almost 183456 89886 644 > $
gen early_match 185449 90863 651 > $
gen nao_almost 187442 91840 658 > $
gen early_match 189435 92817 665 > $
gen nao_almost 191428 93794 672 > $
gen early_match 193421 94771 679 > $
gen nao_almost 195414 95748 686 > $
gen early_match 197407 96725 693 > $
gen nao_almost 199400 97702 700 > $
gen early_match 1493 207 707 > $
',
    '[{"input": "VAMOPAOQUEIJOTURINGOOB\\nPATO\\n", "output": "SIM\\n20\\n", "is_sample": true}, {"input": "CAFECOADOMINEIRO\\nCODIGO\\n", "output": "NAO\\n4\\n", "is_sample": true}, {"input": "PATO\\nQUEIJO\\n", "output": "NAO\\n0\\n", "is_sample": true}]',
    '#include <iostream>
#include <string>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    string s, p;
    if (!(cin >> s >> p)) {
        return 0;
    }

    int n = static_cast<int>(s.size());
    int m = static_cast<int>(p.size());
    int j = 0;

    for (int i = 0; i < n; i++) {
        if (s[i] == p[j]) {
            j++;
            if (j == m) {
                cout << "SIM\\n" << (i + 1) << "\\n";
                return 0;
            }
        }
    }

    cout << "NAO\\n" << j << "\\n";
    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'O doce de leite de von Neumann',
    'I06',
    'i06_o_doce_de_leite_de_von_neumann',
    5,
    256,
    1024,
    'John von Neumann espantava colegas em Princeton ao resolver séries infinitas de cabeça antes mesmo de terminarem a pergunta, entretendo-se com cálculos mentais até em filas de refeitório. No almoço da Grande Final em Ouro Branco, enquanto aguardava sua tigela de doce de leite trazido pela delegação de Ponte Nova com queijo meia-cura, ele fixou os olhos no número impresso em sua senha.

Todo inteiro **N** maior ou igual a `2` pode ser decomposto como produto de números primos (inteiros maiores que `1` divisíveis apenas por `1` e por si mesmos). Para passar o tempo na fila, von Neumann decidiu determinar quantos fatores primos **distintos** dividem **N** (contando cada primo uma única vez, mesmo que se repita) e qual é o **maior fator primo** de **N**. Por exemplo, como `12 = 2 × 2 × 3`, há `2` fatores primos distintos (`2` e `3`) e seu maior fator primo é `3`.

Dado o inteiro **N**, ajude von Neumann a informar a quantidade de fatores primos distintos e o maior fator primo de **N**.',
    'Uma linha com um inteiro **N**, o número da senha de atendimento.',
    'Na primeira linha, imprima a quantidade de fatores primos distintos de **N**. Na segunda linha, imprima o maior fator primo de **N**.',
    '- `2 ≤ N ≤ 10^12`',
    'Amarelo',
    '#F59E0B',
    '#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);

    long long n = 2;
    if (type == "manual") {
        n = opt<long long>(2);
    } else if (type == "random") {
        long long lo = opt<long long>(2, 2);
        long long hi = opt<long long>(3, 1000000000000LL);
        n = rnd.next(lo, hi);
    }

    cout << n << "\\n";
    return 0;
}
',
    'gen manual 2 > $
gen manual 3 > $
gen manual 6 > $
gen manual 8 > $
gen manual 10 > $
gen manual 15 > $
gen manual 16 > $
gen manual 17 > $
gen manual 18 > $
gen manual 24 > $
gen manual 27 > $
gen manual 30 > $
gen manual 36 > $
gen manual 45 > $
gen manual 64 > $
gen manual 97 > $
gen manual 100 > $
gen manual 128 > $
gen manual 199 > $
gen manual 999983 > $
gen manual 1000003 > $
gen manual 1000033 > $
gen manual 1000037 > $
gen manual 1000000007 > $
gen manual 1000000009 > $
gen manual 999999937 > $
gen manual 999999999989 > $
gen manual 999999999961 > $
gen manual 999999999959 > $
gen manual 499999999979 > $
gen manual 250000000043 > $
gen manual 100000000003 > $
gen manual 99999999977 > $
gen manual 4 > $
gen manual 9 > $
gen manual 25 > $
gen manual 121 > $
gen manual 169 > $
gen manual 994009 > $
gen manual 9998200081 > $
gen manual 999918001681 > $
gen manual 999922001521 > $
gen manual 999958000441 > $
gen manual 999966000289 > $
gen manual 2000006 > $
gen manual 2000066 > $
gen manual 999999999958 > $
gen manual 999999999938 > $
gen manual 199999999954 > $
gen manual 2000000014 > $
gen manual 1999999874 > $
gen manual 999962000357 > $
gen manual 999940000819 > $
gen manual 999985999949 > $
gen manual 999991998647 > $
gen manual 99991299973 > $
gen manual 549755813888 > $
gen manual 847288609443 > $
gen manual 762939453125 > $
gen manual 678223072849 > $
gen manual 988053892081 > $
gen manual 991921850317 > $
gen manual 210 > $
gen manual 2310 > $
gen manual 30030 > $
gen manual 510510 > $
gen manual 9699690 > $
gen manual 223092870 > $
gen manual 6469693230 > $
gen manual 200560490130 > $
gen manual 735134400000 > $
gen manual 1000000000000 > $
gen manual 720720 > $
gen manual 3603600 > $
gen manual 9979200 > $
gen manual 999999999999 > $
gen random 200 1000000000000 1 > $
gen random 1000000000 1000000000000 2 > $
gen random 200 1000000000000 3 > $
gen random 1000000000 1000000000000 4 > $
gen random 200 1000000000000 5 > $
gen random 1000000000 1000000000000 6 > $
gen random 200 1000000000000 7 > $
gen random 1000000000 1000000000000 8 > $
gen random 200 1000000000000 9 > $
gen random 1000000000 1000000000000 10 > $
gen random 200 1000000000000 11 > $
gen random 1000000000 1000000000000 12 > $
gen random 200 1000000000000 13 > $
gen random 1000000000 1000000000000 14 > $
gen random 200 1000000000000 15 > $
gen random 1000000000 1000000000000 16 > $
gen random 200 1000000000000 17 > $
gen random 1000000000 1000000000000 18 > $
gen random 200 1000000000000 19 > $
gen random 1000000000 1000000000000 20 > $
gen random 200 1000000000000 21 > $
gen random 1000000000 1000000000000 22 > $
gen random 200 1000000000000 23 > $
gen random 1000000000 1000000000000 24 > $
gen random 200 1000000000000 25 > $
gen random 1000000000 1000000000000 26 > $
',
    '[{"input": "12\\n", "output": "2\\n3\\n", "is_sample": true}, {"input": "13\\n", "output": "1\\n13\\n", "is_sample": true}, {"input": "49\\n", "output": "1\\n7\\n", "is_sample": true}]',
    '#include <iostream>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    long long n;
    if (cin >> n) {
        int distintos = 0;
        long long maior_primo = 0;

        for (long long d = 2; d * d <= n; ++d) {
            if (n % d == 0) {
                ++distintos;
                maior_primo = d;
                while (n % d == 0) {
                    n /= d;
                }
            }
        }

        if (n > 1) {
            ++distintos;
            maior_primo = n;
        }

        cout << distintos << "\\n" << maior_primo << "\\n";
    }

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'As antenas de Hedy Lamarr',
    'I07',
    'i07_as_antenas_de_hedy_lamarr',
    5,
    256,
    1024,
    'Hedy Lamarr, estrela de Hollywood e coinventora do salto em frequência que serviu de base para o Wi-Fi e o Bluetooth, foi convidada a auditar o sinal sem fio das bancadas no ginásio do IFMG Ouro Branco antes da abertura oficial com as delegações.

O ginásio é representado por uma grade de **N** linhas por **M** colunas, onde `.` indica uma mesa, `#` uma pilastra de concreto e um dígito de `1` a `9` uma antena de alcance **d** igual a esse dígito. A partir de sua célula, cada antena propaga sinal em linha reta nas quatro direções cardeais (cima, baixo, esquerda e direita), percorrendo de `1` até **d** células em cada direção. Se a onda encontrar uma pilastra (`#`) ou o limite da grade, ela para imediatamente naquela direção; mesas (`.`) e outras antenas não bloqueiam a passagem do sinal. Apenas células `.` contam como mesas: sem o salto em frequência ativo, uma mesa alcançada pelo sinal de exatamente `1` antena tem conexão estável, e uma mesa alcançada por `2` ou mais antenas sofre interferência.

Dado o mapa do ginásio, ajude Hedy Lamarr a determinar quantas mesas têm conexão estável e quantas sofrem interferência.',
    'A primeira linha contém dois inteiros **N** e **M**, que são, respectivamente, o número de linhas e o de colunas do mapa. Em seguida, há **N** linhas, cada uma com uma cadeia de **M** caracteres pertencentes ao conjunto `{., #, 1, 2, 3, 4, 5, 6, 7, 8, 9}`.',
    'Imprima uma única linha com dois inteiros separados por espaço: a quantidade de mesas (`.`) com conexão estável seguida da quantidade de mesas (`.`) que sofrem interferência.',
    '- `1 ≤ N, M ≤ 500`
- O mapa contém no máximo `5000` antenas.',
    'Teal',
    '#14B8A6',
    '#include "testlib.h"
#include <iostream>
#include <vector>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);
    int m = opt<int>(3, 10);

    vector<string> g(n, string(m, \'.\'));
    if (type == "no_antennas") {
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                g[i][j] = (rnd.next(0, 3) == 0) ? \'#\' : \'.\';
    } else if (type == "all_walls") {
        for (int i = 0; i < n; ++i) g[i] = string(m, \'#\');
    } else if (type == "boxed_in") {
        // Mesas \'.\' + antenas presentes, mas TODAS cercadas por \'#\' nas 4 direções -> 0 0
        int placed = 0;
        for (int i = 1; i + 1 < n && placed < 2000; i += 4) {
            for (int j = 1; j + 1 < m && placed < 2000; j += 4) {
                g[i][j] = (char)(\'1\' + rnd.next(0, 8));
                g[i - 1][j] = \'#\';
                g[i + 1][j] = \'#\';
                g[i][j - 1] = \'#\';
                g[i][j + 1] = \'#\';
                placed++;
            }
        }
    } else if (type == "max_5000") {
        int limit = min(5000, n * m);
        vector<int> pos = rnd.distinct(limit, 0, n * m - 1);
        for (int idx : pos) {
            g[idx / m][idx % m] = \'9\';
        }
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                if (g[i][j] == \'.\' && rnd.next(0, 19) == 0) g[i][j] = \'#\';
    } else if (type == "collinear") {
        // Antenas adjacentes e misturadas no interior (sem \'#\' entre elas)
        int r_mid = n / 2;
        int c_mid = m / 2;
        int antennas = 0;
        for (int j = 0; j < m && antennas < 2500; ++j) {
            if (j % 4 == 0 || j % 4 == 1) {
                g[r_mid][j] = (j % 4 == 0) ? \'9\' : \'1\';
                antennas++;
            }
        }
        for (int i = 0; i < n && antennas < 5000; ++i) {
            if (g[i][c_mid] == \'.\' && (i % 3 == 0)) {
                g[i][c_mid] = (i % 6 == 0) ? \'9\' : \'2\';
                antennas++;
            }
        }
    } else {
        int max_ant = min(5000, max(1, (n * m) / 10));
        int ant_cnt = rnd.next(0, max_ant);
        vector<int> pos = rnd.distinct(ant_cnt, 0, n * m - 1);
        for (int idx : pos) {
            g[idx / m][idx % m] = (char)(\'1\' + rnd.next(0, 8));
        }
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                if (g[i][j] == \'.\' && rnd.next(0, 6) == 0) g[i][j] = \'#\';
    }

    cout << n << " " << m << "\\n";
    for (int i = 0; i < n; ++i) cout << g[i] << "\\n";
    return 0;
}
',
    'gen no_antennas 1 1 1 > $
gen all_walls 1 1 2 > $
gen max_5000 1 1 3 > $
gen no_antennas 500 500 4 > $
gen all_walls 500 500 5 > $
gen boxed_in 500 500 6 > $
gen max_5000 500 500 7 > $
gen max_5000 500 500 8 > $
gen collinear 500 500 9 > $
gen random 500 500 10 > $
gen collinear 1 500 11 > $
gen collinear 500 1 12 > $
gen boxed_in 10 10 13 > $
gen boxed_in 50 50 14 > $
gen no_antennas 2 2 > $
gen boxed_in 2 2 > $
gen max_5000 2 2 > $
gen collinear 2 2 > $
gen random 2 2 > $
gen no_antennas 3 5 > $
gen boxed_in 3 5 > $
gen max_5000 3 5 > $
gen collinear 3 5 > $
gen random 3 5 > $
gen no_antennas 5 5 > $
gen boxed_in 5 5 > $
gen max_5000 5 5 > $
gen collinear 5 5 > $
gen random 5 5 > $
gen no_antennas 10 10 > $
gen boxed_in 10 10 > $
gen max_5000 10 10 > $
gen collinear 10 10 > $
gen random 10 10 > $
gen no_antennas 25 25 > $
gen boxed_in 25 25 > $
gen max_5000 25 25 > $
gen collinear 25 25 > $
gen random 25 25 > $
gen no_antennas 50 50 > $
gen boxed_in 50 50 > $
gen max_5000 50 50 > $
gen collinear 50 50 > $
gen random 50 50 > $
gen no_antennas 100 100 > $
gen boxed_in 100 100 > $
gen max_5000 100 100 > $
gen collinear 100 100 > $
gen random 100 100 > $
gen no_antennas 200 200 > $
gen boxed_in 200 200 > $
gen max_5000 200 200 > $
gen collinear 200 200 > $
gen random 200 200 > $
gen no_antennas 350 350 > $
gen boxed_in 350 350 > $
gen max_5000 350 350 > $
gen collinear 350 350 > $
gen random 350 350 > $
gen no_antennas 499 499 > $
gen boxed_in 499 499 > $
gen max_5000 499 499 > $
gen collinear 499 499 > $
gen random 499 499 > $
gen random 376 282 64 > $
gen random 405 325 65 > $
gen random 434 368 66 > $
gen random 463 411 67 > $
gen random 492 454 68 > $
gen random 26 497 69 > $
gen random 55 45 70 > $
gen random 84 88 71 > $
gen random 113 131 72 > $
gen random 142 174 73 > $
gen random 171 217 74 > $
gen random 200 260 75 > $
gen random 229 303 76 > $
gen random 258 346 77 > $
gen random 287 389 78 > $
gen random 316 432 79 > $
gen random 345 475 80 > $
gen random 374 23 81 > $
gen random 403 66 82 > $
gen random 432 109 83 > $
gen random 461 152 84 > $
gen random 490 195 85 > $
gen random 24 238 86 > $
gen random 53 281 87 > $
gen random 82 324 88 > $
gen random 111 367 89 > $
gen random 140 410 90 > $
gen random 169 453 91 > $
gen random 198 496 92 > $
gen random 227 44 93 > $
gen random 256 87 94 > $
gen random 285 130 95 > $
gen random 314 173 96 > $
gen random 343 216 97 > $
gen random 372 259 98 > $
gen random 401 302 99 > $
gen random 430 345 100 > $
gen random 459 388 101 > $
',
    '[{"input": "4 5\\n.2#..\\n.....\\n...3.\\n.....\\n", "output": "8 1\\n", "is_sample": true}, {"input": "1 6\\n4.1.#.\\n", "output": "0 2\\n", "is_sample": true}, {"input": "2 2\\n#.\\n.1\\n", "output": "2 0\\n", "is_sample": true}]',
    '#include <iostream>
#include <string>
#include <vector>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n, m;
    if (!(cin >> n >> m)) {
        return 0;
    }

    vector<string> grid(n);
    for (int i = 0; i < n; i++) {
        cin >> grid[i];
    }

    vector<vector<int>> cobertura(n, vector<int>(m, 0));
    const int dr[4] = {-1, 1, 0, 0};
    const int dc[4] = {0, 0, -1, 1};

    for (int r = 0; r < n; r++) {
        for (int c = 0; c < m; c++) {
            if (grid[r][c] >= \'1\' && grid[r][c] <= \'9\') {
                int alcance = grid[r][c] - \'0\';
                for (int dir = 0; dir < 4; dir++) {
                    for (int passo = 1; passo <= alcance; passo++) {
                        int nr = r + dr[dir] * passo;
                        int nc = c + dc[dir] * passo;
                        if (nr < 0 || nr >= n || nc < 0 || nc >= m || grid[nr][nc] == \'#\') {
                            break;
                        }
                        cobertura[nr][nc]++;
                    }
                }
            }
        }
    }

    int estaveis = 0;
    int interferencia = 0;
    for (int r = 0; r < n; r++) {
        for (int c = 0; c < m; c++) {
            if (grid[r][c] == \'.\') {
                if (cobertura[r][c] == 1) {
                    estaveis++;
                } else if (cobertura[r][c] >= 2) {
                    interferencia++;
                }
            }
        }
    }

    cout << estaveis << " " << interferencia << "\\n";
    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'Feira de bottons do PATO',
    'I08',
    'i08_feira_de_bottons_do_pato',
    5,
    256,
    1024,
    'Guido van Rossum, criador da linguagem Python — batizada não por causa de cobras, mas em homenagem ao grupo humorístico britânico *Monty Python* —, encantou-se com o mascote PATO na Grande Final em Ouro Branco e assumiu a feira de souvenirs montada pelas delegações de Betim e Conselheiro Lafaiete.

Acabou de chegar uma caixa com **N** bottons numerados de `1` a **N**, onde o *i*-ésimo botton traz gravado o código numérico de sua edição **A_i**. Para organizar o mostruário e as trocas em dupla, Guido precisa descobrir quantas edições distintas existem na caixa e qual é a quantidade máxima de pares de bottons de mesma edição que podem ser formados, usando cada botton em no máximo um par.

Dados os códigos dos **N** bottons recebidos, ajude Guido a calcular o número de edições distintas e o total máximo de pares idênticos que podem ser montados.',
    'A primeira linha contém um inteiro **N**, a quantidade de bottons na caixa. A segunda linha contém **N** inteiros **A_1, A_2, ..., A_N**, que são os códigos de edição de cada botton.',
    'Imprima dois inteiros separados por um espaço: o número de edições distintas presentes na caixa e a quantidade máxima de pares de bottons de mesma edição que podem ser formados.',
    '- `1 ≤ N ≤ 2·10^5`
- `1 ≤ A_i ≤ 10^9`',
    'Indigo',
    '#6366F1',
    '#include "testlib.h"
#include <iostream>
#include <vector>
#include <algorithm>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);

    vector<long long> a(n);
    if (type == "all_same") {
        long long v = opt<long long>(3, 1000000000LL);
        for (int i = 0; i < n; ++i) a[i] = v;
    } else if (type == "all_distinct") {
        for (int i = 0; i < n; ++i) a[i] = 1000000000LL - i;
        shuffle(a.begin(), a.end());
    } else if (type == "sorted_asc") {
        for (int i = 0; i < n; ++i) a[i] = 1LL + i * 5000LL;
    } else if (type == "sorted_desc") {
        for (int i = 0; i < n; ++i) a[i] = 1000000000LL - i * 5000LL;
    } else if (type == "exact_pairs") {
        for (int i = 0; i < n; ++i) a[i] = 1000000000LL - (i / 2);
        shuffle(a.begin(), a.end());
    } else if (type == "triples") {
        for (int i = 0; i < n; ++i) a[i] = 1LL + (i / 3) * 10007LL;
        shuffle(a.begin(), a.end());
    } else if (type == "small_domain") {
        int k = opt<int>(3, 100);
        for (int i = 0; i < n; ++i) a[i] = rnd.next(1, k) * 10007LL;
    } else {
        for (int i = 0; i < n; ++i) a[i] = rnd.next(1LL, 1000000000LL);
    }

    cout << n << "\\n";
    for (int i = 0; i < n; ++i) cout << a[i] << (i + 1 == n ? "" : " ");
    cout << "\\n";
    return 0;
}
',
    'gen all_same 1 1 > $
gen all_same 1 1000000000 > $
gen all_same 2 77 > $
gen all_distinct 2 1 > $
gen all_same 200000 42 > $
gen all_distinct 200000 2 > $
gen sorted_asc 200000 3 > $
gen sorted_desc 200000 4 > $
gen exact_pairs 200000 5 > $
gen triples 200000 6 > $
gen small_domain 200000 100 7 > $
gen small_domain 200000 1000 8 > $
gen small_domain 200000 10000 9 > $
gen small_domain 200000 50000 10 > $
gen random 200000 11 > $
gen all_same 3 1234567 > $
gen all_distinct 3 1 > $
gen exact_pairs 3 1 > $
gen triples 3 1 > $
gen small_domain 3 1000 > $
gen random 3 1 > $
gen all_same 10 1234567 > $
gen all_distinct 10 1 > $
gen exact_pairs 10 1 > $
gen triples 10 1 > $
gen small_domain 10 1000 > $
gen random 10 1 > $
gen all_same 50 1234567 > $
gen all_distinct 50 1 > $
gen exact_pairs 50 1 > $
gen triples 50 1 > $
gen small_domain 50 1000 > $
gen random 50 1 > $
gen all_same 100 1234567 > $
gen all_distinct 100 1 > $
gen exact_pairs 100 1 > $
gen triples 100 1 > $
gen small_domain 100 1000 > $
gen random 100 1 > $
gen all_same 500 1234567 > $
gen all_distinct 500 1 > $
gen exact_pairs 500 1 > $
gen triples 500 1 > $
gen small_domain 500 1000 > $
gen random 500 1 > $
gen all_same 1000 1234567 > $
gen all_distinct 1000 1 > $
gen exact_pairs 1000 1 > $
gen triples 1000 1 > $
gen small_domain 1000 1000 > $
gen random 1000 1 > $
gen all_same 5000 1234567 > $
gen all_distinct 5000 1 > $
gen exact_pairs 5000 1 > $
gen triples 5000 1 > $
gen small_domain 5000 1000 > $
gen random 5000 1 > $
gen all_same 20000 1234567 > $
gen all_distinct 20000 1 > $
gen exact_pairs 20000 1 > $
gen triples 20000 1 > $
gen small_domain 20000 1000 > $
gen random 20000 1 > $
gen all_same 50000 1234567 > $
gen all_distinct 50000 1 > $
gen exact_pairs 50000 1 > $
gen triples 50000 1 > $
gen small_domain 50000 1000 > $
gen random 50000 1 > $
gen all_same 100000 1234567 > $
gen all_distinct 100000 1 > $
gen exact_pairs 100000 1 > $
gen triples 100000 1 > $
gen small_domain 100000 1000 > $
gen random 100000 1 > $
gen all_same 199999 1234567 > $
gen all_distinct 199999 1 > $
gen exact_pairs 199999 1 > $
gen triples 199999 1 > $
gen small_domain 199999 1000 > $
gen random 199999 1 > $
gen small_domain 171757 500 81 > $
gen small_domain 173754 5000 82 > $
gen small_domain 175751 25000 83 > $
gen small_domain 177748 50 84 > $
gen small_domain 179745 500 85 > $
gen small_domain 181742 5000 86 > $
gen small_domain 183739 25000 87 > $
gen small_domain 185736 50 88 > $
gen small_domain 187733 500 89 > $
gen small_domain 189730 5000 90 > $
gen small_domain 191727 25000 91 > $
gen small_domain 193724 50 92 > $
gen small_domain 195721 500 93 > $
gen small_domain 197718 5000 94 > $
gen small_domain 199715 25000 95 > $
gen small_domain 11712 50 96 > $
gen small_domain 13709 500 97 > $
gen small_domain 15706 5000 98 > $
gen small_domain 17703 25000 99 > $
gen small_domain 19700 50 100 > $
gen small_domain 21697 500 101 > $
',
    '[{"input": "8\\n10 20 10 30 20 10 40 10\\n", "output": "4 3\\n", "is_sample": true}, {"input": "4\\n1000000000 42 7 999999999\\n", "output": "4 0\\n", "is_sample": true}, {"input": "5\\n77 77 77 77 77\\n", "output": "1 2\\n", "is_sample": true}]',
    '#include <iostream>
#include <vector>
#include <algorithm>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n;
    if (!(cin >> n)) return 0;

    vector<long long> a(n);
    for (int i = 0; i < n; ++i) {
        cin >> a[i];
    }

    sort(a.begin(), a.end());

    int distintos = 0;
    int pares = 0;
    int i = 0;
    while (i < n) {
        int j = i + 1;
        while (j < n && a[j] == a[i]) {
            ++j;
        }
        ++distintos;
        pares += (j - i) / 2;
        i = j;
    }

    cout << distintos << " " << pares << "\\n";

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'Os apitos de Babbage',
    'I09',
    'i09_os_apitos_de_babbage',
    5,
    256,
    1024,
    'Charles Babbage, inventor da Máquina Analítica a vapor, era tão obcecado por cronometragem que certa vez construiu fornos experimentais em Londres apenas para medir o tempo exato de cocção de biscoitos. Na Grande Final em Ouro Branco, encantado com o perfume da cantina do IFMG, ele sincronizou seu relógio de bolso com os dois apitos a vapor da cozinha.

Durante os minutos inteiros de `1` até **T** (inclusive), dois apitos marcam o ritmo da cantina: a cada **A** minutos (`A, 2A, 3A, ...`) soa o apito do café coado fresco, e a cada **B** minutos (`B, 2B, 3B, ...`) soa o apito da fornada de broa de fubá. Babbage quer saber em quantos minutos do intervalo `[1, T]` os dois apitos tocam **simultaneamente** e em quantos minutos toca **pelo menos um** deles (contando uma única vez cada minuto em que ambos coincidem).

Dados **A**, **B** e **T**, ajude Babbage a calcular em quantos minutos os dois apitos soam juntos e em quantos minutos soa ao menos um deles.',
    'Uma linha com três inteiros **A**, **B** e **T**, representando, respectivamente, o intervalo em minutos do café, o intervalo em minutos da broa de fubá e a duração total observada em minutos.',
    'Na primeira linha, imprima a quantidade de minutos entre `1` e **T** (inclusive) em que os dois apitos tocam simultaneamente. Na segunda linha, imprima a quantidade de minutos entre `1` e **T** (inclusive) em que toca pelo menos um dos dois apitos.',
    '- `1 ≤ A, B ≤ 10^9`
- `1 ≤ T ≤ 10^18`',
    'Azul',
    '#3B82F6',
    '#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);

    long long a = 1, b = 1, t = 1;
    if (type == "manual") {
        a = opt<long long>(2);
        b = opt<long long>(3);
        t = opt<long long>(4);
    } else if (type == "equal") {
        a = b = rnd.next(1LL, 1000000000LL);
        t = rnd.next(1LL, 1000000000000000000LL);
    } else if (type == "divides") {
        a = rnd.next(1LL, 1000000LL);
        b = a * rnd.next(1LL, 1000LL);
        t = rnd.next(1LL, 1000000000000000000LL);
    } else if (type == "divides_gt") {
        b = rnd.next(1LL, 1000000LL);
        a = b * rnd.next(2LL, 1000LL);
        t = rnd.next(1LL, 1000000000000000000LL);
    } else if (type == "coprime_big") {
        a = 999999937LL;
        b = 999999929LL;
        t = rnd.next(100000000000000000LL, 1000000000000000000LL);
    } else if (type == "t_small") {
        a = rnd.next(100LL, 1000000000LL);
        b = rnd.next(100LL, 1000000000LL);
        t = rnd.next(1LL, min(a, b) - 1);
    } else {
        a = rnd.next(1LL, 1000000000LL);
        b = rnd.next(1LL, 1000000000LL);
        t = rnd.next(1LL, 1000000000000000000LL);
    }

    cout << a << " " << b << " " << t << "\\n";
    return 0;
}
',
    'gen manual 1 1 1 > $
gen manual 1 1 1000000000000000000 > $
gen manual 1 1000000000 1000000000000000000 > $
gen manual 1000000000 1 1000000000000000000 > $
gen manual 1 999999937 999999936 > $
gen manual 1000000000 1000000000 1000000000000000000 > $
gen manual 999999937 999999929 1000000000000000000 > $
gen manual 999999937 999999929 999999866000004472 > $
gen manual 999999937 999999929 999999866000004473 > $
gen manual 1000000000 999999999 1000000000 > $
gen manual 1000000000 999999999 999999998 > $
gen manual 2 3 1 > $
gen manual 10 20 5 > $
gen manual 1000000000 999999999 1000000000000000000 > $
gen equal 1 > $
gen equal 2 > $
gen equal 3 > $
gen equal 4 > $
gen equal 5 > $
gen equal 6 > $
gen equal 7 > $
gen equal 8 > $
gen equal 9 > $
gen equal 10 > $
gen equal 11 > $
gen equal 12 > $
gen equal 13 > $
gen equal 14 > $
gen equal 15 > $
gen equal 16 > $
gen equal 17 > $
gen divides 3 > $
gen divides 6 > $
gen divides 9 > $
gen divides 12 > $
gen divides 15 > $
gen divides 18 > $
gen divides 21 > $
gen divides 24 > $
gen divides 27 > $
gen divides 30 > $
gen divides 33 > $
gen divides 36 > $
gen divides 39 > $
gen divides 42 > $
gen divides 45 > $
gen divides_gt 5 > $
gen divides_gt 10 > $
gen divides_gt 15 > $
gen divides_gt 20 > $
gen divides_gt 25 > $
gen divides_gt 30 > $
gen divides_gt 35 > $
gen divides_gt 40 > $
gen divides_gt 45 > $
gen divides_gt 50 > $
gen divides_gt 55 > $
gen divides_gt 60 > $
gen divides_gt 65 > $
gen divides_gt 70 > $
gen divides_gt 75 > $
gen coprime_big 7 > $
gen coprime_big 14 > $
gen coprime_big 21 > $
gen coprime_big 28 > $
gen coprime_big 35 > $
gen coprime_big 42 > $
gen coprime_big 49 > $
gen coprime_big 56 > $
gen coprime_big 63 > $
gen coprime_big 70 > $
gen coprime_big 77 > $
gen coprime_big 84 > $
gen coprime_big 91 > $
gen t_small 11 > $
gen t_small 22 > $
gen t_small 33 > $
gen t_small 44 > $
gen t_small 55 > $
gen t_small 66 > $
gen t_small 77 > $
gen t_small 88 > $
gen t_small 99 > $
gen t_small 110 > $
gen t_small 121 > $
gen t_small 132 > $
gen t_small 143 > $
gen random 2001 > $
gen random 2024 > $
gen random 2047 > $
gen random 2070 > $
gen random 2093 > $
gen random 2116 > $
gen random 2139 > $
gen random 2162 > $
gen random 2185 > $
gen random 2208 > $
gen random 2231 > $
gen random 2254 > $
gen random 2277 > $
gen random 2300 > $
gen random 2323 > $
',
    '[{"input": "4 6 30\\n", "output": "2\\n10\\n", "is_sample": true}, {"input": "5 7 30\\n", "output": "0\\n10\\n", "is_sample": true}, {"input": "6 18 300\\n", "output": "16\\n50\\n", "is_sample": true}]',
    '#include <iostream>
#include <numeric>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    long long a, b, t;
    if (cin >> a >> b >> t) {
        long long g = std::gcd(a, b);
        long long mmc = (a / g) * b;

        long long ambos = t / mmc;
        long long pelo_menos_um = (t / a) + (t / b) - ambos;

        cout << ambos << "\\n" << pelo_menos_um << "\\n";
    }

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'A fita circular de Zuse',
    'I10',
    'i10_a_fita_circular_de_zuse',
    5,
    256,
    1024,
    'Konrad Zuse, o engenheiro alemão que construiu seus primeiros computadores na sala dos pais perfurando películas descartadas de cinema de 35 mm em vez de papel, trouxe uma leitora mecânica de fita circular para a feira tecnológica da Grande Final em Ouro Branco, atraindo curiosos das delegações de Ipatinga e Ouro Preto.

A fita circular possui **N** quadros numerados de `1` a **N** no sentido horário (depois de **N** vem `1`, e antes de `1` vem **N**), cada um contendo `0` ou `1`. O cabeçote começa no quadro `1` com sentido horário e processa, da esquerda para a direita, uma cadeia **C** de **M** instruções: `A` avança `1` quadro no sentido atual; `G` inverte o sentido atual (entre horário e anti-horário) sem sair do lugar; `P` inverte o estado do quadro atual (`0` vira `1` e `1` vira `0`); `S` avança **K** quadros no sentido atual se o quadro atual contiver `1` (e nada faz se contiver `0`); e `I`, caso o quadro atual contenha `0`, faz a próxima instrução de **C** ser ignorada sem surtir efeito algum — inclusive se ela for outro `I` (se contiver `1` ou se `I` for a última instrução, nada extra ocorre).

Dados a fita inicial **F**, o deslocamento **K** e a sequência **C**, ajude Konrad Zuse a descobrir o quadro final sob o cabeçote e o estado final da fita.',
    'A primeira linha contém três inteiros **N**, **M** e **K**, representando, respectivamente, o número de quadros da fita, o número de instruções e o tamanho do salto. A segunda linha contém uma cadeia binária **F** de comprimento **N** (`0` ou `1`), descrevendo os quadros de `1` a **N**. A terceira linha contém uma cadeia **C** de comprimento **M** formada apenas pelas letras `A`, `G`, `P`, `S` e `I`.',
    'Na primeira linha, imprima um inteiro entre `1` e **N** indicando o quadro sobre o qual o cabeçote termina. Na segunda linha, imprima a cadeia binária de comprimento **N** representando o estado final dos quadros de `1` a **N**.',
    '- `1 ≤ N, M ≤ 2·10^5`
- `1 ≤ K ≤ 10^9`',
    'Laranja',
    '#F97316',
    '#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);

    if (type == "manual") {
        long long n = opt<long long>(2);
        long long m = opt<long long>(3);
        long long k = opt<long long>(4);
        string f = opt<string>(5);
        string c = opt<string>(6);
        cout << n << " " << m << " " << k << "\\n" << f << "\\n" << c << "\\n";
        return 0;
    }

    int n = opt<int>(2, 10);
    int m = opt<int>(3, 10);
    long long k = opt<long long>(4, 1);

    string f(n, \'0\'), c(m, \'A\');
    const char cmds[] = {\'A\', \'G\', \'P\', \'S\', \'I\'};

    if (type == "all_S") {
        f = string(n, \'1\');
        c = string(m, \'S\');
    } else if (type == "all_S_anti") {
        f = string(n, \'1\');
        c = "G" + string(max(0, m - 1), \'S\');
    } else if (type == "all_I") {
        for (int i = 0; i < n; ++i) f[i] = (i % 2 == 0) ? \'0\' : \'1\';
        c = string(m, \'I\');
    } else if (type == "anti_cw") {
        for (int i = 0; i < n; ++i) f[i] = (char)(\'0\' + rnd.next(0, 1));
        c[0] = \'G\';
        for (int i = 1; i < m; ++i) c[i] = cmds[rnd.next(0, 4)];
    } else {
        for (int i = 0; i < n; ++i) f[i] = (char)(\'0\' + rnd.next(0, 1));
        for (int i = 0; i < m; ++i) c[i] = cmds[rnd.next(0, 4)];
    }

    cout << n << " " << m << " " << k << "\\n";
    cout << f << "\\n" << c << "\\n";
    return 0;
}
',
    'gen manual 3 3 1 000 IIP > $
gen manual 3 4 1 000 IIIP > $
gen manual 3 3 1 111 IIP > $
gen random 1 1 1 > $
gen all_S 1 200000 1000000000 > $
gen all_I 1 200000 1000000000 > $
gen all_S 200000 200000 1000000000 > $
gen all_S_anti 200000 200000 999999937 > $
gen all_S 199999 200000 999999997 > $
gen all_I 200000 200000 1000000000 > $
gen anti_cw 200000 200000 1000000000 > $
gen random 200000 200000 1000000000 > $
gen all_S 1 5 999999937 > $
gen all_S_anti 1 5 999999937 > $
gen all_I 1 5 999999937 > $
gen anti_cw 1 5 999999937 > $
gen random 1 5 999999937 > $
gen all_S 2 7 999999937 > $
gen all_S_anti 2 7 999999937 > $
gen all_I 2 7 999999937 > $
gen anti_cw 2 7 999999937 > $
gen random 2 7 999999937 > $
gen all_S 5 13 999999937 > $
gen all_S_anti 5 13 999999937 > $
gen all_I 5 13 999999937 > $
gen anti_cw 5 13 999999937 > $
gen random 5 13 999999937 > $
gen all_S 10 23 999999937 > $
gen all_S_anti 10 23 999999937 > $
gen all_I 10 23 999999937 > $
gen anti_cw 10 23 999999937 > $
gen random 10 23 999999937 > $
gen all_S 50 103 999999937 > $
gen all_S_anti 50 103 999999937 > $
gen all_I 50 103 999999937 > $
gen anti_cw 50 103 999999937 > $
gen random 50 103 999999937 > $
gen all_S 500 1003 999999937 > $
gen all_S_anti 500 1003 999999937 > $
gen all_I 500 1003 999999937 > $
gen anti_cw 500 1003 999999937 > $
gen random 500 1003 999999937 > $
gen all_S 5000 10003 999999937 > $
gen all_S_anti 5000 10003 999999937 > $
gen all_I 5000 10003 999999937 > $
gen anti_cw 5000 10003 999999937 > $
gen random 5000 10003 999999937 > $
gen all_S 50000 100003 999999937 > $
gen all_S_anti 50000 100003 999999937 > $
gen all_I 50000 100003 999999937 > $
gen anti_cw 50000 100003 999999937 > $
gen random 50000 100003 999999937 > $
gen all_S 199999 200000 999999937 > $
gen all_S_anti 199999 200000 999999937 > $
gen all_I 199999 200000 999999937 > $
gen anti_cw 199999 200000 999999937 > $
gen random 199999 200000 999999937 > $
gen random 113602 113944 56999032 > $
gen random 115595 115943 57999015 > $
gen random 117588 117942 58998998 > $
gen random 119581 119941 59998981 > $
gen random 121574 121940 60998964 > $
gen random 123567 123939 61998947 > $
gen random 125560 125938 62998930 > $
gen random 127553 127937 63998913 > $
gen random 129546 129936 64998896 > $
gen random 131539 131935 65998879 > $
gen random 133532 133934 66998862 > $
gen random 135525 135933 67998845 > $
gen random 137518 137932 68998828 > $
gen random 139511 139931 69998811 > $
gen random 141504 141930 70998794 > $
gen random 143497 143929 71998777 > $
gen random 145490 145928 72998760 > $
gen random 147483 147927 73998743 > $
gen random 149476 149926 74998726 > $
gen random 151469 151925 75998709 > $
gen random 153462 153924 76998692 > $
gen random 155455 155923 77998675 > $
gen random 157448 157922 78998658 > $
gen random 159441 159921 79998641 > $
gen random 161434 161920 80998624 > $
gen random 163427 163919 81998607 > $
gen random 165420 165918 82998590 > $
gen random 167413 167917 83998573 > $
gen random 169406 169916 84998556 > $
gen random 171399 171915 85998539 > $
gen random 173392 173914 86998522 > $
gen random 175385 175913 87998505 > $
gen random 177378 177912 88998488 > $
gen random 179371 179911 89998471 > $
gen random 181364 181910 90998454 > $
gen random 183357 183909 91998437 > $
gen random 185350 185908 92998420 > $
gen random 187343 187907 93998403 > $
gen random 189336 189906 94998386 > $
gen random 191329 191905 95998369 > $
gen random 193322 193904 96998352 > $
gen random 195315 195903 97998335 > $
gen random 197308 197902 98998318 > $
gen random 199301 199901 99998301 > $
gen random 1294 1900 100998284 > $
',
    '[{"input": "5 8 12\\n01001\\nPASGIPAP\\n", "output": "3\\n11101\\n", "is_sample": true}, {"input": "4 6 999999997\\n0011\\nIIPGAS\\n", "output": "3\\n1011\\n", "is_sample": true}, {"input": "3 4 7\\n100\\nSPAI\\n", "output": "3\\n110\\n", "is_sample": true}]',
    '#include <iostream>
#include <string>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    long long n, m, k;
    if (!(cin >> n >> m >> k)) {
        return 0;
    }

    string f, c;
    cin >> f >> c;

    long long pos = 0; // 0-indexado: quadro 1 -> indice 0
    long long dir = 1; // +1 horario, -1 anti-horario
    long long passo_salto = k % n;

    for (long long idx = 0; idx < m; idx++) {
        char cmd = c[idx];
        if (cmd == \'A\') {
            pos = ((pos + dir) % n + n) % n;
        } else if (cmd == \'G\') {
            dir = -dir;
        } else if (cmd == \'P\') {
            f[pos] = (f[pos] == \'0\' ? \'1\' : \'0\');
        } else if (cmd == \'S\') {
            if (f[pos] == \'1\') {
                pos = ((pos + dir * passo_salto) % n + n) % n;
            }
        } else if (cmd == \'I\') {
            if (f[pos] == \'0\') {
                idx++; // ignora a proxima instrucao
            }
        }
    }

    cout << (pos + 1) << "\\n" << f << "\\n";
    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'Lagoas para o PATO',
    'I11',
    'i11_lagoas_para_o_pato',
    8,
    256,
    1024,
    'Radia Perlman, consagrada como a "Mãe da Internet" por criar o protocolo *Spanning Tree* que impediu pacotes de dados de girarem em ciclos infinitos nas redes, saiu para caminhar após uma chuva torrencial na Serra de Ouro Branco. Ao ver poças cristalinas espalhadas pelo gramado da Grande Final, ela decidiu mapear o terreno para lançar a frota de patinhos de borracha do mascote PATO.

O terreno é uma grade de **N** linhas por **M** colunas, onde `.` indica solo seco e `A` indica água. Duas células `A` fazem parte da mesma lagoa quando compartilham um lado diretamente acima, abaixo, à esquerda ou à direita (células que se tocam apenas na diagonal não são conectadas). O tamanho de uma lagoa é o total de células `A` que a compõem; caso não haja água na grade, a quantidade de lagoas e o maior tamanho são ambos `0`.

Dado o mapa do gramado, ajude Radia a determinar quantas lagoas distintas se formaram e qual é o tamanho da maior delas.',
    'A primeira linha contém dois inteiros **N** e **M**, que são, respectivamente, o número de linhas e o número de colunas do mapa. Cada uma das próximas **N** linhas contém uma sequência de **M** caracteres (`.` ou `A`), sem espaços, descrevendo o terreno.',
    'Imprima dois inteiros separados por um espaço: a quantidade total de lagoas distintas e o número de células da maior lagoa (`0 0` se não houver água).',
    '- `1 ≤ N, M ≤ 1000`
- A grade contém apenas os caracteres `.` e `A`.',
    'Preto',
    '#111827',
    '#include "testlib.h"
#include <iostream>
#include <vector>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);
    int m = opt<int>(3, 10);

    vector<string> g(n, string(m, \'.\'));
    if (type == "all_dry") {
        // already \'.\'
    } else if (type == "all_water") {
        for (int i = 0; i < n; ++i) g[i] = string(m, \'A\');
    } else if (type == "checkerboard") {
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                if ((i + j) % 2 == 0) g[i][j] = \'A\';
    } else if (type == "two_diag_ponds") {
        // Duas grandes lagoas separadas apenas na diagonal (i + j == n - 1 é seco \'.\')
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                if (i + j != n - 1) g[i][j] = \'A\';
    } else if (type == "snake") {
        for (int i = 0; i < n; ++i) {
            if (i % 2 == 0) g[i] = string(m, \'A\');
            else if ((i / 2) % 2 == 0) g[i][m - 1] = \'A\';
            else g[i][0] = \'A\';
        }
    } else if (type == "snake_vert") {
        for (int j = 0; j < m; ++j) {
            if (j % 2 == 0) {
                for (int i = 0; i < n; ++i) g[i][j] = \'A\';
            } else if ((j / 2) % 2 == 0) {
                g[n - 1][j] = \'A\';
            } else {
                g[0][j] = \'A\';
            }
        }
    } else {
        int pct = opt<int>(4, 50);
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                if (rnd.next(1, 100) <= pct) g[i][j] = \'A\';
    }

    cout << n << " " << m << "\\n";
    for (int i = 0; i < n; ++i) cout << g[i] << "\\n";
    return 0;
}
',
    'gen all_dry 1 1 > $
gen all_water 1 1 > $
gen all_dry 1000 1000 > $
gen all_water 1000 1000 > $
gen checkerboard 1000 1000 > $
gen two_diag_ponds 1000 1000 > $
gen snake 1000 1000 > $
gen snake_vert 1000 1000 > $
gen random 1000 1000 55 > $
gen snake 1 1000 > $
gen snake 1000 1 > $
gen checkerboard 2 2 > $
gen snake_vert 2 2 > $
gen snake 2 2 > $
gen random 2 2 > $
gen checkerboard 5 5 > $
gen two_diag_ponds 5 5 > $
gen snake 5 5 > $
gen random 5 5 > $
gen checkerboard 10 10 > $
gen two_diag_ponds 10 10 > $
gen snake 10 10 > $
gen random 10 10 > $
gen checkerboard 25 25 > $
gen two_diag_ponds 25 25 > $
gen snake 25 25 > $
gen random 25 25 > $
gen checkerboard 50 50 > $
gen two_diag_ponds 50 50 > $
gen snake 50 50 > $
gen random 50 50 > $
gen checkerboard 100 100 > $
gen two_diag_ponds 100 100 > $
gen snake 100 100 > $
gen random 100 100 > $
gen checkerboard 250 250 > $
gen two_diag_ponds 250 250 > $
gen snake 250 250 > $
gen random 250 250 > $
gen checkerboard 500 500 > $
gen two_diag_ponds 500 500 > $
gen snake 500 500 > $
gen random 500 500 > $
gen checkerboard 750 750 > $
gen two_diag_ponds 750 750 > $
gen snake 750 750 > $
gen random 750 750 > $
gen checkerboard 999 999 > $
gen two_diag_ponds 999 999 > $
gen snake 999 999 > $
gen random 999 999 > $
gen random 907 733 53 51 > $
gen random 944 786 66 52 > $
gen random 981 839 79 53 > $
gen random 28 892 22 54 > $
gen random 65 945 35 55 > $
gen random 102 998 48 56 > $
gen random 139 61 61 57 > $
gen random 176 114 74 58 > $
gen random 213 167 87 59 > $
gen random 250 220 30 60 > $
gen random 287 273 43 61 > $
gen random 324 326 56 62 > $
gen random 361 379 69 63 > $
gen random 398 432 82 64 > $
gen random 435 485 25 65 > $
gen random 472 538 38 66 > $
gen random 509 591 51 67 > $
gen random 546 644 64 68 > $
gen random 583 697 77 69 > $
gen random 620 750 20 70 > $
gen random 657 803 33 71 > $
gen random 694 856 46 72 > $
gen random 731 909 59 73 > $
gen random 768 962 72 74 > $
gen random 805 25 85 75 > $
gen random 842 78 28 76 > $
gen random 879 131 41 77 > $
gen random 916 184 54 78 > $
gen random 953 237 67 79 > $
gen random 990 290 80 80 > $
gen random 37 343 23 81 > $
gen random 74 396 36 82 > $
gen random 111 449 49 83 > $
gen random 148 502 62 84 > $
gen random 185 555 75 85 > $
gen random 222 608 88 86 > $
gen random 259 661 31 87 > $
gen random 296 714 44 88 > $
gen random 333 767 57 89 > $
gen random 370 820 70 90 > $
gen random 407 873 83 91 > $
gen random 444 926 26 92 > $
gen random 481 979 39 93 > $
gen random 518 42 52 94 > $
gen random 555 95 65 95 > $
gen random 592 148 78 96 > $
gen random 629 201 21 97 > $
gen random 666 254 34 98 > $
gen random 703 307 47 99 > $
gen random 740 360 60 100 > $
gen random 777 413 73 101 > $
',
    '[{"input": "4 5\\nAA..A\\nAA..A\\n..AA.\\n...A.\\n", "output": "3 4\\n", "is_sample": true}, {"input": "2 3\\n...\\n...\\n", "output": "0 0\\n", "is_sample": true}, {"input": "3 4\\nAAAA\\n...A\\nAAAA\\n", "output": "1 9\\n", "is_sample": true}]',
    '#include <iostream>
#include <vector>
#include <string>
#include <queue>
#include <utility>
#include <algorithm>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n, m;
    if (!(cin >> n >> m)) return 0;

    vector<string> grid(n);
    for (int i = 0; i < n; ++i) {
        cin >> grid[i];
    }

    int lagoas = 0;
    int maior = 0;
    const int dr[4] = {-1, 1, 0, 0};
    const int dc[4] = {0, 0, -1, 1};
    queue<pair<int, int>> q;

    for (int i = 0; i < n; ++i) {
        for (int j = 0; j < m; ++j) {
            if (grid[i][j] == \'A\') {
                ++lagoas;
                int tam = 0;
                grid[i][j] = \'.\';
                q.push({i, j});

                while (!q.empty()) {
                    auto [r, c] = q.front();
                    q.pop();
                    ++tam;

                    for (int d = 0; d < 4; ++d) {
                        int nr = r + dr[d];
                        int nc = c + dc[d];
                        if (nr >= 0 && nr < n && nc >= 0 && nc < m && grid[nr][nc] == \'A\') {
                            grid[nr][nc] = \'.\';
                            q.push({nr, nc});
                        }
                    }
                }

                maior = max(maior, tam);
            }
        }
    }

    cout << lagoas << " " << maior << "\\n";

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'Balanço energético',
    'I12',
    'i12_balan_o_energ_tico',
    5,
    256,
    1024,
    'Dennis Ritchie, criador da linguagem C e co-criador do Unix — célebre por sua aversão a qualquer desperdício de recursos —, instalou um sensor no ginásio da Grande Final em Ouro Branco para medir a vibração das bancadas de Ibirité, Congonhas e demais campi a cada aparição do mascote PATO.

Em cada um dos **N** minutos consecutivos de prova (numerados de `1` a **N**), o medidor registrou o saldo líquido de energia **A_i**, que pode ser positivo, zero ou negativo. Minimalista até nos relatórios, Dennis quer escolher um intervalo contínuo e não vazio de minutos `[L, R]` (`1 ≤ L ≤ R ≤ N`) cuja soma `A_L + A_{L+1} + ... + A_R` seja a maior possível.

Dados os saldos registrados nos **N** minutos, ajude Dennis Ritchie a determinar a maior soma possível em um intervalo contínuo não vazio.',
    'A primeira linha contém um inteiro **N**, a quantidade de minutos monitorados. A segunda linha contém **N** inteiros **A_1, A_2, ..., A_N**, que são os saldos de energia medidos em cada minuto, em ordem cronológica.',
    'Imprima um único inteiro: a maior soma possível de um trecho contínuo não vazio da sequência.',
    '- `1 ≤ N ≤ 2·10^5`
- `-10^9 ≤ A_i ≤ 10^9`',
    'Vermelho',
    '#EF4444',
    '#include "testlib.h"
#include <iostream>
#include <vector>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);

    vector<long long> a(n);
    if (type == "all_neg") {
        for (int i = 0; i < n; ++i) a[i] = rnd.next(-1000000000LL, -1LL);
    } else if (type == "all_pos") {
        for (int i = 0; i < n; ++i) a[i] = 1000000000LL;
    } else if (type == "all_zero") {
        for (int i = 0; i < n; ++i) a[i] = 0;
    } else if (type == "neg_with_zero") {
        for (int i = 0; i < n; ++i) a[i] = -1000000000LL;
        a[n / 2] = 0;
    } else if (type == "neg_with_one") {
        int pos = opt<int>(3, 0);
        for (int i = 0; i < n; ++i) a[i] = -1000000000LL;
        a[pos % n] = 1;
    } else if (type == "bridge_ok") {
        // Dois blocos positivos separados por ponte negativa compensável
        for (int i = 0; i < n; ++i) a[i] = 1000000000LL;
        if (n >= 5) a[n / 2] = -1000000000LL;
    } else if (type == "bridge_bad") {
        // Dois blocos positivos pequenos separados por ponte que NÃO compensa
        for (int i = 0; i < n; ++i) a[i] = 1;
        int m1 = n / 3, m2 = (2 * n) / 3;
        for (int i = m1; i < m2; ++i) a[i] = -1000000000LL;
    } else if (type == "single") {
        n = 1;
        a = {opt<long long>(3, -1000000000LL)};
    } else {
        for (int i = 0; i < n; ++i) a[i] = rnd.next(-1000000000LL, 1000000000LL);
    }

    cout << n << "\\n";
    for (int i = 0; i < n; ++i) cout << a[i] << (i + 1 == n ? "" : " ");
    cout << "\\n";
    return 0;
}
',
    'gen single 1 -1000000000 > $
gen single 1 0 > $
gen single 1 1000000000 > $
gen all_neg 200000 1 > $
gen all_pos 200000 2 > $
gen all_zero 200000 3 > $
gen neg_with_zero 200000 4 > $
gen neg_with_one 200000 0 > $
gen neg_with_one 200000 100000 > $
gen neg_with_one 200000 199999 > $
gen bridge_ok 200000 > $
gen bridge_bad 200000 > $
gen random 200000 5 > $
gen all_neg 2 > $
gen neg_with_zero 2 > $
gen bridge_ok 2 > $
gen bridge_bad 2 > $
gen random 2 > $
gen all_neg 5 > $
gen neg_with_zero 5 > $
gen bridge_ok 5 > $
gen bridge_bad 5 > $
gen random 5 > $
gen all_neg 10 > $
gen neg_with_zero 10 > $
gen bridge_ok 10 > $
gen bridge_bad 10 > $
gen random 10 > $
gen all_neg 50 > $
gen neg_with_zero 50 > $
gen bridge_ok 50 > $
gen bridge_bad 50 > $
gen random 50 > $
gen all_neg 100 > $
gen neg_with_zero 100 > $
gen bridge_ok 100 > $
gen bridge_bad 100 > $
gen random 100 > $
gen all_neg 500 > $
gen neg_with_zero 500 > $
gen bridge_ok 500 > $
gen bridge_bad 500 > $
gen random 500 > $
gen all_neg 1000 > $
gen neg_with_zero 1000 > $
gen bridge_ok 1000 > $
gen bridge_bad 1000 > $
gen random 1000 > $
gen all_neg 5000 > $
gen neg_with_zero 5000 > $
gen bridge_ok 5000 > $
gen bridge_bad 5000 > $
gen random 5000 > $
gen all_neg 20000 > $
gen neg_with_zero 20000 > $
gen bridge_ok 20000 > $
gen bridge_bad 20000 > $
gen random 20000 > $
gen all_neg 50000 > $
gen neg_with_zero 50000 > $
gen bridge_ok 50000 > $
gen bridge_bad 50000 > $
gen random 50000 > $
gen all_neg 100000 > $
gen neg_with_zero 100000 > $
gen bridge_ok 100000 > $
gen bridge_bad 100000 > $
gen random 100000 > $
gen all_neg 199999 > $
gen neg_with_zero 199999 > $
gen bridge_ok 199999 > $
gen bridge_bad 199999 > $
gen random 199999 > $
gen random 146927 73 > $
gen random 148926 74 > $
gen random 150925 75 > $
gen random 152924 76 > $
gen random 154923 77 > $
gen random 156922 78 > $
gen random 158921 79 > $
gen random 160920 80 > $
gen random 162919 81 > $
gen random 164918 82 > $
gen random 166917 83 > $
gen random 168916 84 > $
gen random 170915 85 > $
gen random 172914 86 > $
gen random 174913 87 > $
gen random 176912 88 > $
gen random 178911 89 > $
gen random 180910 90 > $
gen random 182909 91 > $
gen random 184908 92 > $
gen random 186907 93 > $
gen random 188906 94 > $
gen random 190905 95 > $
gen random 192904 96 > $
gen random 194903 97 > $
gen random 196902 98 > $
gen random 198901 99 > $
gen random 1900 100 > $
gen random 3899 101 > $
',
    '[{"input": "8\\n-2 5 -1 6 -8 4 3 -2\\n", "output": "10\\n", "is_sample": true}, {"input": "4\\n-12 -4 -9 -20\\n", "output": "-4\\n", "is_sample": true}, {"input": "3\\n1000000000 1000000000 1000000000\\n", "output": "3000000000\\n", "is_sample": true}]',
    '#include <iostream>
#include <vector>
#include <algorithm>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n;
    if (!(cin >> n)) return 0;

    long long x;
    cin >> x;
    long long cur = x;
    long long best = x;

    for (int i = 1; i < n; ++i) {
        cin >> x;
        cur = max(x, cur + x);
        best = max(best, cur);
    }

    cout << best << "\\n";

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'O duelo de Shannon',
    'T01',
    't01_o_duelo_de_shannon',
    5,
    256,
    1024,
    'Claude Shannon, pioneiro das máquinas jogadoras de xadrez e famoso por pedalar de monociclo fazendo malabarismos pelos corredores do Bell Labs, resolveu arbitrar um duelo rápido de cartões entre as equipes **A** e **B** logo após o feijão tropeiro do almoço na Grande Final em Ouro Branco.

As duas equipes iniciam o duelo com `0` pontos e sequência de vitórias consecutivas igual a `0`. Na *i*-ésima rodada, **A** joga um cartão **X_i** e **B** joga simultaneamente um cartão **Y_i**: se **X_i = Y_i**, há empate na rodada, ninguém pontua e as sequências de ambas as equipes são zeradas. Caso contrário, vence a rodada quem jogou o maior valor: a equipe vencedora soma `1` ponto base, soma `2` pontos extras de quebra se a sequência da adversária era maior ou igual a `3` antes da rodada, aumenta sua própria sequência em `1` (somando mais `1` ponto de embalo se essa nova sequência for maior ou igual a `3`) e zera a sequência da adversária.

Dados os cartões jogados nas **N** rodadas, ajude Claude Shannon a calcular o placar final e anunciar o resultado do duelo.',
    'A primeira linha contém um inteiro **N**, o número de rodadas. Cada uma das **N** linhas seguintes contém dois inteiros **X_i** e **Y_i**, os valores jogados respectivamente pelas equipes **A** e **B** na *i*-ésima rodada.',
    'Na primeira linha, imprima dois inteiros separados por espaço: a pontuação final da equipe **A** e a pontuação final da equipe **B**. Na segunda linha, imprima `A` se a equipe **A** tiver mais pontos, `B` se a equipe **B** tiver mais pontos ou `EMPATE` se ambas terminarem com a mesma pontuação.',
    '- `1 ≤ N ≤ 10^5`
- `1 ≤ X_i, Y_i ≤ 1000`',
    'Preto',
    '#111827',
    '#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);

    cout << n << "\\n";
    for (int i = 0; i < n; ++i) {
        int x = 1, y = 1;
        if (type == "all_draw") {
            x = y = rnd.next(1, 1000);
        } else if (type == "a_sweep") {
            x = rnd.next(500, 1000);
            y = rnd.next(1, 499);
        } else if (type == "b_sweep") {
            x = rnd.next(1, 499);
            y = rnd.next(500, 1000);
        } else if (type == "long_streak_draw") {
            // 5 vitórias A, 1 empate (zera seq=5), 4 vitórias B, 1 empate (zera seq=4), 2 vitórias A, 1 empate (zera seq=2), 1 vitória B
            int phase = i % 14;
            if (phase < 5) { x = 10; y = 1; }
            else if (phase == 5) { x = 7; y = 7; }
            else if (phase < 10) { x = 1; y = 10; }
            else if (phase == 10) { x = 8; y = 8; }
            else if (phase < 13) { x = 9; y = 2; }
            else { x = 3; y = 3; }
        } else if (type == "streak_break") {
            int phase = i % 9;
            if (phase < 5) { x = 10; y = 1; }
            else { x = 1; y = 10; }
        } else {
            x = rnd.next(1, 1000);
            y = rnd.next(1, 1000);
        }
        cout << x << " " << y << "\\n";
    }
    return 0;
}
',
    'gen all_draw 1 1 > $
gen a_sweep 1 2 > $
gen b_sweep 1 3 > $
gen all_draw 100000 4 > $
gen a_sweep 100000 5 > $
gen b_sweep 100000 6 > $
gen long_streak_draw 100000 7 > $
gen streak_break 100000 8 > $
gen random 100000 9 > $
gen long_streak_draw 14 10 > $
gen long_streak_draw 28 11 > $
gen random 3 12 > $
gen long_streak_draw 6 7 > $
gen streak_break 6 7 > $
gen random 6 7 > $
gen long_streak_draw 10 11 > $
gen streak_break 10 11 > $
gen random 10 11 > $
gen long_streak_draw 50 51 > $
gen streak_break 50 51 > $
gen random 50 51 > $
gen long_streak_draw 100 4 > $
gen streak_break 100 4 > $
gen random 100 4 > $
gen long_streak_draw 500 16 > $
gen streak_break 500 16 > $
gen random 500 16 > $
gen long_streak_draw 1000 31 > $
gen streak_break 1000 31 > $
gen random 1000 31 > $
gen long_streak_draw 5000 54 > $
gen streak_break 5000 54 > $
gen random 5000 54 > $
gen long_streak_draw 20000 19 > $
gen streak_break 20000 19 > $
gen random 20000 19 > $
gen long_streak_draw 50000 46 > $
gen streak_break 50000 46 > $
gen random 50000 46 > $
gen long_streak_draw 99999 90 > $
gen streak_break 99999 90 > $
gen random 99999 90 > $
gen random 41884 42 > $
gen random 42881 43 > $
gen random 43878 44 > $
gen random 44875 45 > $
gen random 45872 46 > $
gen random 46869 47 > $
gen random 47866 48 > $
gen random 48863 49 > $
gen random 49860 50 > $
gen random 50857 51 > $
gen random 51854 52 > $
gen random 52851 53 > $
gen random 53848 54 > $
gen random 54845 55 > $
gen random 55842 56 > $
gen random 56839 57 > $
gen random 57836 58 > $
gen random 58833 59 > $
gen random 59830 60 > $
gen random 60827 61 > $
gen random 61824 62 > $
gen random 62821 63 > $
gen random 63818 64 > $
gen random 64815 65 > $
gen random 65812 66 > $
gen random 66809 67 > $
gen random 67806 68 > $
gen random 68803 69 > $
gen random 69800 70 > $
gen random 70797 71 > $
gen random 71794 72 > $
gen random 72791 73 > $
gen random 73788 74 > $
gen random 74785 75 > $
gen random 75782 76 > $
gen random 76779 77 > $
gen random 77776 78 > $
gen random 78773 79 > $
gen random 79770 80 > $
gen random 80767 81 > $
gen random 81764 82 > $
gen random 82761 83 > $
gen random 83758 84 > $
gen random 84755 85 > $
gen random 85752 86 > $
gen random 86749 87 > $
gen random 87746 88 > $
gen random 88743 89 > $
gen random 89740 90 > $
gen random 90737 91 > $
gen random 91734 92 > $
gen random 92731 93 > $
gen random 93728 94 > $
gen random 94725 95 > $
gen random 95722 96 > $
gen random 96719 97 > $
gen random 97716 98 > $
gen random 98713 99 > $
gen random 99710 100 > $
gen random 717 101 > $
',
    '[{"input": "6\\n10 5\\n8 3\\n7 6\\n9 2\\n4 5\\n6 6\\n", "output": "6 3\\nA\\n", "is_sample": true}, {"input": "7\\n5 1\\n5 1\\n5 1\\n3 3\\n1 5\\n1 5\\n1 5\\n", "output": "4 4\\nEMPATE\\n", "is_sample": true}, {"input": "3\\n2 9\\n4 4\\n1 8\\n", "output": "0 2\\nB\\n", "is_sample": true}]',
    '#include <iostream>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n;
    if (!(cin >> n)) {
        return 0;
    }

    int pts_a = 0, pts_b = 0;
    int seq_a = 0, seq_b = 0;

    for (int i = 0; i < n; i++) {
        int x, y;
        cin >> x >> y;

        if (x > y) {
            pts_a += 1;
            if (seq_b >= 3) {
                pts_a += 2;
            }
            seq_a++;
            seq_b = 0;
            if (seq_a >= 3) {
                pts_a += 1;
            }
        } else if (y > x) {
            pts_b += 1;
            if (seq_a >= 3) {
                pts_b += 2;
            }
            seq_b++;
            seq_a = 0;
            if (seq_b >= 3) {
                pts_b += 1;
            }
        } else {
            seq_a = 0;
            seq_b = 0;
        }
    }

    cout << pts_a << " " << pts_b << "\\n";
    if (pts_a > pts_b) {
        cout << "A\\n";
    } else if (pts_b > pts_a) {
        cout << "B\\n";
    } else {
        cout << "EMPATE\\n";
    }

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'Os bilhetes de Noether',
    'T02',
    't02_os_bilhetes_de_noether',
    5,
    256,
    1024,
    'Emmy Noether revolucionou a álgebra moderna e a física ao demonstrar que toda simetria esconde uma lei de conservação, debatendo teoremas em caminhadas tão empolgadas que seus grampos de cabelo ficavam pelo caminho. Em visita à Grande Final em Ouro Branco, diante da rifa solidária de uma cesta de queijos artesanais da serra organizada pelos estudantes do IFMG, ela enxergou uma elegante simetria nos canhotos.

A rifa possui **N** bilhetes numerados com todos os inteiros de `1` até **N** e utiliza uma chave inteira positiva **K**. Dois bilhetes distintos `(a, b)`, com `1 ≤ a < b ≤ N`, formam um **par simétrico** quando a soma `a + b` é um múltiplo exato de **K** (resto `0` na divisão por **K**). Cada par é contado uma única vez com `a < b`, e nenhum bilhete forma par consigo mesmo.

Dados o total de bilhetes **N** e a chave **K**, ajude Noether a determinar quantos pares simétricos distintos existem na rifa.',
    'Uma linha com dois inteiros **N** e **K**, representando, respectivamente, a quantidade de bilhetes numerados de `1` a **N** e o valor da chave de divisibilidade.',
    'Imprima um único inteiro: a quantidade total de pares `(a, b)` com `1 ≤ a < b ≤ N` tais que `a + b` é múltiplo de **K**.',
    '- `2 ≤ N ≤ 10^9`
- `1 ≤ K ≤ 2·10^5`',
    'Indigo',
    '#6366F1',
    '#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);

    long long n = 2, k = 1;
    if (type == "manual") {
        n = opt<long long>(2);
        k = opt<long long>(3);
    } else if (type == "k_one") {
        n = rnd.next(2LL, 1000000000LL);
        k = 1;
    } else if (type == "k_even") {
        n = rnd.next(2LL, 1000000000LL);
        k = rnd.next(1LL, 100000LL) * 2;
    } else if (type == "k_odd") {
        n = rnd.next(2LL, 1000000000LL);
        k = rnd.next(0LL, 99999LL) * 2 + 1;
    } else if (type == "n_less_k") {
        k = rnd.next(10LL, 200000LL);
        n = rnd.next(2LL, k - 1);
    } else {
        n = rnd.next(2LL, 1000000000LL);
        k = rnd.next(1LL, 200000LL);
    }

    cout << n << " " << k << "\\n";
    return 0;
}
',
    'gen manual 2 1 > $
gen manual 2 2 > $
gen manual 2 3 > $
gen manual 2 200000 > $
gen manual 1000000000 1 > $
gen manual 1000000000 2 > $
gen manual 1000000000 3 > $
gen manual 1000000000 200000 > $
gen manual 1000000000 199999 > $
gen manual 999999999 200000 > $
gen manual 199999 200000 > $
gen manual 200000 200000 > $
gen k_one 1 > $
gen k_one 2 > $
gen k_one 3 > $
gen k_one 4 > $
gen k_one 5 > $
gen k_one 6 > $
gen k_one 7 > $
gen k_one 8 > $
gen k_one 9 > $
gen k_one 10 > $
gen k_one 11 > $
gen k_one 12 > $
gen k_one 13 > $
gen k_one 14 > $
gen k_one 15 > $
gen k_even 7 > $
gen k_even 14 > $
gen k_even 21 > $
gen k_even 28 > $
gen k_even 35 > $
gen k_even 42 > $
gen k_even 49 > $
gen k_even 56 > $
gen k_even 63 > $
gen k_even 70 > $
gen k_even 77 > $
gen k_even 84 > $
gen k_even 91 > $
gen k_even 98 > $
gen k_even 105 > $
gen k_even 112 > $
gen k_even 119 > $
gen k_even 126 > $
gen k_even 133 > $
gen k_odd 11 > $
gen k_odd 22 > $
gen k_odd 33 > $
gen k_odd 44 > $
gen k_odd 55 > $
gen k_odd 66 > $
gen k_odd 77 > $
gen k_odd 88 > $
gen k_odd 99 > $
gen k_odd 110 > $
gen k_odd 121 > $
gen k_odd 132 > $
gen k_odd 143 > $
gen k_odd 154 > $
gen k_odd 165 > $
gen k_odd 176 > $
gen k_odd 187 > $
gen k_odd 198 > $
gen k_odd 209 > $
gen n_less_k 13 > $
gen n_less_k 26 > $
gen n_less_k 39 > $
gen n_less_k 52 > $
gen n_less_k 65 > $
gen n_less_k 78 > $
gen n_less_k 91 > $
gen n_less_k 104 > $
gen n_less_k 117 > $
gen n_less_k 130 > $
gen n_less_k 143 > $
gen n_less_k 156 > $
gen n_less_k 169 > $
gen n_less_k 182 > $
gen n_less_k 195 > $
gen random 1360 > $
gen random 1377 > $
gen random 1394 > $
gen random 1411 > $
gen random 1428 > $
gen random 1445 > $
gen random 1462 > $
gen random 1479 > $
gen random 1496 > $
gen random 1513 > $
gen random 1530 > $
gen random 1547 > $
gen random 1564 > $
gen random 1581 > $
gen random 1598 > $
gen random 1615 > $
gen random 1632 > $
gen random 1649 > $
gen random 1666 > $
gen random 1683 > $
gen random 1700 > $
gen random 1717 > $
',
    '[{"input": "7 4\\n", "output": "5\\n", "is_sample": true}, {"input": "6 3\\n", "output": "5\\n", "is_sample": true}, {"input": "100000 2\\n", "output": "2499950000\\n", "is_sample": true}]',
    '#include <iostream>
#include <vector>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    long long n, k;
    if (cin >> n >> k) {
        long long q = n / k;
        long long s = n % k;

        vector<long long> cnt(k, q);
        for (long long r = 1; r <= s; ++r) {
            cnt[r]++;
        }

        long long pares = cnt[0] * (cnt[0] - 1) / 2;
        for (long long r = 1; r * 2 < k; ++r) {
            pares += cnt[r] * cnt[k - r];
        }
        if (k % 2 == 0) {
            long long meio = k / 2;
            pares += cnt[meio] * (cnt[meio] - 1) / 2;
        }

        cout << pares << "\\n";
    }

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'Listagens de Margaret',
    'T03',
    't03_listagens_de_margaret',
    5,
    256,
    1024,
    'Margaret Hamilton, engenheira-chefe do software de bordo da missão Apollo 11 — eternizada na clássica fotografia ao lado de uma pilha de listagens impressas da sua própria altura —, visitou a central de logística da Grande Final em Ouro Branco e achou o acúmulo de pastas de entrega de balões do mascote PATO alto demais até para os padrões da NASA.

Para compactar a papelada dos campi do IFMG, Margaret montou uma bancada vertical inicialmente vazia que recebe **N** pastas uma a uma, sempre depositadas no topo. A *i*-ésima pasta chega com nível inteiro **A_i**; logo após ser colocada no topo, se houver ao menos duas pastas na bancada e as duas do topo tiverem o mesmo nível `X`, ambas se fundem em uma única pasta de nível `X + 1` no topo. Essa fusão repete-se em cascata enquanto as duas pastas do topo tiverem níveis iguais, antes que a próxima pasta da fila seja colocada.

Dada a sequência de níveis das **N** pastas recebidas, ajude Margaret a determinar quantas pastas restarão na bancada ao final do processo e quais serão os seus níveis, da base para o topo.',
    'A primeira linha contém um inteiro **N**, a quantidade de pastas recebidas. A segunda linha contém **N** inteiros **A_1, A_2, ..., A_N**, que são os níveis de cada pasta na ordem em que chegam à bancada.',
    'Na primeira linha, imprima um inteiro **K**, a quantidade de pastas restantes na bancada ao final. Na segunda linha, imprima **K** inteiros separados por espaço representando os níveis das pastas finais, em ordem da base para o topo.',
    '- `1 ≤ N ≤ 2·10^5`
- `1 ≤ A_i ≤ 10^9`',
    'Roxo',
    '#8B5CF6',
    '#include "testlib.h"
#include <iostream>
#include <vector>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);

    vector<long long> a(n);
    if (type == "all_equal") {
        long long v = opt<long long>(3, 1000000000LL);
        for (int i = 0; i < n; ++i) a[i] = v;
    } else if (type == "cascade") {
        long long base = 1000000000LL;
        for (int i = 0; i < n - 1; ++i) a[i] = base - i;
        a[n - 1] = a[max(0, n - 2)];
    } else if (type == "multi_cascade") {
        // Prefixo não fundível (pilha alta ~n/2) seguido de várias cascatas intermediárias
        int half = n / 2;
        for (int i = 0; i < half; ++i) a[i] = 1000000000LL - i * 10LL;
        int rem = n - half;
        int idx = half;
        long long top = 500000LL;
        while (idx < n) {
            int block = min(rem, 1024);
            for (int j = 0; j < block - 1 && idx < n; ++j) a[idx++] = top - j;
            if (idx < n) a[idx++] = top - max(0, block - 2);
            top -= 2000;
            rem = n - idx;
        }
    } else if (type == "distinct_inc") {
        for (int i = 0; i < n; ++i) a[i] = i + 1;
    } else if (type == "all_distinct") {
        for (int i = 0; i < n; ++i) a[i] = (i % 2 == 0) ? 10 : 20;
    } else if (type == "small_vals") {
        for (int i = 0; i < n; ++i) a[i] = rnd.next(1LL, 8LL);
    } else {
        for (int i = 0; i < n; ++i) a[i] = rnd.next(1LL, 1000000000LL);
    }

    cout << n << "\\n";
    for (int i = 0; i < n; ++i) cout << a[i] << (i + 1 == n ? "" : " ");
    cout << "\\n";
    return 0;
}
',
    'gen all_equal 1 1 > $
gen all_equal 1 1000000000 > $
gen all_equal 131072 1000000000 > $
gen all_equal 200000 1000000000 > $
gen cascade 200000 1 > $
gen multi_cascade 200000 2 > $
gen distinct_inc 200000 3 > $
gen all_distinct 200000 4 > $
gen small_vals 200000 5 > $
gen random 200000 6 > $
gen all_equal 3 1000000000 > $
gen cascade 3 1 > $
gen multi_cascade 3 1 > $
gen distinct_inc 3 1 > $
gen small_vals 3 1 > $
gen random 3 1 > $
gen all_equal 4 1000000000 > $
gen cascade 4 1 > $
gen multi_cascade 4 1 > $
gen distinct_inc 4 1 > $
gen small_vals 4 1 > $
gen random 4 1 > $
gen all_equal 8 1000000000 > $
gen cascade 8 1 > $
gen multi_cascade 8 1 > $
gen distinct_inc 8 1 > $
gen small_vals 8 1 > $
gen random 8 1 > $
gen all_equal 16 1000000000 > $
gen cascade 16 1 > $
gen multi_cascade 16 1 > $
gen distinct_inc 16 1 > $
gen small_vals 16 1 > $
gen random 16 1 > $
gen all_equal 64 1000000000 > $
gen cascade 64 1 > $
gen multi_cascade 64 1 > $
gen distinct_inc 64 1 > $
gen small_vals 64 1 > $
gen random 64 1 > $
gen all_equal 500 1000000000 > $
gen cascade 500 1 > $
gen multi_cascade 500 1 > $
gen distinct_inc 500 1 > $
gen small_vals 500 1 > $
gen random 500 1 > $
gen all_equal 1000 1000000000 > $
gen cascade 1000 1 > $
gen multi_cascade 1000 1 > $
gen distinct_inc 1000 1 > $
gen small_vals 1000 1 > $
gen random 1000 1 > $
gen all_equal 5000 1000000000 > $
gen cascade 5000 1 > $
gen multi_cascade 5000 1 > $
gen distinct_inc 5000 1 > $
gen small_vals 5000 1 > $
gen random 5000 1 > $
gen all_equal 20000 1000000000 > $
gen cascade 20000 1 > $
gen multi_cascade 20000 1 > $
gen distinct_inc 20000 1 > $
gen small_vals 20000 1 > $
gen random 20000 1 > $
gen all_equal 50000 1000000000 > $
gen cascade 50000 1 > $
gen multi_cascade 50000 1 > $
gen distinct_inc 50000 1 > $
gen small_vals 50000 1 > $
gen random 50000 1 > $
gen all_equal 100000 1000000000 > $
gen cascade 100000 1 > $
gen multi_cascade 100000 1 > $
gen distinct_inc 100000 1 > $
gen small_vals 100000 1 > $
gen random 100000 1 > $
gen all_equal 199999 1000000000 > $
gen cascade 199999 1 > $
gen multi_cascade 199999 1 > $
gen distinct_inc 199999 1 > $
gen small_vals 199999 1 > $
gen random 199999 1 > $
gen multi_cascade 164426 82 > $
gen random 166419 83 > $
gen multi_cascade 168412 84 > $
gen random 170405 85 > $
gen multi_cascade 172398 86 > $
gen random 174391 87 > $
gen multi_cascade 176384 88 > $
gen random 178377 89 > $
gen multi_cascade 180370 90 > $
gen random 182363 91 > $
gen multi_cascade 184356 92 > $
gen random 186349 93 > $
gen multi_cascade 188342 94 > $
gen random 190335 95 > $
gen multi_cascade 192328 96 > $
gen random 194321 97 > $
gen multi_cascade 196314 98 > $
gen random 198307 99 > $
gen multi_cascade 2300 100 > $
gen random 4293 101 > $
',
    '[{"input": "4\\n3 2 1 1\\n", "output": "1\\n4\\n", "is_sample": true}, {"input": "8\\n2 2 5 1 1 2 3 4\\n", "output": "2\\n3 6\\n", "is_sample": true}, {"input": "5\\n10 20 10 20 10\\n", "output": "5\\n10 20 10 20 10\\n", "is_sample": true}]',
    '#include <iostream>
#include <vector>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n;
    if (!(cin >> n)) return 0;

    vector<long long> st;
    st.reserve(n);

    for (int i = 0; i < n; ++i) {
        long long x;
        cin >> x;
        st.push_back(x);
        while (st.size() >= 2 && st.back() == st[st.size() - 2]) {
            st.pop_back();
            st.back()++;
        }
    }

    cout << st.size() << "\\n";
    for (size_t i = 0; i < st.size(); ++i) {
        if (i > 0) cout << " ";
        cout << st[i];
    }
    cout << "\\n";

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'O painel de Hamming',
    'T04',
    't04_o_painel_de_hamming',
    5,
    256,
    1024,
    'Richard Hamming, criador dos célebres códigos corretores de erros no Bell Labs, admirava em Ouro Branco um painel quadrado de azulejos de pedra-sabão esculpido por artesãos de Congonhas e Ouro Preto a pedido do mascote PATO, enquanto a oficina anotava cada rotação e espelhamento aplicados à peça.

O painel é uma matriz de **N** linhas (de `1` a **N**, de cima para baixo) por **N** colunas (de `1` a **N**, da esquerda para a direita). A partir da disposição inicial, executa-se da esquerda para a direita uma cadeia **S** de **Q** comandos sobre o painel atual: `D` gira o painel `90°` no sentido horário, levando `(i, j)` para `(j, N + 1 - i)`; `E` gira `90°` no sentido anti-horário, levando `(i, j)` para `(N + 1 - j, i)`; `H` espelha horizontalmente (inverte as colunas), levando `(i, j)` para `(i, N + 1 - j)`; e `V` espelha verticalmente (inverte as linhas), levando `(i, j)` para `(N + 1 - i, j)`.

Dados o painel inicial e a sequência de **Q** comandos, ajude Richard Hamming a determinar a disposição final do painel.',
    'A primeira linha contém dois inteiros **N** e **Q**, que são, respectivamente, a dimensão do painel e a quantidade de comandos. As **N** linhas seguintes contêm **N** inteiros cada, os valores **A_ij** inicialmente na linha **i** e coluna **j**. A última linha contém uma cadeia **S** de comprimento **Q**, formada apenas pelos caracteres `D`, `E`, `H` e `V`.',
    'Imprima **N** linhas, cada uma contendo **N** inteiros separados por espaço, representando o estado final do painel após todos os **Q** comandos.',
    '- `1 ≤ N ≤ 500`
- `1 ≤ Q ≤ 2·10^5`
- `1 ≤ A_ij ≤ 10^6`',
    'Laranja',
    '#F97316',
    '#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 4);
    int q = opt<int>(3, 5);

    cout << n << " " << q << "\\n";
    int cnt = 1;
    for (int i = 0; i < n; ++i) {
        for (int j = 0; j < n; ++j) {
            int val = (type == "random") ? rnd.next(1, 1000000) : cnt++;
            cout << val << (j + 1 == n ? "" : " ");
        }
        cout << "\\n";
    }

    string s = "";
    if (type == "sym") {
        // Simetrias D4 respeitando paridade:
        // 0..3 (par):  0=I ("HH"), 1=DD ("DD"), 2=DH ("DH"), 3=EH ("EH")
        // 4..7 (ímpar): 4=D ("D"), 5=E ("E"), 6=H ("H"), 7=V ("V")
        int sym = opt<int>(4, 0) % 8;
        const char* bases[] = {"HH", "DD", "DH", "EH", "D", "E", "H", "V"};
        const char* id_pairs[] = {"HH", "VV", "DE", "ED"};
        s = bases[sym];
        bool is_odd = (sym >= 4);
        if (is_odd && (q % 2 == 0)) q = max(1, q - 1);
        if (!is_odd && (q % 2 == 1)) q = max(2, q - 1);
        while ((int)s.size() + 2 <= q) {
            s += id_pairs[rnd.next(0, 3)];
        }
        // Garantido s.size() == q exato sem truncamento!
    } else {
        const char cmds[] = {\'D\', \'E\', \'H\', \'V\'};
        for (int i = 0; i < q; ++i) s += cmds[rnd.next(0, 3)];
    }

    cout << s << "\\n";
    return 0;
}
',
    'gen sym 1 2 0 > $
gen sym 500 200000 0 > $
gen sym 500 200000 1 > $
gen sym 500 200000 2 > $
gen sym 500 200000 3 > $
gen sym 500 199999 4 > $
gen sym 500 199999 5 > $
gen sym 500 199999 6 > $
gen sym 500 199999 7 > $
gen random 500 200000 > $
gen sym 2 4 0 > $
gen sym 2 6 1 > $
gen sym 2 8 2 > $
gen sym 2 10 3 > $
gen sym 2 13 4 > $
gen sym 2 15 5 > $
gen sym 2 17 6 > $
gen sym 2 19 7 > $
gen sym 3 4 0 > $
gen sym 3 6 1 > $
gen sym 3 8 2 > $
gen sym 3 10 3 > $
gen sym 3 13 4 > $
gen sym 3 15 5 > $
gen sym 3 17 6 > $
gen sym 3 19 7 > $
gen sym 4 4 0 > $
gen sym 4 6 1 > $
gen sym 4 8 2 > $
gen sym 4 10 3 > $
gen sym 4 13 4 > $
gen sym 4 15 5 > $
gen sym 4 17 6 > $
gen sym 4 19 7 > $
gen sym 10 4 0 > $
gen sym 10 6 1 > $
gen sym 10 8 2 > $
gen sym 10 10 3 > $
gen sym 10 13 4 > $
gen sym 10 15 5 > $
gen sym 10 17 6 > $
gen sym 10 19 7 > $
gen sym 50 4 0 > $
gen sym 50 6 1 > $
gen sym 50 8 2 > $
gen sym 50 10 3 > $
gen sym 50 13 4 > $
gen sym 50 15 5 > $
gen sym 50 17 6 > $
gen sym 50 19 7 > $
gen sym 200 4 0 > $
gen sym 200 6 1 > $
gen sym 200 8 2 > $
gen sym 200 10 3 > $
gen sym 200 13 4 > $
gen sym 200 15 5 > $
gen sym 200 17 6 > $
gen sym 200 19 7 > $
gen random 338 115926 > $
gen random 369 117923 > $
gen random 400 119920 > $
gen random 431 121917 > $
gen random 462 123914 > $
gen random 493 125911 > $
gen random 34 127908 > $
gen random 65 129905 > $
gen random 96 131902 > $
gen random 127 133899 > $
gen random 158 135896 > $
gen random 189 137893 > $
gen random 220 139890 > $
gen random 251 141887 > $
gen random 282 143884 > $
gen random 313 145881 > $
gen random 344 147878 > $
gen random 375 149875 > $
gen random 406 151872 > $
gen random 437 153869 > $
gen random 468 155866 > $
gen random 499 157863 > $
gen random 40 159860 > $
gen random 71 161857 > $
gen random 102 163854 > $
gen random 133 165851 > $
gen random 164 167848 > $
gen random 195 169845 > $
gen random 226 171842 > $
gen random 257 173839 > $
gen random 288 175836 > $
gen random 319 177833 > $
gen random 350 179830 > $
gen random 381 181827 > $
gen random 412 183824 > $
gen random 443 185821 > $
gen random 474 187818 > $
gen random 15 189815 > $
gen random 46 191812 > $
gen random 77 193809 > $
gen random 108 195806 > $
gen random 139 197803 > $
gen random 170 199800 > $
gen random 201 1897 > $
',
    '[{"input": "3 2\\n1 2 3\\n4 5 6\\n7 8 9\\nDH\\n", "output": "1 4 7\\n2 5 8\\n3 6 9\\n", "is_sample": true}, {"input": "2 5\\n10 20\\n30 40\\nEEVHD\\n", "output": "30 10\\n40 20\\n", "is_sample": true}, {"input": "1 4\\n42\\nDEHV\\n", "output": "42\\n", "is_sample": true}]',
    '#include <iostream>
#include <string>
#include <vector>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n, q;
    if (!(cin >> n >> q)) {
        return 0;
    }

    vector<vector<int>> a(n, vector<int>(n));
    for (int i = 0; i < n; i++) {
        for (int j = 0; j < n; j++) {
            cin >> a[i][j];
        }
    }

    string s;
    cin >> s;

    // Representa onde uma celula original (r, c) (0-indexada) vai parar:
    // nr = swapped ? c : r;  nc = swapped ? r : c;
    // se flip_r -> nr = n - 1 - nr;
    // se flip_c -> nc = n - 1 - nc;
    bool swapped = false;
    bool flip_r = false;
    bool flip_c = false;

    for (char cmd : s) {
        if (cmd == \'H\') {
            flip_c = !flip_c;
        } else if (cmd == \'V\') {
            flip_r = !flip_r;
        } else if (cmd == \'D\') {
            // (nr, nc) -> (nc, n - 1 - nr)
            bool novo_flip_r = flip_c;
            bool novo_flip_c = !flip_r;
            swapped = !swapped;
            flip_r = novo_flip_r;
            flip_c = novo_flip_c;
        } else if (cmd == \'E\') {
            // (nr, nc) -> (n - 1 - nc, nr)
            bool novo_flip_r = !flip_c;
            bool novo_flip_c = flip_r;
            swapped = !swapped;
            flip_r = novo_flip_r;
            flip_c = novo_flip_c;
        }
    }

    vector<vector<int>> res(n, vector<int>(n));
    for (int r = 0; r < n; r++) {
        for (int c = 0; c < n; c++) {
            int nr = swapped ? c : r;
            int nc = swapped ? r : c;
            if (flip_r) {
                nr = n - 1 - nr;
            }
            if (flip_c) {
                nc = n - 1 - nc;
            }
            res[nr][nc] = a[r][c];
        }
    }

    for (int i = 0; i < n; i++) {
        for (int j = 0; j < n; j++) {
            if (j > 0) {
                cout << " ";
            }
            cout << res[i][j];
        }
        cout << "\\n";
    }

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'Os volumes de Knuth',
    'G01',
    'g01_os_volumes_de_knuth',
    8,
    256,
    1024,
    'Donald Knuth, autor da monumental série *The Art of Computer Programming* e famoso por premiar com cheques de US$ 2,56 quem encontra qualquer falha em seus livros, foi convidado a supervisionar a edição especial dos anais da Grande Final em Ouro Branco, reunindo crônicas dos campi do IFMG e ilustrações do mascote PATO.

Os anais contam com **N** capítulos numerados em sequência de `1` a **N**, onde o *i*-ésimo capítulo possui **A_i** páginas. Knuth precisa dividir todos os capítulos em **no máximo K** volumes não vazios, mantendo rigorosamente a ordem original e sem partir nenhum capítulo ao meio — isto é, cada volume recebe um bloco contínuo de capítulos consecutivos. Para que nenhum exemplar entorte a prateleira, ele deseja minimizar a quantidade de páginas do volume mais grosso da coleção.

Dados o total de capítulos **N**, o limite **K** de volumes e o número de páginas de cada capítulo, ajude Knuth a determinar a menor soma máxima de páginas possível em um volume.',
    'A primeira linha contém dois inteiros **N** e **K**, que são, respectivamente, a quantidade de capítulos e o número máximo de volumes permitidos. A segunda linha contém **N** inteiros **A_1, A_2, ..., A_N**, que representam o número de páginas de cada capítulo na ordem de publicação.',
    'Imprima um único inteiro: a menor quantidade máxima de páginas possível para o volume mais volumoso da divisão.',
    '- `1 ≤ K ≤ N ≤ 2·10^5`
- `1 ≤ A_i ≤ 10^9`',
    'Vermelho',
    '#EF4444',
    '#include "testlib.h"
#include <iostream>
#include <vector>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);
    int k = opt<int>(3, 3);
    if (k > n) k = n;

    vector<long long> a(n);
    if (type == "all_max") {
        for (int i = 0; i < n; ++i) a[i] = 1000000000LL;
    } else if (type == "dominant") {
        for (int i = 0; i < n; ++i) a[i] = rnd.next(1LL, 1000LL);
        a[rnd.next(0, n - 1)] = 1000000000LL;
    } else if (type == "alternating_bs") {
        // Alterna elementos grandes e pequenos para testar limites finos da busca binária
        for (int i = 0; i < n; ++i) a[i] = (i % 2 == 0) ? 900000000LL : 200000000LL;
    } else if (type == "all_one") {
        for (int i = 0; i < n; ++i) a[i] = 1;
    } else {
        for (int i = 0; i < n; ++i) a[i] = rnd.next(1LL, 1000000000LL);
    }

    cout << n << " " << k << "\\n";
    for (int i = 0; i < n; ++i) cout << a[i] << (i + 1 == n ? "" : " ");
    cout << "\\n";
    return 0;
}
',
    'gen all_max 1 1 > $
gen all_max 200000 1 > $
gen all_max 200000 200000 > $
gen all_max 200000 100000 > $
gen alternating_bs 200000 75000 > $
gen alternating_bs 200000 133333 > $
gen dominant 200000 50 > $
gen all_one 200000 3 > $
gen random 200000 1000 > $
gen random 2 1 3 > $
gen dominant 2 1 3 > $
gen random 2 2 3 > $
gen dominant 2 2 3 > $
gen random 5 1 6 > $
gen dominant 5 1 6 > $
gen random 5 2 6 > $
gen dominant 5 2 6 > $
gen random 5 5 6 > $
gen dominant 5 5 6 > $
gen random 10 1 11 > $
gen dominant 10 1 11 > $
gen random 10 5 11 > $
gen dominant 10 5 11 > $
gen random 10 10 11 > $
gen dominant 10 10 11 > $
gen random 50 1 17 > $
gen dominant 50 1 13 > $
gen random 50 25 17 > $
gen dominant 50 25 13 > $
gen random 50 50 17 > $
gen dominant 50 50 13 > $
gen random 100 1 16 > $
gen dominant 100 1 6 > $
gen random 100 50 16 > $
gen dominant 100 50 6 > $
gen random 100 100 16 > $
gen dominant 100 100 6 > $
gen random 1000 1 15 > $
gen dominant 1000 1 13 > $
gen random 1000 500 15 > $
gen dominant 1000 500 13 > $
gen random 1000 1000 15 > $
gen dominant 1000 1000 13 > $
gen random 10000 1 5 > $
gen dominant 10000 1 7 > $
gen random 10000 5000 5 > $
gen dominant 10000 5000 7 > $
gen random 10000 10000 5 > $
gen dominant 10000 10000 7 > $
gen random 50000 1 4 > $
gen dominant 50000 1 12 > $
gen random 50000 25000 4 > $
gen dominant 50000 25000 12 > $
gen random 50000 50000 4 > $
gen dominant 50000 50000 12 > $
gen random 100000 1 7 > $
gen dominant 100000 1 4 > $
gen random 100000 50000 7 > $
gen dominant 100000 50000 4 > $
gen random 100000 100000 7 > $
gen dominant 100000 100000 4 > $
gen random 199999 1 12 > $
gen dominant 199999 1 6 > $
gen random 199999 99999 12 > $
gen dominant 199999 99999 6 > $
gen random 199999 199999 12 > $
gen dominant 199999 199999 6 > $
gen random 134033 4892 67 > $
gen random 136032 4965 68 > $
gen alternating_bs 138031 5038 69 > $
gen random 140030 5111 70 > $
gen random 142029 5184 71 > $
gen alternating_bs 144028 5257 72 > $
gen random 146027 5330 73 > $
gen random 148026 5403 74 > $
gen alternating_bs 150025 5476 75 > $
gen random 152024 5549 76 > $
gen random 154023 5622 77 > $
gen alternating_bs 156022 5695 78 > $
gen random 158021 5768 79 > $
gen random 160020 5841 80 > $
gen alternating_bs 162019 5914 81 > $
gen random 164018 5987 82 > $
gen random 166017 6060 83 > $
gen alternating_bs 168016 6133 84 > $
gen random 170015 6206 85 > $
gen random 172014 6279 86 > $
gen alternating_bs 174013 6352 87 > $
gen random 176012 6425 88 > $
gen random 178011 6498 89 > $
gen alternating_bs 180010 6571 90 > $
gen random 182009 6644 91 > $
gen random 184008 6717 92 > $
gen alternating_bs 186007 6790 93 > $
gen random 188006 6863 94 > $
gen random 190005 6936 95 > $
gen alternating_bs 192004 7009 96 > $
gen random 194003 7082 97 > $
gen random 196002 7155 98 > $
gen alternating_bs 198001 7228 99 > $
gen random 100 1 100 > $
gen random 2099 1077 101 > $
',
    '[{"input": "5 3\\n7 2 5 10 8\\n", "output": "14\\n", "is_sample": true}, {"input": "4 2\\n10 10 10 100\\n", "output": "100\\n", "is_sample": true}, {"input": "6 3\\n4 3 2 6 1 5\\n", "output": "8\\n", "is_sample": true}]',
    '#include <iostream>
#include <vector>
#include <algorithm>
#include <numeric>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n, k;
    if (!(cin >> n >> k)) return 0;

    vector<long long> a(n);
    long long lo = 0, hi = 0;
    for (int i = 0; i < n; ++i) {
        cin >> a[i];
        lo = max(lo, a[i]);
        hi += a[i];
    }

    auto cabe = [&](long long cap) -> bool {
        int volumes = 1;
        long long atual = 0;
        for (int i = 0; i < n; ++i) {
            if (atual + a[i] <= cap) {
                atual += a[i];
            } else {
                ++volumes;
                atual = a[i];
                if (volumes > k) return false;
            }
        }
        return true;
    };

    while (lo < hi) {
        long long mid = lo + (hi - lo) / 2;
        if (cabe(mid)) {
            hi = mid;
        } else {
            lo = mid + 1;
        }
    }

    cout << lo << "\\n";

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'Placar dinâmico de Tarjan',
    'G02',
    'g02_placar_din_mico_de_tarjan',
    8,
    256,
    1024,
    'Robert Tarjan, vencedor do Prêmio Turing e lendário arquiteto de algoritmos enxutos, assumiu a auditoria em tempo real do painel eletrônico da Grande Final em Ouro Branco. Enquanto o mascote PATO corre entre os corredores entregando balões às delegações de Betim, Ponte Nova e demais campi do IFMG, Tarjan exige que cada estatística pedida pelo locutor seja respondida sem um único milissegundo de desperdício.

O salão conta com **N** bancadas alinhadas e numeradas de `1` a **N**, que iniciam a competição com pontuações **A_1, A_2, ..., A_N**. Ao longo da prova ocorrem **Q** eventos em ordem cronológica: um evento `1 P X` registra um ajuste na bancada **P**, somando o inteiro **X** (positivo, zero ou negativo) à sua pontuação atual; já um evento `2 L R` consulta a soma total das pontuações atuais das bancadas situadas no intervalo contínuo de **L** até **R**, inclusive.

Dadas as pontuações iniciais das **N** bancadas e a sequência de **Q** eventos, ajude Tarjan a responder com exatidão a cada consulta de intervalo realizada.',
    'A primeira linha contém dois inteiros **N** e **Q**, que são, respectivamente, o número de bancadas e a quantidade de eventos. A segunda linha contém **N** inteiros **A_1, A_2, ..., A_N**, representando a pontuação inicial de cada bancada. Cada uma das próximas **Q** linhas descreve um evento no formato `1 P X` (somar **X** à pontuação da bancada **P**) ou `2 L R` (consultar a soma atual da bancada **L** até a bancada **R**, inclusive).',
    'Para cada evento do tipo `2 L R`, imprima uma linha contendo a soma atual das pontuações das bancadas de **L** até **R**.',
    '- `1 ≤ N, Q ≤ 2·10^5`
- `-10^9 ≤ A_i, X ≤ 10^9`
- `1 ≤ P ≤ N`
- `1 ≤ L ≤ R ≤ N`
- Há pelo menos um evento do tipo `2`.',
    'Verde',
    '#10B981',
    '#include "testlib.h"
#include <iostream>
#include <vector>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);
    int q = opt<int>(3, 10);

    cout << n << " " << q << "\\n";
    for (int i = 0; i < n; ++i) {
        long long v = 0;
        if (type == "extremes") v = (i % 2 == 0) ? 1000000000LL : -1000000000LL;
        else if (type == "all_max") v = 1000000000LL;
        else if (type == "zero_updates") v = 0;
        else v = rnd.next(-1000000000LL, 1000000000LL);
        cout << v << (i + 1 == n ? "" : " ");
    }
    cout << "\\n";

    for (int i = 0; i < q; ++i) {
        bool force_query = (i == q - 1);
        int op = force_query ? 2 : rnd.next(1, 2);
        if (type == "mostly_updates" && !force_query) {
            op = (rnd.next(1, 10) <= 8) ? 1 : 2;
        } else if (type == "mostly_queries") {
            op = (i % 10 == 0 && !force_query) ? 1 : 2;
        } else if (type == "alternating_extremes") {
            op = (i % 2 == 0 && !force_query) ? 1 : 2;
        }

        if (op == 1) {
            int p = (type == "alternating_extremes") ? 1 : rnd.next(1, n);
            long long x = 0;
            if (type == "all_max") x = 1000000000LL;
            else if (type == "zero_updates") x = (i % 2 == 0) ? 0LL : rnd.next(-1000000000LL, 1000000000LL);
            else if (type == "alternating_extremes") x = (i % 4 == 0) ? 1000000000LL : -1000000000LL;
            else x = rnd.next(-1000000000LL, 1000000000LL);
            cout << "1 " << p << " " << x << "\\n";
        } else {
            int l = rnd.next(1, n);
            int r = rnd.next(l, n);
            if (type == "full_range" || type == "alternating_extremes") { l = 1; r = n; }
            cout << "2 " << l << " " << r << "\\n";
        }
    }
    return 0;
}
',
    'gen extremes 1 1 1 > $
gen zero_updates 1 1 2 > $
gen extremes 1 200000 3 > $
gen all_max 200000 1 4 > $
gen all_max 200000 200000 5 > $
gen extremes 200000 200000 6 > $
gen full_range 200000 200000 7 > $
gen mostly_updates 200000 200000 8 > $
gen mostly_queries 200000 200000 9 > $
gen alternating_extremes 200000 200000 10 > $
gen zero_updates 200000 200000 11 > $
gen random 200000 200000 12 > $
gen extremes 2 2 3 > $
gen full_range 2 2 3 > $
gen mostly_updates 2 2 3 > $
gen mostly_queries 2 2 3 > $
gen zero_updates 2 2 3 > $
gen random 2 2 3 > $
gen extremes 5 5 6 > $
gen full_range 5 5 6 > $
gen mostly_updates 5 5 6 > $
gen mostly_queries 5 5 6 > $
gen zero_updates 5 5 6 > $
gen random 5 5 6 > $
gen extremes 10 10 11 > $
gen full_range 10 10 11 > $
gen mostly_updates 10 10 11 > $
gen mostly_queries 10 10 11 > $
gen zero_updates 10 10 11 > $
gen random 10 10 11 > $
gen extremes 50 50 20 > $
gen full_range 50 50 20 > $
gen mostly_updates 50 50 20 > $
gen mostly_queries 50 50 20 > $
gen zero_updates 50 50 20 > $
gen random 50 50 20 > $
gen extremes 500 500 5 > $
gen full_range 500 500 5 > $
gen mostly_updates 500 500 5 > $
gen mostly_queries 500 500 5 > $
gen zero_updates 500 500 5 > $
gen random 500 500 5 > $
gen extremes 5000 5000 10 > $
gen full_range 5000 5000 10 > $
gen mostly_updates 5000 5000 10 > $
gen mostly_queries 5000 5000 10 > $
gen zero_updates 5000 5000 10 > $
gen random 5000 5000 10 > $
gen extremes 20000 20000 6 > $
gen full_range 20000 20000 6 > $
gen mostly_updates 20000 20000 6 > $
gen mostly_queries 20000 20000 6 > $
gen zero_updates 20000 20000 6 > $
gen random 20000 20000 6 > $
gen extremes 100000 100000 26 > $
gen full_range 100000 100000 26 > $
gen mostly_updates 100000 100000 26 > $
gen mostly_queries 100000 100000 26 > $
gen zero_updates 100000 100000 26 > $
gen random 100000 100000 26 > $
gen extremes 199999 199999 19 > $
gen full_range 199999 199999 19 > $
gen mostly_updates 199999 199999 19 > $
gen mostly_queries 199999 199999 19 > $
gen zero_updates 199999 199999 19 > $
gen random 199999 199999 19 > $
gen random 132538 132802 66 > $
gen random 134531 134799 67 > $
gen random 136524 136796 68 > $
gen random 138517 138793 69 > $
gen random 140510 140790 70 > $
gen random 142503 142787 71 > $
gen random 144496 144784 72 > $
gen random 146489 146781 73 > $
gen random 148482 148778 74 > $
gen random 150475 150775 75 > $
gen random 152468 152772 76 > $
gen random 154461 154769 77 > $
gen random 156454 156766 78 > $
gen random 158447 158763 79 > $
gen random 160440 160760 80 > $
gen random 162433 162757 81 > $
gen random 164426 164754 82 > $
gen random 166419 166751 83 > $
gen random 168412 168748 84 > $
gen random 170405 170745 85 > $
gen random 172398 172742 86 > $
gen random 174391 174739 87 > $
gen random 176384 176736 88 > $
gen random 178377 178733 89 > $
gen random 180370 180730 90 > $
gen random 182363 182727 91 > $
gen random 184356 184724 92 > $
gen random 186349 186721 93 > $
gen random 188342 188718 94 > $
gen random 190335 190715 95 > $
gen random 192328 192712 96 > $
gen random 194321 194709 97 > $
gen random 196314 196706 98 > $
gen random 198307 198703 99 > $
gen random 1300 1700 100 > $
gen random 3293 3697 101 > $
',
    '[{"input": "5 5\\n10 20 30 40 50\\n2 1 3\\n1 2 15\\n2 1 3\\n1 4 -10\\n2 2 5\\n", "output": "60\\n75\\n145\\n", "is_sample": true}, {"input": "3 4\\n0 0 0\\n1 2 100\\n1 2 -30\\n2 2 2\\n2 1 3\\n", "output": "70\\n70\\n", "is_sample": true}, {"input": "2 2\\n1000000000 1000000000\\n1 1 1000000000\\n2 1 2\\n", "output": "3000000000\\n", "is_sample": true}]',
    '#include <iostream>
#include <vector>

using namespace std;

struct Fenwick {
    int n;
    vector<long long> bit;

    Fenwick(int n) : n(n), bit(n + 1, 0) {}

    void add(int idx, long long val) {
        for (; idx <= n; idx += idx & -idx) {
            bit[idx] += val;
        }
    }

    long long query(int idx) const {
        long long s = 0;
        for (; idx > 0; idx -= idx & -idx) {
            s += bit[idx];
        }
        return s;
    }

    long long range_query(int l, int r) const {
        return query(r) - query(l - 1);
    }
};

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n, q;
    if (!(cin >> n >> q)) return 0;

    Fenwick fw(n);
    for (int i = 1; i <= n; ++i) {
        long long x;
        cin >> x;
        fw.add(i, x);
    }

    while (q--) {
        int tipo;
        cin >> tipo;
        if (tipo == 1) {
            int p;
            long long x;
            cin >> p >> x;
            fw.add(p, x);
        } else {
            int l, r;
            cin >> l >> r;
            cout << fw.range_query(l, r) << "\\n";
        }
    }

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'O cupom de Dijkstra',
    'G03',
    'g03_o_cupom_de_dijkstra',
    8,
    256,
    1024,
    'Edsger Dijkstra, célebre pioneiro da computação que declarou guerra ao comando `goto` em nome de trajetos bem estruturados, está percorrendo as estradas serranas de Minas rumo à Grande Final em Ouro Branco. Antes de partir, ele recebeu da organização um cupom VIP estampado com o mascote PATO, válido para acelerar um único trecho entre os campi do IFMG.

A malha rodoviária interliga **N** campi numerados de `1` a **N** por meio de **M** estradas de mão dupla; cada estrada conecta diretamente dois campi **U** e **V** nos dois sentidos e demanda **W** minutos de viagem. Partindo do campus `1` rumo ao campus-sede **N**, Dijkstra pode usar o cupom **no máximo uma vez** em todo o trajeto: ao aplicá-lo em uma estrada de duração **W**, aquela travessia passa a custar `⌊W / 2⌋` minutos (divisão inteira arredondada para baixo). Podem existir múltiplas estradas entre um mesmo par de campi.

Dada a malha rodoviária entre os campi, ajude Dijkstra a encontrar o menor tempo total em minutos para ir do campus `1` ao campus **N** usando o cupom no máximo uma vez, ou informe `-1` se for impossível chegar.',
    'A primeira linha contém dois inteiros **N** e **M**, que são, respectivamente, o número de campi e a quantidade de estradas. Cada uma das próximas **M** linhas contém três inteiros **U**, **V** e **W**, indicando uma estrada de mão dupla entre os campi **U** e **V** com tempo de travessia **W** minutos.',
    'Imprima um único inteiro: o menor tempo total em minutos para viajar do campus `1` ao campus **N** usando o cupom no máximo uma vez, ou `-1` se não existir caminho entre eles.',
    '- `2 ≤ N ≤ 10^5`
- `0 ≤ M ≤ 2·10^5`
- `1 ≤ U, V ≤ N`, com `U ≠ V`
- `1 ≤ W ≤ 10^9`',
    'Rosa',
    '#EC4899',
    '#include "testlib.h"
#include <iostream>
#include <vector>
#include <tuple>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);
    int m = opt<int>(3, 15);

    vector<tuple<int, int, long long>> edges;
    if (type == "empty") {
        m = 0;
    } else if (type == "disconnected") {
        // Isola o vértice N (ou particiona em [1..N-1] e {N}) garantindo M > 0 quando N >= 3
        if (n >= 3) {
            int split = max(2, n / 2);
            for (int i = 0; i < m; ++i) {
                if (rnd.next(0, 1) == 0 || n - split < 2) {
                    int u = rnd.next(1, split);
                    int v = rnd.next(1, split);
                    while (u == v) v = rnd.next(1, split);
                    edges.push_back({u, v, rnd.next(1LL, 1000000000LL)});
                } else {
                    int u = rnd.next(split + 1, n);
                    int v = rnd.next(split + 1, n);
                    while (u == v) v = rnd.next(split + 1, n);
                    edges.push_back({u, v, rnd.next(1LL, 1000000000LL)});
                }
            }
        }
    } else if (type == "greedy_trap") {
        // Caminho sem cupom: cadeia 1 -> 2 -> ... -> mid (pesos 1000) -> N (cupom reduz só 500)
        // Caminho ótimo com cupom: 1 -> hub peso 1 -> N peso ~chain_total + 101 (com cupom cai pela metade!)
        if (n < 4) {
            for (int i = 1; i < n; ++i) edges.push_back({i, i + 1, 1000LL});
            if (n == 3) {
                edges.push_back({1, 3, 2101LL});
                edges.push_back({1, 3, 2102LL});
            }
        } else {
            int mid = max(2, min(n - 2, n / 2));
            long long w_chain = 1000LL;
            for (int i = 1; i < mid; ++i) {
                edges.push_back({i, i + 1, w_chain});
            }
            edges.push_back({mid, n, w_chain});
            long long chain_total = w_chain * mid;
            long long big_edge = chain_total + 101LL;
            int hub = mid + 1;
            if (hub < n) {
                edges.push_back({1, hub, 1LL});
                edges.push_back({hub, n, big_edge});
            }
            // Adiciona ruído entre nós isolados do atalho sem violar u != v
            if (hub + 2 <= n - 1) {
                while ((int)edges.size() < m) {
                    int u = rnd.next(hub + 1, n - 1);
                    int v = rnd.next(hub + 1, n - 1);
                    while (u == v) v = rnd.next(hub + 1, n - 1);
                    edges.push_back({u, v, rnd.next(1000000LL, 1000000000LL)});
                }
            }
        }
    } else if (type == "line_max") {
        m = min(m, n - 1);
        for (int i = 1; i <= m; ++i) {
            edges.push_back({i, i + 1, 1000000000LL});
        }
    } else if (type == "multi_edges") {
        // Caminho longo 1->2->...->N com múltiplas arestas paralelas em nós intermediários
        for (int i = 1; i < n && (int)edges.size() < m; ++i) {
            long long w1 = rnd.next(500000LL, 1000000000LL);
            edges.push_back({i, i + 1, w1});
            if ((int)edges.size() < m) {
                edges.push_back({i, i + 1, rnd.next(1LL, w1)});
            }
        }
        while ((int)edges.size() < m) {
            int u = rnd.next(1, n - 1);
            int v = u + 1; // arestas paralelas ao longo do caminho
            edges.push_back({u, v, rnd.next(1LL, 1000000000LL)});
        }
    } else {
        for (int i = 2; i <= n && (int)edges.size() < m; ++i) {
            int p = rnd.next(1, i - 1);
            edges.push_back({p, i, rnd.next(1LL, 1000000000LL)});
        }
        while ((int)edges.size() < m) {
            int u = rnd.next(1, n);
            int v = rnd.next(1, n);
            while (u == v) v = rnd.next(1, n);
            edges.push_back({u, v, rnd.next(1LL, 1000000000LL)});
        }
    }

    cout << n << " " << edges.size() << "\\n";
    for (auto& [u, v, w] : edges) {
        cout << u << " " << v << " " << w << "\\n";
    }
    return 0;
}
',
    'gen empty 2 0 1 > $
gen empty 100000 0 2 > $
gen disconnected 100000 200000 3 > $
gen line_max 100000 99999 4 > $
gen multi_edges 100000 200000 5 > $
gen greedy_trap 100000 200000 6 > $
gen random 100000 200000 7 > $
gen disconnected 3 6 4 > $
gen greedy_trap 3 6 4 > $
gen multi_edges 3 6 4 > $
gen random 3 6 4 > $
gen disconnected 5 10 6 > $
gen greedy_trap 5 10 6 > $
gen multi_edges 5 10 6 > $
gen random 5 10 6 > $
gen disconnected 10 20 11 > $
gen greedy_trap 10 20 11 > $
gen multi_edges 10 20 11 > $
gen random 10 20 11 > $
gen disconnected 50 100 14 > $
gen greedy_trap 50 100 14 > $
gen multi_edges 50 100 14 > $
gen random 50 100 14 > $
gen disconnected 500 1000 20 > $
gen greedy_trap 500 1000 20 > $
gen multi_edges 500 1000 20 > $
gen random 500 1000 20 > $
gen disconnected 5000 10000 6 > $
gen greedy_trap 5000 10000 6 > $
gen multi_edges 5000 10000 6 > $
gen random 5000 10000 6 > $
gen disconnected 20000 40000 21 > $
gen greedy_trap 20000 40000 21 > $
gen multi_edges 20000 40000 21 > $
gen random 20000 40000 21 > $
gen disconnected 50000 100000 14 > $
gen greedy_trap 50000 100000 14 > $
gen multi_edges 50000 100000 14 > $
gen random 50000 100000 14 > $
gen disconnected 99999 199998 26 > $
gen greedy_trap 99999 199998 26 > $
gen multi_edges 99999 199998 26 > $
gen random 99999 199998 26 > $
gen random 42876 56335 43 > $
gen greedy_trap 43873 57645 44 > $
gen random 44870 58955 45 > $
gen random 45867 60265 46 > $
gen random 46864 61575 47 > $
gen greedy_trap 47861 62885 48 > $
gen random 48858 64195 49 > $
gen random 49855 65505 50 > $
gen random 50852 66815 51 > $
gen greedy_trap 51849 68125 52 > $
gen random 52846 69435 53 > $
gen random 53843 70745 54 > $
gen random 54840 72055 55 > $
gen greedy_trap 55837 73365 56 > $
gen random 56834 74675 57 > $
gen random 57831 75985 58 > $
gen random 58828 77295 59 > $
gen greedy_trap 59825 78605 60 > $
gen random 60822 79915 61 > $
gen random 61819 81225 62 > $
gen random 62816 82535 63 > $
gen greedy_trap 63813 83845 64 > $
gen random 64810 85155 65 > $
gen random 65807 86465 66 > $
gen random 66804 87775 67 > $
gen greedy_trap 67801 89085 68 > $
gen random 68798 90395 69 > $
gen random 69795 91705 70 > $
gen random 70792 93015 71 > $
gen greedy_trap 71789 94325 72 > $
gen random 72786 95635 73 > $
gen random 73783 96945 74 > $
gen random 74780 98255 75 > $
gen greedy_trap 75777 99565 76 > $
gen random 76774 100875 77 > $
gen random 77771 102185 78 > $
gen random 78768 103495 79 > $
gen greedy_trap 79765 104805 80 > $
gen random 80762 106115 81 > $
gen random 81759 107425 82 > $
gen random 82756 108735 83 > $
gen greedy_trap 83753 110045 84 > $
gen random 84750 111355 85 > $
gen random 85747 112665 86 > $
gen random 86744 113975 87 > $
gen greedy_trap 87741 115285 88 > $
gen random 88738 116595 89 > $
gen random 89735 117905 90 > $
gen random 90732 119215 91 > $
gen greedy_trap 91729 120525 92 > $
gen random 92726 121835 93 > $
gen random 93723 123145 94 > $
gen random 94720 124455 95 > $
gen greedy_trap 95717 125765 96 > $
gen random 96714 127075 97 > $
gen random 97711 128385 98 > $
gen random 98708 129695 99 > $
gen greedy_trap 99705 131005 100 > $
gen random 707 32320 101 > $
',
    '[{"input": "5 5\\n1 2 4\\n2 3 4\\n3 5 4\\n1 4 1\\n4 5 15\\n", "output": "8\\n", "is_sample": true}, {"input": "4 2\\n1 2 10\\n3 4 5\\n", "output": "-1\\n", "is_sample": true}, {"input": "4 3\\n1 2 1000000000\\n2 3 1000000000\\n3 4 1000000000\\n", "output": "2500000000\\n", "is_sample": true}]',
    '#include <iostream>
#include <vector>
#include <queue>
#include <tuple>
#include <algorithm>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n, m;
    if (!(cin >> n >> m)) return 0;

    vector<vector<pair<int, long long>>> adj(n + 1);
    for (int i = 0; i < m; ++i) {
        int u, v;
        long long w;
        cin >> u >> v >> w;
        adj[u].push_back({v, w});
        adj[v].push_back({u, w});
    }

    const long long INF = (1LL << 62);
    vector<vector<long long>> dist(n + 1, vector<long long>(2, INF));

    using State = tuple<long long, int, int>;
    priority_queue<State, vector<State>, greater<State>> pq;

    dist[1][0] = 0;
    pq.push({0, 1, 0});

    while (!pq.empty()) {
        auto [d, u, used] = pq.top();
        pq.pop();

        if (d > dist[u][used]) continue;

        for (auto [v, w] : adj[u]) {
            if (d + w < dist[v][used]) {
                dist[v][used] = d + w;
                pq.push({dist[v][used], v, used});
            }
            if (used == 0) {
                long long nd = d + (w / 2);
                if (nd < dist[v][1]) {
                    dist[v][1] = nd;
                    pq.push({nd, v, 1});
                }
            }
        }
    }

    long long ans = min(dist[n][0], dist[n][1]);
    if (ans >= INF) {
        cout << -1 << "\\n";
    } else {
        cout << ans << "\\n";
    }

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'A revanche de Newton',
    'G04',
    'g04_a_revanche_de_newton',
    5,
    256,
    1024,
    'Na etapa local da Maratona, o disparo de canhão de Sir Isaac Newton no alto da Serra de Ouro Branco foi resolvido tão depressa pelas equipes do IFMG que o físico inglês quase engasgou com seu chá e sua fatia de rocambole mineiro. Decidido a defender a reputação de quem formulou o cálculo antes dos vinte e cinco anos, Newton voltou ao campus com uma bancada de pêndulos para um desafio puramente aritmético.

A bancada contém **N** pêndulos numerados de `1` a **N**, onde o *i*-ésimo pêndulo oscila com período inteiro **A_i**. Considere todos os pares de índices `(i, j)` com `1 ≤ i < j ≤ N`: o par `(i, j)` entra em **ressonância harmônica** quando **A_i** divide exatamente **A_j** ou **A_j** divide exatamente **A_i** (inclusive quando **A_i = A_j**). Além disso, a **sintonia** de um par `(i, j)` é o maior inteiro positivo que divide simultaneamente **A_i** e **A_j**, mesmo que nenhum dos dois divida o outro.

Dados **N** e os períodos dos pêndulos, ajude Newton a encontrar o número total de pares em ressonância harmônica e a maior sintonia possível entre dois pêndulos distintos.',
    'A primeira linha contém um inteiro **N**, a quantidade de pêndulos. A segunda linha contém **N** inteiros **A_1, A_2, ..., A_N**, que são os períodos de cada pêndulo.',
    'Na primeira linha, imprima a quantidade de pares `(i, j)` com `1 ≤ i < j ≤ N` em ressonância harmônica. Na segunda linha, imprima a maior sintonia possível entre todos os pares `(i, j)` com `1 ≤ i < j ≤ N`.',
    '- `2 ≤ N ≤ 2·10^5`
- `1 ≤ A_i ≤ 2·10^5`',
    'Azul',
    '#3B82F6',
    '#include "testlib.h"
#include <iostream>
#include <vector>
#include <numeric>
#include <algorithm>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);

    vector<int> a(n);
    if (type == "all_one") {
        for (int i = 0; i < n; ++i) a[i] = 1;
    } else if (type == "all_max") {
        for (int i = 0; i < n; ++i) a[i] = 200000;
    } else if (type == "perm") {
        for (int i = 0; i < n; ++i) a[i] = 1 + (i % 200000);
        shuffle(a.begin(), a.end());
    } else if (type == "hidden_gcd") {
        // Maior sintonia D não está presente no vetor (fd[D] == 0, mult_estritos[D] >= 2)
        int d = opt<int>(3, 66653); // 2*d=133306, 3*d=199959 <= 200000
        a[0] = 2 * d;
        a[1] = 3 * d;
        // Demais elementos pequenos coprimos/primos para nunca bater sintonia >= d
        vector<int> small_primes = {2, 3, 5, 7, 11, 13, 17, 19, 23, 29, 31, 37, 41};
        for (int i = 2; i < n; ++i) a[i] = small_primes[i % small_primes.size()];
        shuffle(a.begin(), a.end());
    } else if (type == "all_primes") {
        vector<bool> is_p(200001, true);
        vector<int> primes;
        for (int i = 2; i <= 200000; ++i) {
            if (is_p[i]) {
                primes.push_back(i);
                for (long long j = 1LL * i * i; j <= 200000; j += i) is_p[j] = false;
            }
        }
        n = min(n, (int)primes.size());
        a.resize(n);
        for (int i = 0; i < n; ++i) a[i] = primes[i];
        shuffle(a.begin(), a.end());
    } else if (type == "top_half") {
        // 100001..200000 -> 0 pares em ressonância!
        n = min(n, 100000);
        a.resize(n);
        for (int i = 0; i < n; ++i) a[i] = 100001 + i;
        shuffle(a.begin(), a.end());
    } else if (type == "highly_composite") {
        int vals[] = {166320, 196560, 184800, 110880, 151200};
        for (int i = 0; i < n; ++i) a[i] = vals[i % 5];
        shuffle(a.begin(), a.end());
    } else if (type == "multiples_of_two") {
        for (int i = 0; i < n; ++i) a[i] = 2 * rnd.next(1, 100000);
    } else {
        for (int i = 0; i < n; ++i) a[i] = rnd.next(1, 200000);
    }

    cout << a.size() << "\\n";
    for (size_t i = 0; i < a.size(); ++i) cout << a[i] << (i + 1 == a.size() ? "" : " ");
    cout << "\\n";
    return 0;
}
',
    'gen all_one 2 1 > $
gen all_max 2 2 > $
gen all_one 200000 3 > $
gen all_max 200000 4 > $
gen perm 200000 5 > $
gen hidden_gcd 200000 66653 > $
gen hidden_gcd 200000 66643 > $
gen all_primes 17984 6 > $
gen top_half 100000 7 > $
gen highly_composite 200000 8 > $
gen multiples_of_two 200000 9 > $
gen random 200000 10 > $
gen all_one 3 4 > $
gen perm 3 4 > $
gen hidden_gcd 3 66653 > $
gen multiples_of_two 3 4 > $
gen random 3 4 > $
gen all_one 5 6 > $
gen perm 5 6 > $
gen hidden_gcd 5 66653 > $
gen multiples_of_two 5 6 > $
gen random 5 6 > $
gen all_one 10 11 > $
gen perm 10 11 > $
gen hidden_gcd 10 66653 > $
gen multiples_of_two 10 11 > $
gen random 10 11 > $
gen all_one 50 22 > $
gen perm 50 22 > $
gen hidden_gcd 50 66653 > $
gen multiples_of_two 50 22 > $
gen random 50 22 > $
gen all_one 500 8 > $
gen perm 500 8 > $
gen hidden_gcd 500 66653 > $
gen multiples_of_two 500 8 > $
gen random 500 8 > $
gen all_one 5000 13 > $
gen perm 5000 13 > $
gen hidden_gcd 5000 66653 > $
gen multiples_of_two 5000 13 > $
gen random 5000 13 > $
gen all_one 20000 20 > $
gen perm 20000 20 > $
gen hidden_gcd 20000 66653 > $
gen multiples_of_two 20000 20 > $
gen random 20000 20 > $
gen all_one 50000 5 > $
gen perm 50000 5 > $
gen hidden_gcd 50000 66653 > $
gen multiples_of_two 50000 5 > $
gen random 50000 5 > $
gen all_one 100000 9 > $
gen perm 100000 9 > $
gen hidden_gcd 100000 66653 > $
gen multiples_of_two 100000 9 > $
gen random 100000 9 > $
gen all_one 199999 16 > $
gen perm 199999 16 > $
gen hidden_gcd 199999 66653 > $
gen multiples_of_two 199999 16 > $
gen random 199999 16 > $
gen random 123666 62 > $
gen random 125659 63 > $
gen random 127652 64 > $
gen random 129645 65 > $
gen random 131638 66 > $
gen random 133631 67 > $
gen random 135624 68 > $
gen random 137617 69 > $
gen random 139610 70 > $
gen random 141603 71 > $
gen random 143596 72 > $
gen random 145589 73 > $
gen random 147582 74 > $
gen random 149575 75 > $
gen random 151568 76 > $
gen random 153561 77 > $
gen random 155554 78 > $
gen random 157547 79 > $
gen random 159540 80 > $
gen random 161533 81 > $
gen random 163526 82 > $
gen random 165519 83 > $
gen random 167512 84 > $
gen random 169505 85 > $
gen random 171498 86 > $
gen random 173491 87 > $
gen random 175484 88 > $
gen random 177477 89 > $
gen random 179470 90 > $
gen random 181463 91 > $
gen random 183456 92 > $
gen random 185449 93 > $
gen random 187442 94 > $
gen random 189435 95 > $
gen random 191428 96 > $
gen random 193421 97 > $
gen random 195414 98 > $
gen random 197407 99 > $
gen random 199400 100 > $
gen random 1493 101 > $
',
    '[{"input": "4\\n4 6 4 12\\n", "output": "4\\n6\\n", "is_sample": true}, {"input": "3\\n6 10 15\\n", "output": "0\\n5\\n", "is_sample": true}, {"input": "5\\n1 7 7 14 9\\n", "output": "7\\n7\\n", "is_sample": true}]',
    '#include <iostream>
#include <vector>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n;
    if (cin >> n) {
        int max_val = 0;
        vector<int> a(n);
        for (int i = 0; i < n; ++i) {
            cin >> a[i];
            if (a[i] > max_val) {
                max_val = a[i];
            }
        }

        vector<long long> freq(max_val + 1, 0);
        for (int x : a) {
            freq[x]++;
        }

        long long pares_harmonia = 0;
        int maior_sintonia = 1;

        for (int d = 1; d <= max_val; ++d) {
            long long mult_estritos = 0;
            for (int m = 2 * d; m <= max_val; m += d) {
                mult_estritos += freq[m];
            }
            long long fd = freq[d];
            if (fd > 0) {
                pares_harmonia += fd * (fd - 1) / 2 + fd * mult_estritos;
            }
            if (fd + mult_estritos >= 2) {
                maior_sintonia = d;
            }
        }

        cout << pares_harmonia << "\\n" << maior_sintonia << "\\n";
    }

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'A assinatura de Liskov',
    'G05',
    'g05_a_assinatura_de_liskov',
    8,
    256,
    1024,
    'Barbara Liskov, vencedora do Prêmio Turing e pioneira na abstração de dados — célebre pelo princípio de substituição que impede subclasses rebeldes de quebrarem sistemas inteiros —, acompanhou a Grande Final em Ouro Branco e descobriu que o mascote PATO autenticava com um carimbo triplo os pacotes da rede entre Ouro Branco e Conselheiro Lafaiete.

Cada pacote carrega uma cadeia **S** de letras minúsculas, indexada de `1` a `|S|`. Uma substring contígua não vazia **T** de comprimento **L** é uma **assinatura válida** se aparece simultaneamente no início de **S** (como prefixo, começando em `1`), no final de **S** (como sufixo, começando em `|S| - L + 1`) e em pelo menos uma posição **estritamente interna** — isto é, começando em algum índice `i` com `2 ≤ i ≤ |S| - L` (mesmo que essa ocorrência interna se sobreponha parcialmente ao prefixo ou ao sufixo).

Dada a cadeia **S** transmitida pelo PATO, ajude Barbara Liskov a encontrar a maior assinatura válida presente no pacote, ou informe caso nenhuma exista.',
    'Uma única linha contendo a cadeia **S**, formada apenas por letras minúsculas do alfabeto inglês (`a`–`z`), sem espaços.',
    'Imprima uma única linha contendo a maior substring não vazia que seja uma assinatura válida de **S**. Caso não exista nenhuma assinatura válida, imprima `NAO`.',
    '- `3 ≤ |S| ≤ 5·10^5`
- **S** contém apenas letras minúsculas (`a`–`z`).',
    'Teal',
    '#14B8A6',
    '#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 20);

    string s = "";
    if (type == "all_a") {
        s = string(n, \'a\');
    } else if (type == "anti_slice") {
        int left = n / 2;
        int right = n - left - 1;
        s = string(left, \'a\') + "b" + string(max(1, right), \'a\');
        s = s.substr(0, n);
    } else if (type == "border_chain") {
        string block = "abaababaaba";
        while ((int)s.size() < n) s += block;
        s = s.substr(0, n);
    } else if (type == "thue_morse") {
        s = "a";
        while ((int)s.size() < n) {
            string inv = s;
            for (char& ch : inv) ch = (ch == \'a\' ? \'b\' : \'a\');
            s += inv;
        }
        s = s.substr(0, n);
    } else if (type == "two_occurrences_only") {
        // Determinístico: \'x\' só aparece nas 2 pontas do prefixo/sufixo, garantindo NAO com borda L1 grande
        int half = max(1, (n - 1) / 2);
        string p = "x" + string(half - 1, \'y\');
        int mid_len = n - 2 * half; // 1 (se ímpar) ou 2 (se par)
        string mid = (mid_len == 1) ? "z" : "zw";
        s = p + mid + p;
    } else {
        int alpha = opt<int>(3, 3);
        for (int i = 0; i < n; ++i) s += (char)(\'a\' + rnd.next(0, alpha - 1));
    }

    cout << s << "\\n";
    return 0;
}
',
    'gen all_a 3 1 > $
gen anti_slice 3 2 > $
gen two_occurrences_only 3 3 > $
gen all_a 500000 4 > $
gen anti_slice 500000 5 > $
gen border_chain 500000 6 > $
gen thue_morse 500000 7 > $
gen two_occurrences_only 500000 8 > $
gen two_occurrences_only 499999 9 > $
gen random 500000 2 10 > $
gen random 500000 26 11 > $
gen all_a 5 6 > $
gen anti_slice 5 6 > $
gen border_chain 5 6 > $
gen thue_morse 5 6 > $
gen two_occurrences_only 5 6 > $
gen all_a 17 18 > $
gen anti_slice 17 18 > $
gen border_chain 17 18 > $
gen thue_morse 17 18 > $
gen two_occurrences_only 17 18 > $
gen all_a 25 3 > $
gen anti_slice 25 3 > $
gen border_chain 25 3 > $
gen thue_morse 25 3 > $
gen two_occurrences_only 25 3 > $
gen all_a 100 9 > $
gen anti_slice 100 9 > $
gen border_chain 100 9 > $
gen thue_morse 100 9 > $
gen two_occurrences_only 100 9 > $
gen all_a 1000 12 > $
gen anti_slice 1000 12 > $
gen border_chain 1000 12 > $
gen thue_morse 1000 12 > $
gen two_occurrences_only 1000 12 > $
gen all_a 10000 19 > $
gen anti_slice 10000 19 > $
gen border_chain 10000 19 > $
gen thue_morse 10000 19 > $
gen two_occurrences_only 10000 19 > $
gen all_a 50000 22 > $
gen anti_slice 50000 22 > $
gen border_chain 50000 22 > $
gen thue_morse 50000 22 > $
gen two_occurrences_only 50000 22 > $
gen all_a 200000 16 > $
gen anti_slice 200000 16 > $
gen border_chain 200000 16 > $
gen thue_morse 200000 16 > $
gen two_occurrences_only 200000 16 > $
gen all_a 499998 2 > $
gen anti_slice 499998 2 > $
gen border_chain 499998 2 > $
gen thue_morse 499998 2 > $
gen two_occurrences_only 499998 2 > $
gen random 280044 3 56 > $
gen random 285043 4 57 > $
gen random 290042 5 58 > $
gen random 295041 6 59 > $
gen random 300040 2 60 > $
gen random 305039 3 61 > $
gen random 310038 4 62 > $
gen random 315037 5 63 > $
gen random 320036 6 64 > $
gen random 325035 2 65 > $
gen random 330034 3 66 > $
gen random 335033 4 67 > $
gen random 340032 5 68 > $
gen random 345031 6 69 > $
gen random 350030 2 70 > $
gen random 355029 3 71 > $
gen random 360028 4 72 > $
gen random 365027 5 73 > $
gen random 370026 6 74 > $
gen random 375025 2 75 > $
gen random 380024 3 76 > $
gen random 385023 4 77 > $
gen random 390022 5 78 > $
gen random 395021 6 79 > $
gen random 400020 2 80 > $
gen random 405019 3 81 > $
gen random 410018 4 82 > $
gen random 415017 5 83 > $
gen random 420016 6 84 > $
gen random 425015 2 85 > $
gen random 430014 3 86 > $
gen random 435013 4 87 > $
gen random 440012 5 88 > $
gen random 445011 6 89 > $
gen random 450010 2 90 > $
gen random 455009 3 91 > $
gen random 460008 4 92 > $
gen random 465007 5 93 > $
gen random 470006 6 94 > $
gen random 475005 2 95 > $
gen random 480004 3 96 > $
gen random 485003 4 97 > $
gen random 490002 5 98 > $
gen random 495001 6 99 > $
gen random 100 2 100 > $
gen random 5099 3 101 > $
',
    '[{"input": "patonopatoopato\\n", "output": "pato\\n", "is_sample": true}, {"input": "abaababaaba\\n", "output": "aba\\n", "is_sample": true}, {"input": "liskovliskov\\n", "output": "NAO\\n", "is_sample": true}]',
    '#include <iostream>
#include <string>
#include <vector>
#include <algorithm>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    string s;
    if (!(cin >> s)) return 0;

    int n = static_cast<int>(s.size());
    if (n < 3) {
        cout << "NAO\\n";
        return 0;
    }

    vector<int> pi(n, 0);
    for (int i = 1; i < n; ++i) {
        int j = pi[i - 1];
        while (j > 0 && s[i] != s[j]) {
            j = pi[j - 1];
        }
        if (s[i] == s[j]) {
            ++j;
        }
        pi[i] = j;
    }

    int max_internal = 0;
    for (int i = 1; i < n - 1; ++i) {
        max_internal = max(max_internal, pi[i]);
    }

    int len = pi[n - 1];
    while (len > max_internal) {
        len = pi[len - 1];
    }

    if (len == 0) {
        cout << "NAO\\n";
    } else {
        cout << s.substr(0, len) << "\\n";
    }

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    'A estratégia de Bellman e Torvalds',
    'G06',
    'g06_a_estrat_gia_de_bellman_e_torvalds',
    8,
    256,
    1024,
    'Richard Bellman, pai do princípio da otimalidade, e Linus Torvalds, criador do Linux e do Git — sempre implacável contra *commits* apressados —, juntaram forças para encarar a bateria de 5 horas de problemas preparada pelo mascote PATO na Grande Final em Ouro Branco, dosando código pesado, cafés expresso e pães de queijo quentinhos.

A prova tem **N** rodadas consecutivas (de `1` a **N**); a dupla inicia antes da rodada `1` com fadiga `f = 0` (sem *sprint* anterior) e deve manter a fadiga sempre no intervalo `0 ≤ f ≤ K`. Na *i*-ésima rodada, escolhe-se exatamente uma ação: **ritmo constante**, que soma **A_i** pontos e muda a fadiga para `f + 1` (válido se `f + 1 ≤ K`); ***sprint* de expresso**, que soma **B_i** pontos e muda a fadiga para `f + 2` (válido se `f + 2 ≤ K` e a rodada `i - 1` **não** foi um *sprint*); ou **pausa do pão de queijo**, que soma **C_i** pontos e reduz a fadiga para `max(0, f - D)`. Os valores **A_i**, **B_i** e **C_i** podem ser positivos, nulos ou negativos, e ao fim da rodada **N** a fadiga pode ter qualquer valor entre `0` e **K**.

Dados os parâmetros de fadiga e as pontuações das três ações em cada rodada, ajude Bellman e Torvalds a determinar a maior pontuação total possível ao final das **N** rodadas.',
    'A primeira linha contém três inteiros **N**, **K** e **D**, representando, respectivamente, o número de rodadas, o limite máximo de fadiga e a recuperação de fadiga por pausa. Em seguida, há **N** linhas, cada uma contendo três inteiros **A_i**, **B_i** e **C_i**, correspondentes às pontuações do ritmo constante, do *sprint* de expresso e da pausa do pão de queijo na *i*-ésima rodada.',
    'Imprima uma única linha com um inteiro: a maior pontuação total possível ao final das **N** rodadas.',
    '- `1 ≤ N ≤ 5·10^4`
- `2 ≤ K ≤ 8`
- `1 ≤ D ≤ K`
- `-10^9 ≤ A_i, B_i, C_i ≤ 10^9`',
    'Branco',
    '#F8FAFC',
    '#include "testlib.h"
#include <iostream>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);
    int k = opt<int>(3, 4);
    int d = opt<int>(4, 2);
    if (d > k) d = k;

    cout << n << " " << k << " " << d << "\\n";
    for (int i = 0; i < n; ++i) {
        long long a, b, c;
        if (type == "all_neg") {
            a = rnd.next(-1000000000LL, -1LL);
            b = rnd.next(-1000000000LL, -1LL);
            c = rnd.next(-1000000000LL, -1LL);
        } else if (type == "all_pos") {
            a = 1000000000LL;
            b = 1000000000LL;
            c = 1000000000LL;
        } else if (type == "sprint_trap") {
            a = rnd.next(1LL, 100000000LL);
            b = (i % 2 == 0) ? 500000000LL : 1000000000LL;
            c = rnd.next(-100000000LL, 100000000LL);
        } else if (type == "rest_before_sprint") {
            // Sobe fadiga com A_i alto, depois obriga descansar com C_i < 0 antes de B_i gigante
            int cycle = k + 2;
            int pos = i % cycle;
            if (pos < k) {
                a = 100000000LL;
                b = -500000000LL;
                c = -500000000LL;
            } else if (pos == k) {
                a = -500000000LL;
                b = -500000000LL;
                c = -1000000LL; // pausa negativa necessária para abrir f + 2 <= K
            } else {
                a = 1000LL;
                b = 1000000000LL;
                c = 0LL;
            }
        } else {
            a = rnd.next(-1000000000LL, 1000000000LL);
            b = rnd.next(-1000000000LL, 1000000000LL);
            c = rnd.next(-1000000000LL, 1000000000LL);
        }
        cout << a << " " << b << " " << c << "\\n";
    }
    return 0;
}
',
    'gen all_neg 1 2 1 1 > $
gen all_pos 1 2 2 2 > $
gen all_neg 50000 8 1 3 > $
gen all_neg 50000 8 8 4 > $
gen all_pos 50000 8 8 5 > $
gen sprint_trap 50000 8 2 6 > $
gen sprint_trap 50000 7 7 7 > $
gen rest_before_sprint 50000 8 2 8 > $
gen rest_before_sprint 50000 7 5 9 > $
gen random 50000 8 3 10 > $
gen random 50000 7 6 11 > $
gen random 50000 2 1 12 > $
gen all_neg 50000 2 1 21 > $
gen rest_before_sprint 50000 2 1 21 > $
gen random 50000 2 1 21 > $
gen all_neg 50 2 2 22 > $
gen rest_before_sprint 50 2 2 22 > $
gen random 50 2 2 22 > $
gen all_neg 50 3 1 31 > $
gen rest_before_sprint 50 3 1 31 > $
gen random 50 3 1 31 > $
gen all_neg 500 3 2 32 > $
gen rest_before_sprint 500 3 2 32 > $
gen random 500 3 2 32 > $
gen all_neg 5000 3 3 33 > $
gen rest_before_sprint 5000 3 3 33 > $
gen random 5000 3 3 33 > $
gen all_neg 500 4 1 41 > $
gen rest_before_sprint 500 4 1 41 > $
gen random 500 4 1 41 > $
gen all_neg 5000 4 2 42 > $
gen rest_before_sprint 5000 4 2 42 > $
gen random 5000 4 2 42 > $
gen all_neg 50000 4 3 43 > $
gen rest_before_sprint 50000 4 3 43 > $
gen random 50000 4 3 43 > $
gen all_neg 50 4 4 44 > $
gen rest_before_sprint 50 4 4 44 > $
gen random 50 4 4 44 > $
gen all_neg 5000 5 1 51 > $
gen rest_before_sprint 5000 5 1 51 > $
gen random 5000 5 1 51 > $
gen all_neg 50000 5 2 52 > $
gen rest_before_sprint 50000 5 2 52 > $
gen random 50000 5 2 52 > $
gen all_neg 500 5 4 54 > $
gen rest_before_sprint 500 5 4 54 > $
gen random 500 5 4 54 > $
gen all_neg 5000 5 5 55 > $
gen rest_before_sprint 5000 5 5 55 > $
gen random 5000 5 5 55 > $
gen all_neg 50000 6 1 61 > $
gen rest_before_sprint 50000 6 1 61 > $
gen random 50000 6 1 61 > $
gen all_neg 500 6 3 63 > $
gen rest_before_sprint 500 6 3 63 > $
gen random 500 6 3 63 > $
gen all_neg 50000 6 5 65 > $
gen rest_before_sprint 50000 6 5 65 > $
gen random 50000 6 5 65 > $
gen all_neg 50 6 6 66 > $
gen rest_before_sprint 50 6 6 66 > $
gen random 50 6 6 66 > $
gen all_neg 50 7 1 71 > $
gen rest_before_sprint 50 7 1 71 > $
gen random 50 7 1 71 > $
gen all_neg 5000 7 3 73 > $
gen rest_before_sprint 5000 7 3 73 > $
gen random 5000 7 3 73 > $
gen all_neg 500 7 6 76 > $
gen rest_before_sprint 500 7 6 76 > $
gen random 500 7 6 76 > $
gen all_neg 5000 7 7 77 > $
gen rest_before_sprint 5000 7 7 77 > $
gen random 5000 7 7 77 > $
gen all_neg 500 8 1 81 > $
gen rest_before_sprint 500 8 1 81 > $
gen random 500 8 1 81 > $
gen all_neg 50 8 4 84 > $
gen rest_before_sprint 50 8 4 84 > $
gen random 50 8 4 84 > $
gen all_neg 50000 8 7 87 > $
gen rest_before_sprint 50000 8 7 87 > $
gen random 50000 8 7 87 > $
gen all_neg 50 8 8 88 > $
gen rest_before_sprint 50 8 8 88 > $
gen random 50 8 8 88 > $
gen random 43513 5 3 87 > $
gen random 44012 6 5 88 > $
gen random 44511 7 6 89 > $
gen random 45010 8 3 90 > $
gen random 45509 2 2 91 > $
gen random 46008 3 3 92 > $
gen random 46507 4 2 93 > $
gen random 47006 5 5 94 > $
gen random 47505 6 6 95 > $
gen random 48004 7 6 96 > $
gen random 48503 8 2 97 > $
gen random 49002 2 1 98 > $
gen random 49501 3 1 99 > $
gen random 100 4 1 100 > $
gen random 599 5 2 101 > $
',
    '[{"input": "3 2 1\\n6 10 0\\n4 5 1\\n3 20 0\\n", "output": "27\\n", "is_sample": true}, {"input": "4 4 2\\n2 12 0\\n3 18 1\\n4 15 0\\n5 10 2\\n", "output": "33\\n", "is_sample": true}, {"input": "3 3 2\\n-5 -2 -4\\n10 25 -3\\n-6 -1 -8\\n", "output": "15\\n", "is_sample": true}]',
    '#include <iostream>
#include <vector>
#include <algorithm>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n, k, d;
    if (!(cin >> n >> k >> d)) return 0;

    const long long NEG_INF = -4000000000000000000LL;

    vector<long long> dp0(k + 1, NEG_INF);
    vector<long long> dp1(k + 1, NEG_INF);
    dp0[0] = 0;

    for (int i = 0; i < n; ++i) {
        long long a, b, c;
        cin >> a >> b >> c;

        vector<long long> ndp0(k + 1, NEG_INF);
        vector<long long> ndp1(k + 1, NEG_INF);

        for (int f = 0; f <= k; ++f) {
            long long best_any = max(dp0[f], dp1[f]);
            if (best_any > NEG_INF / 2) {
                int nf_rest = max(0, f - d);
                ndp0[nf_rest] = max(ndp0[nf_rest], best_any + c);

                if (f + 1 <= k) {
                    ndp0[f + 1] = max(ndp0[f + 1], best_any + a);
                }
            }

            if (dp0[f] > NEG_INF / 2 && f + 2 <= k) {
                ndp1[f + 2] = max(ndp1[f + 2], dp0[f] + b);
            }
        }

        dp0.swap(ndp0);
        dp1.swap(ndp1);
    }

    long long ans = NEG_INF;
    for (int f = 0; f <= k; ++f) {
        ans = max(ans, max(dp0[f], dp1[f]));
    }

    cout << ans << "\\n";

    return 0;
}
',
    NULL,
    NULL,
    NULL,
    'draft',
    NULL,
    NULL,
    NULL,
    @prova_owner_id,
    NOW(),
    NOW()
);

