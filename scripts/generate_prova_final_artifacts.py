#!/usr/bin/env python3
"""
generate_prova_final_artifacts.py

Lê as 22 questões oficiais da Fase Final da Maratona Turing 2026 em
/home/wenner/Documents/obsidian/Maratona Turing/fase-final/,
copia os 22 recursos visuais PNG (8 ilustrações + 14 diagramas TikZ),
mantém INTACTAS as 22 soluções originais C++17 como código de controle
(validando integridade SHA-256), gera 105+ casos únicos por questão
(sem duplicatas, com checagem estrita de limites do enunciado e invariantes),
aplica limites de tempo generosos (5s / 8s base -> 15s / 24s em Python) para
evitar TLE acidental mantendo proteção contra loops infinitos, e gera:
  1. database/seeders/prova_final/assets/{CODE}.png
  2. database/seeders/prova_final/generators/{CODE}/gen.cpp, script.txt e solution.cpp
  3. database/seeders/prova_final/manifest.json
  4. database/sql/prova_final_problem_bank.sql
  5. database/sql/prova_final_polygon.sql
"""

import glob
import hashlib
import json
import os
import re
import shutil
import subprocess
import sys
import tempfile
import time

SOURCE_DIR = "/home/wenner/Documents/obsidian/Maratona Turing/fase-final"
BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
TESTLIB_INCLUDE = os.path.join(BASE_DIR, "resources", "judge-runtime", "include")

PROBLEMS_ORDER = [
    "I01", "I02", "I03", "I04", "I05", "I06", "I07", "I08", "I09", "I10", "I11", "I12",
    "T01", "T02", "T03", "T04",
    "G01", "G02", "G03", "G04", "G05", "G06",
]

BALLOON_COLORS = {
    "I01": ("Branco", "#F8FAFC"),
    "I02": ("Roxo", "#8B5CF6"),
    "I03": ("Verde", "#10B981"),
    "I04": ("Rosa", "#EC4899"),
    "I05": ("Ciano", "#06B6D4"),
    "I06": ("Amarelo", "#F59E0B"),
    "I07": ("Teal", "#14B8A6"),
    "I08": ("Indigo", "#6366F1"),
    "I09": ("Azul", "#3B82F6"),
    "I10": ("Laranja", "#F97316"),
    "I11": ("Preto", "#111827"),
    "I12": ("Vermelho", "#EF4444"),
    "T01": ("Preto", "#111827"),
    "T02": ("Indigo", "#6366F1"),
    "T03": ("Roxo", "#8B5CF6"),
    "T04": ("Laranja", "#F97316"),
    "G01": ("Vermelho", "#EF4444"),
    "G02": ("Verde", "#10B981"),
    "G03": ("Rosa", "#EC4899"),
    "G04": ("Azul", "#3B82F6"),
    "G05": ("Teal", "#14B8A6"),
    "G06": ("Branco", "#F8FAFC"),
}

ILLUSTRATION_CODES = {"G04", "I01", "I02", "I04", "I06", "I08", "T01", "T02"}

GENERATORS = {}
SCRIPTS = {}

# =============================================================================
# I01 — As fornadas de Turing (1 <= N,K <= 10^4, 0 <= E <= 10^8, 1 <= F <= 10^4)
# =============================================================================
GENERATORS["I01"] = r"""#include "testlib.h"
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

    cout << n << " " << k << " " << e << " " << f << "\n";
    return 0;
}
"""

def make_script_i01():
    manuals = [
        (1, 1, 0, 1),
        (1, 1, 1, 1),
        (1, 1, 0, 10000),
        (1, 1, 100000000, 10000),
        (10000, 10000, 0, 1),
        (10000, 10000, 100000000, 1),
        (10000, 10000, 99999999, 10000),
        (10000, 10000, 0, 10000),
        (10000, 10000, 1, 10000),
        (1000, 10, 9999, 10000),   # faltam=1 < F=10000
        (1000, 10, 5001, 10000),   # faltam=4999 < F/2
        (1000, 10, 5000, 10000),   # faltam=5000 == F/2
        (1000, 10, 4999, 10000),   # faltam=5001 > F/2
        (1000, 10, 1, 10000),      # faltam=9999 == F-1
        (500, 20, 10000, 50),
        (500, 20, 9999, 50),
        (100, 100, 0, 9999),       # E=0, F=9999
    ]
    lines = [f"gen manual {n} {k} {e} {f} > $" for n, k, e, f in manuals]
    for i in range(1, 16):
        lines.append(f"gen small {i} > $")
    for i in range(1, 15):
        lines.append(f"gen enough_exact {i*11} > $")
    for i in range(1, 15):
        lines.append(f"gen enough_more {i*17} > $")
    for i in range(1, 14):
        lines.append(f"gen exact_mult {i*23} > $")
    for i in range(1, 12):
        lines.append(f"gen rem_one {i*29} > $")
    for i in range(1, 12):
        lines.append(f"gen rem_f_minus_1 {i*31} > $")
    while len(lines) < 102:
        lines.append(f"gen random {len(lines)*41} > $")
    return "\n".join(lines)

SCRIPTS["I01"] = make_script_i01()

# =============================================================================
# I02 — Os carimbos de Hopper (1 <= A, B <= 99)
# =============================================================================
GENERATORS["I02"] = r"""#include "testlib.h"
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

    cout << a << " " << b << "\n";
    return 0;
}
"""

def make_script_i02():
    # Construção determinística sem colisões com os 3 exemplos: (24,11), (6,6), (4,31)
    used = {(24, 11), (6, 6), (4, 31)}
    manual_pairs = [
        (1, 1), (2, 2), (12, 12), (13, 13), (31, 31), (99, 99),
        (1, 28), (28, 1), (2, 28), (28, 2), (2, 29), (29, 2), (2, 30), (30, 2), (2, 31), (31, 2),
        (3, 30), (30, 3), (3, 31), (31, 3), (3, 32), (32, 3),
        (4, 30), (30, 4), (31, 4),
        (5, 31), (31, 5), (6, 30), (30, 6), (6, 31), (31, 6),
        (7, 30), (30, 7), (7, 31), (31, 7), (7, 32), (32, 7),
        (8, 30), (30, 8), (8, 31), (31, 8), (8, 32), (32, 8),
        (9, 30), (30, 9), (9, 31), (31, 9),
        (10, 30), (30, 10), (10, 31), (31, 10), (10, 32), (32, 10),
        (11, 30), (30, 11), (11, 31), (31, 11),
        (1, 31), (31, 1), (12, 31), (31, 12),
        (1, 32), (32, 1), (12, 32), (32, 12),
        (13, 1), (1, 13), (99, 1), (1, 99),
        # Mais casos BR / EUA / AMBIGUA / INVALIDA distintos
        (15, 7), (7, 15), (19, 8), (8, 19), (25, 10), (10, 25), (14, 2), (2, 14),
        (3, 9), (9, 3), (5, 11), (11, 5), (1, 12), (12, 1), (4, 7), (7, 4), (8, 12), (12, 8),
        (15, 15), (29, 29), (45, 70), (88, 19), (14, 99), (99, 14), (50, 50), (73, 41),
        (20, 3), (3, 20), (22, 5), (5, 22), (27, 9), (9, 27), (18, 11), (11, 18), (16, 1), (1, 16),
    ]
    lines = []
    for a, b in manual_pairs:
        if (a, b) in used:
            continue
        used.add((a, b))
        lines.append(f"gen manual {a} {b} > $")
        if len(lines) >= 102:
            break
    return "\n".join(lines)

SCRIPTS["I02"] = make_script_i02()

# =============================================================================
# I03 — Os crachás de Ada (1 <= N <= 1000, 1 <= |S| <= 20, ASCII 33..126)
# =============================================================================
GENERATORS["I03"] = r"""#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

string make_valid() {
    string s = "";
    for (int i = 0; i < 3; ++i) s += (char)rnd.next('A', 'Z');
    s += '-';
    int d1 = rnd.next(0, 9);
    int d2 = rnd.next(0, 9);
    int d3 = rnd.next(0, 9);
    int d4 = (d1 + d2 + d3) % 10;
    s += (char)('0' + d1);
    s += (char)('0' + d2);
    s += (char)('0' + d3);
    s += (char)('0' + d4);
    return s;
}

string make_invalid(int kind) {
    string s = make_valid();
    if (kind == 0) {
        int dv = s[7] - '0';
        s[7] = (char)('0' + (dv + rnd.next(1, 9)) % 10);
    } else if (kind == 1) {
        int pos = rnd.next(0, 2);
        s[pos] = (char)('a' + (s[pos] - 'A'));
    } else if (kind == 2) {
        s[rnd.next(0, 2)] = (char)rnd.next('0', '9');
    } else if (kind == 3) {
        const char seps[] = {'_', '+', '/', '=', 'X', '0'};
        s[3] = seps[rnd.next(0, 5)];
    } else if (kind == 4) {
        s[rnd.next(4, 7)] = (char)rnd.next('A', 'Z');
    } else if (kind == 5) {
        int len = rnd.next(1, 7);
        s = s.substr(0, len);
    } else if (kind == 6) {
        int extra = rnd.next(1, 12);
        for (int i = 0; i < extra; ++i) s += (char)rnd.next('0', '9');
    } else if (kind == 7) {
        // Caracteres adjacentes às faixas ASCII ('@'='A'-1, '['='Z'+1, '/'='0'-1, ':'='9'+1)
        int mode = rnd.next(0, 3);
        if (mode == 0) s[rnd.next(0, 2)] = '@';
        else if (mode == 1) s[rnd.next(0, 2)] = '[';
        else if (mode == 2) s[rnd.next(4, 7)] = '/';
        else s[rnd.next(4, 7)] = ':';
    } else if (kind == 8) {
        // Minúscula nas posições 5..8
        s[rnd.next(4, 7)] = (char)rnd.next('a', 'z');
    } else {
        // Múltiplos hífens com tamanho 8
        if (rnd.next(0, 1) == 0) s[1] = '-';
        else s[4] = '-';
    }
    return s;
}

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);

    if (type == "manual") {
        int n = opt<int>(2);
        cout << n << "\n";
        for (int i = 0; i < n; ++i) {
            cout << opt<string>(3 + i) << "\n";
        }
        return 0;
    }

    int n = opt<int>(2, 10);
    cout << n << "\n";
    for (int i = 0; i < n; ++i) {
        if (type == "all_valid") {
            cout << make_valid() << "\n";
        } else if (type == "all_invalid") {
            cout << make_invalid(rnd.next(0, 9)) << "\n";
        } else if (type == "ascii_junk") {
            int len = rnd.next(1, 20);
            string s = "";
            for (int j = 0; j < len; ++j) s += (char)rnd.next(33, 126);
            cout << s << "\n";
        } else {
            if (rnd.next(0, 1) == 0) cout << make_valid() << "\n";
            else cout << make_invalid(rnd.next(0, 9)) << "\n";
        }
    }
    return 0;
}
"""

def make_script_i03():
    lines = [
        "gen manual 1 AAA-0000 > $",
        "gen manual 1 AAA-0099 > $",
        "gen manual 1 ZZZ-9997 > $",
        "gen manual 1 AAA-5500 > $",
        "gen manual 4 @BC-1236 AB[-1236 ABC-/123 ABC-12:3 > $",
        "gen manual 4 A-B-1236 AB--1236 ABC-1a34 abc-0000 > $",
        "gen all_valid 1 101 > $",
        "gen all_invalid 1 102 > $",
        "gen ascii_junk 1 103 > $",
        "gen all_valid 1000 104 > $",
        "gen all_invalid 1000 105 > $",
        "gen ascii_junk 1000 106 > $",
        "gen mixed 1000 107 > $",
    ]
    for n in [2, 5, 10, 25, 50, 100, 250, 500, 750, 999]:
        for mode in ["all_valid", "all_invalid", "ascii_junk", "mixed"]:
            lines.append(f"gen {mode} {n} > $")
    while len(lines) < 102:
        n = 3 + (len(lines) * 73) % 997
        lines.append(f"gen mixed {n} {len(lines)*13} > $")
    return "\n".join(lines)

SCRIPTS["I03"] = make_script_i03()

# =============================================================================
# I04 — Telescópios na serra (2 <= N <= 10^5, 1 <= A_i <= 10^9)
# =============================================================================
GENERATORS["I04"] = r"""#include "testlib.h"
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

    cout << n << "\n";
    for (int i = 0; i < n; ++i) cout << a[i] << (i + 1 == n ? "" : " ");
    cout << "\n";
    return 0;
}
"""

def make_script_i04():
    lines = [
        "gen all_equal 2 1 > $",
        "gen all_equal 2 1000000000 > $",
        "gen extremes 2 > $",
        "gen one_dup 2 > $",
        "gen near_1e9 3 > $",
        "gen all_equal 100000 1000000000 > $",
        "gen one_dup 100000 1 > $",
        "gen distinct_spaced 100000 1 > $",
        "gen distinct_spaced 100000 7321 > $",
        "gen distinct_spaced 100000 9999 > $",
        "gen near_1e9 100000 > $",
        "gen distinct_random 100000 1 > $",
        "gen sorted_desc 100000 1 > $",
        "gen random 100000 1 > $",
    ]
    for sz in [3, 5, 10, 50, 100, 500, 1000, 5000, 20000, 50000, 99999]:
        for mode in ["random", "distinct_spaced", "distinct_random", "one_dup", "sorted_desc"]:
            lines.append(f"gen {mode} {sz} {sz % 97 + 2} > $")
    while len(lines) < 102:
        sz = 50000 + (len(lines) * 977) % 50000
        mode = "distinct_random" if len(lines) % 2 == 0 else "distinct_spaced"
        lines.append(f"gen {mode} {sz} {len(lines)*13} > $")
    return "\n".join(lines)

SCRIPTS["I04"] = make_script_i04()

# =============================================================================
# I05 — O grito cifrado de Joan (1 <= |S|, |P| <= 2*10^5, A-Z)
# =============================================================================
GENERATORS["I05"] = r"""#include "testlib.h"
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
        for (int i = 0; i < n; ++i) s += (char)rnd.next('A', 'Z');
        p = s;
    } else if (type == "p_longer") {
        for (int i = 0; i < n; ++i) s += (char)rnd.next('A', 'Z');
        p = s;
        for (int i = n; i < m; ++i) p += (char)rnd.next('A', 'Z');
    } else if (type == "subseq_yes") {
        for (int i = 0; i < n; ++i) s += (char)rnd.next('A', 'Z');
        vector<int> idx = rnd.distinct(m, 0, n - 1);
        sort(idx.begin(), idx.end());
        for (int id : idx) p += s[id];
    } else if (type == "early_match") {
        // Completa bem cedo em S e repete P no fim (quebra busca reversa / falta de break)
        for (int i = 0; i < n; ++i) s += (char)rnd.next('A', 'Z');
        int prefix_len = min(n, max(m * 2, 30));
        vector<int> idx = rnd.distinct(m, 0, prefix_len - 1);
        sort(idx.begin(), idx.end());
        for (int id : idx) p += s[id];
        if (n >= m) {
            for (int i = 0; i < m; ++i) s[n - m + i] = p[i];
        }
    } else if (type == "sim_repeated") {
        // A...AB vs A...AB
        s = string(max(1, n - 1), 'A') + "B";
        p = string(max(1, m - 1), 'A') + "B";
    } else if (type == "repeated_hard") {
        s = string(max(1, n - 1), 'A') + "B";
        p = string(max(1, m - 1), 'A') + "Z";
    } else if (type == "nao_almost") {
        // Primeiros m-1 caracteres existem em S, ultimo nao existe
        for (int i = 0; i < n; ++i) s += (char)rnd.next('A', 'Y');
        int pick = max(1, m - 1);
        if (pick <= n) {
            vector<int> idx = rnd.distinct(pick, 0, n - 1);
            sort(idx.begin(), idx.end());
            for (int id : idx) p += s[id];
        } else {
            p = string(pick, 'A');
        }
        p += 'Z';
    } else if (type == "no_match") {
        for (int i = 0; i < n; ++i) s += (char)rnd.next('A', 'M');
        for (int i = 0; i < m; ++i) p += (char)rnd.next('N', 'Z');
    } else {
        for (int i = 0; i < n; ++i) s += (char)rnd.next('A', 'Z');
        for (int i = 0; i < m; ++i) p += (char)rnd.next('A', 'Z');
    }

    cout << s << "\n" << p << "\n";
    return 0;
}
"""

def make_script_i05():
    lines = [
        "gen equal 1 1 1 > $",
        "gen no_match 1 1 2 > $",
        "gen p_longer 1 5 3 > $",
        "gen p_longer 1 200000 4 > $",
        "gen p_longer 10 200000 5 > $",
        "gen subseq_yes 200000 1 6 > $",
        "gen early_match 200000 1 7 > $",
        "gen early_match 200000 10 8 > $",
        "gen early_match 200000 1000 9 > $",
        "gen equal 200000 200000 10 > $",
        "gen subseq_yes 200000 100000 11 > $",
        "gen subseq_yes 200000 200000 12 > $",
        "gen sim_repeated 200000 100000 13 > $",
        "gen repeated_hard 200000 100000 14 > $",
        "gen nao_almost 200000 100000 15 > $",
        "gen no_match 200000 200000 16 > $",
        "gen random 200000 50000 17 > $",
    ]
    for sz in [5, 20, 100, 1000, 10000, 50000, 100000, 199999]:
        m = max(1, sz // 2)
        for mode in ["early_match", "nao_almost", "repeated_hard", "no_match", "subseq_yes"]:
            lines.append(f"gen {mode} {sz} {m} {sz % 97 + 1} > $")
    while len(lines) < 102:
        n = 100 + (len(lines) * 1993) % 199900
        m = 2 + (len(lines) * 977) % (n - 1)
        mode = "nao_almost" if len(lines) % 2 == 0 else "early_match"
        lines.append(f"gen {mode} {n} {m} {len(lines)*7} > $")
    return "\n".join(lines)

SCRIPTS["I05"] = make_script_i05()

# =============================================================================
# I06 — O doce de leite de von Neumann (2 <= N <= 10^12)
# =============================================================================
GENERATORS["I06"] = r"""#include "testlib.h"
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

    cout << n << "\n";
    return 0;
}
"""

def make_script_i06():
    # Todos os casos especiais verificados matematicamente (0 duplicatas, 0 compostos em arrays de primos!)
    primes_big = [
        999983, 1000003, 1000033, 1000037, 1000000007, 1000000009,
        999999937, 999999999989, 999999999961, 999999999959,
        499999999979, 250000000043, 100000000003, 99999999977,
    ]
    squares = [p * p for p in [2, 3, 5, 7, 11, 13, 997, 99991, 999959, 999961, 999979, 999983]]
    two_times_prime = [2 * p for p in [1000003, 1000033, 499999999979, 499999999969, 99999999977, 1000000007, 999999937]]
    near_sqrt_products = [
        999979 * 999983,
        999961 * 999979,
        999983 * 1000003,
        999959 * 1000033,
        99991 * 1000003,
    ]
    powers_pk = [
        2 ** 39,       # 549755813888
        3 ** 25,       # 847288609443
        5 ** 17,       # 762939453125
        7 ** 14,       # 678223072849
        997 ** 4,      # 988053892081
        9973 ** 3,     # 991921849917 (< 10^12)
    ]
    highly_comp = [
        210, 2310, 30030, 510510, 9699690, 223092870,
        6469693230, 200560490130, 735134400000, 1000000000000,
        720720, 3603600, 9979200, 999999999999,
    ]
    smalls = [2, 3, 6, 8, 10, 15, 16, 17, 18, 24, 27, 30, 36, 45, 64, 97, 100, 128, 199]

    seen = {12, 13, 49}  # samples
    manuals = []
    for lst in [smalls, primes_big, squares, two_times_prime, near_sqrt_products, powers_pk, highly_comp]:
        for x in lst:
            assert 2 <= x <= 10 ** 12
            if x not in seen:
                seen.add(x)
                manuals.append(x)

    lines = [f"gen manual {x} > $" for x in manuals]
    idx = 1
    while len(lines) < 102:
        lo = 1000000000 if idx % 2 == 0 else 200
        lines.append(f"gen random {lo} 1000000000000 {idx} > $")
        idx += 1
    return "\n".join(lines)

SCRIPTS["I06"] = make_script_i06()

# =============================================================================
# I07 — As antenas de Hedy Lamarr (1 <= N, M <= 500, max 5000 antenas)
# =============================================================================
GENERATORS["I07"] = r"""#include "testlib.h"
#include <iostream>
#include <vector>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);
    int m = opt<int>(3, 10);

    vector<string> g(n, string(m, '.'));
    if (type == "no_antennas") {
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                g[i][j] = (rnd.next(0, 3) == 0) ? '#' : '.';
    } else if (type == "all_walls") {
        for (int i = 0; i < n; ++i) g[i] = string(m, '#');
    } else if (type == "boxed_in") {
        // Mesas '.' + antenas presentes, mas TODAS cercadas por '#' nas 4 direções -> 0 0
        int placed = 0;
        for (int i = 1; i + 1 < n && placed < 2000; i += 4) {
            for (int j = 1; j + 1 < m && placed < 2000; j += 4) {
                g[i][j] = (char)('1' + rnd.next(0, 8));
                g[i - 1][j] = '#';
                g[i + 1][j] = '#';
                g[i][j - 1] = '#';
                g[i][j + 1] = '#';
                placed++;
            }
        }
    } else if (type == "max_5000") {
        int limit = min(5000, n * m);
        vector<int> pos = rnd.distinct(limit, 0, n * m - 1);
        for (int idx : pos) {
            g[idx / m][idx % m] = '9';
        }
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                if (g[i][j] == '.' && rnd.next(0, 19) == 0) g[i][j] = '#';
    } else if (type == "collinear") {
        // Antenas adjacentes e misturadas no interior (sem '#' entre elas)
        int r_mid = n / 2;
        int c_mid = m / 2;
        int antennas = 0;
        for (int j = 0; j < m && antennas < 2500; ++j) {
            if (j % 4 == 0 || j % 4 == 1) {
                g[r_mid][j] = (j % 4 == 0) ? '9' : '1';
                antennas++;
            }
        }
        for (int i = 0; i < n && antennas < 5000; ++i) {
            if (g[i][c_mid] == '.' && (i % 3 == 0)) {
                g[i][c_mid] = (i % 6 == 0) ? '9' : '2';
                antennas++;
            }
        }
    } else {
        int max_ant = min(5000, max(1, (n * m) / 10));
        int ant_cnt = rnd.next(0, max_ant);
        vector<int> pos = rnd.distinct(ant_cnt, 0, n * m - 1);
        for (int idx : pos) {
            g[idx / m][idx % m] = (char)('1' + rnd.next(0, 8));
        }
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                if (g[i][j] == '.' && rnd.next(0, 6) == 0) g[i][j] = '#';
    }

    cout << n << " " << m << "\n";
    for (int i = 0; i < n; ++i) cout << g[i] << "\n";
    return 0;
}
"""

def make_script_i07():
    lines = [
        "gen no_antennas 1 1 1 > $",
        "gen all_walls 1 1 2 > $",
        "gen max_5000 1 1 3 > $",
        "gen no_antennas 500 500 4 > $",
        "gen all_walls 500 500 5 > $",
        "gen boxed_in 500 500 6 > $",
        "gen max_5000 500 500 7 > $",
        "gen max_5000 500 500 8 > $",
        "gen collinear 500 500 9 > $",
        "gen random 500 500 10 > $",
        "gen collinear 1 500 11 > $",
        "gen collinear 500 1 12 > $",
        "gen boxed_in 10 10 13 > $",
        "gen boxed_in 50 50 14 > $",
    ]
    dims = [(2, 2), (3, 5), (5, 5), (10, 10), (25, 25), (50, 50), (100, 100), (200, 200), (350, 350), (499, 499)]
    for r, c in dims:
        for mode in ["no_antennas", "boxed_in", "max_5000", "collinear", "random"]:
            lines.append(f"gen {mode} {r} {c} > $")
    while len(lines) < 102:
        r = 5 + (len(lines) * 29) % 495
        c = 5 + (len(lines) * 43) % 495
        lines.append(f"gen random {r} {c} {len(lines)} > $")
    return "\n".join(lines)

SCRIPTS["I07"] = make_script_i07()

# =============================================================================
# I08 — Feira de bottons do PATO (1 <= N <= 2*10^5, 1 <= A_i <= 10^9)
# =============================================================================
GENERATORS["I08"] = r"""#include "testlib.h"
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

    cout << n << "\n";
    for (int i = 0; i < n; ++i) cout << a[i] << (i + 1 == n ? "" : " ");
    cout << "\n";
    return 0;
}
"""

def make_script_i08():
    lines = [
        "gen all_same 1 1 > $",
        "gen all_same 1 1000000000 > $",
        "gen all_same 2 77 > $",
        "gen all_distinct 2 1 > $",
        "gen all_same 200000 42 > $",
        "gen all_distinct 200000 2 > $",
        "gen sorted_asc 200000 3 > $",
        "gen sorted_desc 200000 4 > $",
        "gen exact_pairs 200000 5 > $",
        "gen triples 200000 6 > $",
        "gen small_domain 200000 100 7 > $",
        "gen small_domain 200000 1000 8 > $",
        "gen small_domain 200000 10000 9 > $",
        "gen small_domain 200000 50000 10 > $",
        "gen random 200000 11 > $",
    ]
    for sz in [3, 10, 50, 100, 500, 1000, 5000, 20000, 50000, 100000, 199999]:
        for mode in ["all_same", "all_distinct", "exact_pairs", "triples", "small_domain", "random"]:
            extra = "1000" if mode == "small_domain" else ("1234567" if mode == "all_same" else "1")
            lines.append(f"gen {mode} {sz} {extra} > $")
    while len(lines) < 102:
        sz = 10000 + (len(lines) * 1997) % 190000
        k = [50, 500, 5000, 25000][len(lines) % 4]
        lines.append(f"gen small_domain {sz} {k} {len(lines)} > $")
    return "\n".join(lines)

SCRIPTS["I08"] = make_script_i08()

# =============================================================================
# I09 — Os apitos de Babbage (1 <= A, B <= 10^9, 1 <= T <= 10^18)
# =============================================================================
GENERATORS["I09"] = r"""#include "testlib.h"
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

    cout << a << " " << b << " " << t << "\n";
    return 0;
}
"""

def make_script_i09():
    manuals = [
        (1, 1, 1),
        (1, 1, 1000000000000000000),
        (1, 1000000000, 1000000000000000000),
        (1000000000, 1, 1000000000000000000),
        (1, 999999937, 999999936),
        (1000000000, 1000000000, 1000000000000000000),
        (999999937, 999999929, 1000000000000000000),
        (999999937, 999999929, 999999937 * 999999929 - 1),
        (999999937, 999999929, 999999937 * 999999929),
        (1000000000, 999999999, 1000000000),
        (1000000000, 999999999, 999999998),
        (2, 3, 1),
        (10, 20, 5),
        (1000000000, 999999999, 1000000000000000000),
    ]
    lines = [f"gen manual {a} {b} {t} > $" for a, b, t in manuals]
    for i in range(1, 18):
        lines.append(f"gen equal {i} > $")
    for i in range(1, 16):
        lines.append(f"gen divides {i*3} > $")
    for i in range(1, 16):
        lines.append(f"gen divides_gt {i*5} > $")
    for i in range(1, 14):
        lines.append(f"gen coprime_big {i*7} > $")
    for i in range(1, 14):
        lines.append(f"gen t_small {i*11} > $")
    while len(lines) < 102:
        lines.append(f"gen random {len(lines)*23} > $")
    return "\n".join(lines)

SCRIPTS["I09"] = make_script_i09()

# =============================================================================
# I10 — A fita circular de Zuse (1 <= N, M <= 2*10^5, 1 <= K <= 10^9)
# =============================================================================
GENERATORS["I10"] = r"""#include "testlib.h"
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
        cout << n << " " << m << " " << k << "\n" << f << "\n" << c << "\n";
        return 0;
    }

    int n = opt<int>(2, 10);
    int m = opt<int>(3, 10);
    long long k = opt<long long>(4, 1);

    string f(n, '0'), c(m, 'A');
    const char cmds[] = {'A', 'G', 'P', 'S', 'I'};

    if (type == "all_S") {
        f = string(n, '1');
        c = string(m, 'S');
    } else if (type == "all_S_anti") {
        f = string(n, '1');
        c = "G" + string(max(0, m - 1), 'S');
    } else if (type == "all_I") {
        for (int i = 0; i < n; ++i) f[i] = (i % 2 == 0) ? '0' : '1';
        c = string(m, 'I');
    } else if (type == "anti_cw") {
        for (int i = 0; i < n; ++i) f[i] = (char)('0' + rnd.next(0, 1));
        c[0] = 'G';
        for (int i = 1; i < m; ++i) c[i] = cmds[rnd.next(0, 4)];
    } else {
        for (int i = 0; i < n; ++i) f[i] = (char)('0' + rnd.next(0, 1));
        for (int i = 0; i < m; ++i) c[i] = cmds[rnd.next(0, 4)];
    }

    cout << n << " " << m << " " << k << "\n";
    cout << f << "\n" << c << "\n";
    return 0;
}
"""

def make_script_i10():
    lines = [
        "gen manual 3 3 1 000 IIP > $",
        "gen manual 3 4 1 000 IIIP > $",
        "gen manual 3 3 1 111 IIP > $",
        "gen random 1 1 1 > $",
        "gen all_S 1 200000 1000000000 > $",
        "gen all_I 1 200000 1000000000 > $",
        "gen all_S 200000 200000 1000000000 > $",
        "gen all_S_anti 200000 200000 999999937 > $",
        "gen all_S 199999 200000 999999997 > $",
        "gen all_I 200000 200000 1000000000 > $",
        "gen anti_cw 200000 200000 1000000000 > $",
        "gen random 200000 200000 1000000000 > $",
    ]
    for sz in [1, 2, 5, 10, 50, 500, 5000, 50000, 199999]:
        for mode in ["all_S", "all_S_anti", "all_I", "anti_cw", "random"]:
            lines.append(f"gen {mode} {sz} {min(200000, sz * 2 + 3)} 999999937 > $")
    while len(lines) < 102:
        n = 1 + (len(lines) * 1993) % 200000
        m = 1 + (len(lines) * 1999) % 200000
        k = 1 + (len(lines) * 999983) % 1000000000
        lines.append(f"gen random {n} {m} {k} > $")
    return "\n".join(lines)

SCRIPTS["I10"] = make_script_i10()

# =============================================================================
# I11 — Lagoas para o PATO (1 <= N, M <= 1000, '.' e 'A')
# =============================================================================
GENERATORS["I11"] = r"""#include "testlib.h"
#include <iostream>
#include <vector>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);
    int m = opt<int>(3, 10);

    vector<string> g(n, string(m, '.'));
    if (type == "all_dry") {
        // already '.'
    } else if (type == "all_water") {
        for (int i = 0; i < n; ++i) g[i] = string(m, 'A');
    } else if (type == "checkerboard") {
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                if ((i + j) % 2 == 0) g[i][j] = 'A';
    } else if (type == "two_diag_ponds") {
        // Duas grandes lagoas separadas apenas na diagonal (i + j == n - 1 é seco '.')
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                if (i + j != n - 1) g[i][j] = 'A';
    } else if (type == "snake") {
        for (int i = 0; i < n; ++i) {
            if (i % 2 == 0) g[i] = string(m, 'A');
            else if ((i / 2) % 2 == 0) g[i][m - 1] = 'A';
            else g[i][0] = 'A';
        }
    } else if (type == "snake_vert") {
        for (int j = 0; j < m; ++j) {
            if (j % 2 == 0) {
                for (int i = 0; i < n; ++i) g[i][j] = 'A';
            } else if ((j / 2) % 2 == 0) {
                g[n - 1][j] = 'A';
            } else {
                g[0][j] = 'A';
            }
        }
    } else {
        int pct = opt<int>(4, 50);
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                if (rnd.next(1, 100) <= pct) g[i][j] = 'A';
    }

    cout << n << " " << m << "\n";
    for (int i = 0; i < n; ++i) cout << g[i] << "\n";
    return 0;
}
"""

def make_script_i11():
    lines = [
        "gen all_dry 1 1 > $",
        "gen all_water 1 1 > $",
        "gen all_dry 1000 1000 > $",
        "gen all_water 1000 1000 > $",
        "gen checkerboard 1000 1000 > $",
        "gen two_diag_ponds 1000 1000 > $",
        "gen snake 1000 1000 > $",
        "gen snake_vert 1000 1000 > $",
        "gen random 1000 1000 55 > $",
        "gen snake 1 1000 > $",
        "gen snake 1000 1 > $",
    ]
    dims = [(2, 2), (5, 5), (10, 10), (25, 25), (50, 50), (100, 100), (250, 250), (500, 500), (750, 750), (999, 999)]
    for r, c in dims:
        for mode in ["checkerboard", "two_diag_ponds", "snake", "random"]:
            if r == 2 and c == 2 and mode == "two_diag_ponds":
                mode = "snake_vert"
            lines.append(f"gen {mode} {r} {c} > $")
    while len(lines) < 102:
        r = 10 + (len(lines) * 37) % 990
        c = 10 + (len(lines) * 53) % 990
        pct = 20 + (len(lines) * 13) % 70
        lines.append(f"gen random {r} {c} {pct} {len(lines)} > $")
    return "\n".join(lines)

SCRIPTS["I11"] = make_script_i11()

# =============================================================================
# I12 — Balanço energético (1 <= N <= 2*10^5, -10^9 <= A_i <= 10^9)
# =============================================================================
GENERATORS["I12"] = r"""#include "testlib.h"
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

    cout << n << "\n";
    for (int i = 0; i < n; ++i) cout << a[i] << (i + 1 == n ? "" : " ");
    cout << "\n";
    return 0;
}
"""

def make_script_i12():
    lines = [
        "gen single 1 -1000000000 > $",
        "gen single 1 0 > $",
        "gen single 1 1000000000 > $",
        "gen all_neg 200000 1 > $",
        "gen all_pos 200000 2 > $",
        "gen all_zero 200000 3 > $",
        "gen neg_with_zero 200000 4 > $",
        "gen neg_with_one 200000 0 > $",
        "gen neg_with_one 200000 100000 > $",
        "gen neg_with_one 200000 199999 > $",
        "gen bridge_ok 200000 > $",
        "gen bridge_bad 200000 > $",
        "gen random 200000 5 > $",
    ]
    for sz in [2, 5, 10, 50, 100, 500, 1000, 5000, 20000, 50000, 100000, 199999]:
        for mode in ["all_neg", "neg_with_zero", "bridge_ok", "bridge_bad", "random"]:
            lines.append(f"gen {mode} {sz} > $")
    while len(lines) < 102:
        sz = 1000 + (len(lines) * 1999) % 199000
        lines.append(f"gen random {sz} {len(lines)} > $")
    return "\n".join(lines)

SCRIPTS["I12"] = make_script_i12()

# =============================================================================
# T01 — O duelo de Shannon (1 <= N <= 10^5, 1 <= X_i, Y_i <= 1000)
# =============================================================================
GENERATORS["T01"] = r"""#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);

    cout << n << "\n";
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
        cout << x << " " << y << "\n";
    }
    return 0;
}
"""

def make_script_t01():
    lines = [
        "gen all_draw 1 1 > $",
        "gen a_sweep 1 2 > $",
        "gen b_sweep 1 3 > $",
        "gen all_draw 100000 4 > $",
        "gen a_sweep 100000 5 > $",
        "gen b_sweep 100000 6 > $",
        "gen long_streak_draw 100000 7 > $",
        "gen streak_break 100000 8 > $",
        "gen random 100000 9 > $",
        "gen long_streak_draw 14 10 > $",
        "gen long_streak_draw 28 11 > $",
    ]
    lines.append("gen random 3 12 > $")
    for sz in [6, 10, 50, 100, 500, 1000, 5000, 20000, 50000, 99999]:
        for mode in ["long_streak_draw", "streak_break", "random"]:
            lines.append(f"gen {mode} {sz} {sz % 97 + 1} > $")
    while len(lines) < 102:
        sz = 10 + (len(lines) * 997) % 99990
        lines.append(f"gen random {sz} {len(lines)} > $")
    return "\n".join(lines)

SCRIPTS["T01"] = make_script_t01()

# =============================================================================
# T02 — Os bilhetes de Noether (2 <= N <= 10^9, 1 <= K <= 2*10^5)
# =============================================================================
GENERATORS["T02"] = r"""#include "testlib.h"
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

    cout << n << " " << k << "\n";
    return 0;
}
"""

def make_script_t02():
    manuals = [
        (2, 1), (2, 2), (2, 3), (2, 200000),
        (1000000000, 1), (1000000000, 2), (1000000000, 3),
        (1000000000, 200000), (1000000000, 199999),
        (999999999, 200000), (199999, 200000), (200000, 200000),
    ]
    lines = [f"gen manual {n} {k} > $" for n, k in manuals]
    for i in range(1, 16):
        lines.append(f"gen k_one {i} > $")
    for i in range(1, 20):
        lines.append(f"gen k_even {i*7} > $")
    for i in range(1, 20):
        lines.append(f"gen k_odd {i*11} > $")
    for i in range(1, 16):
        lines.append(f"gen n_less_k {i*13} > $")
    while len(lines) < 102:
        lines.append(f"gen random {len(lines)*17} > $")
    return "\n".join(lines)

SCRIPTS["T02"] = make_script_t02()

# =============================================================================
# T03 — Listagens de Margaret (1 <= N <= 2*10^5, 1 <= A_i <= 10^9)
# =============================================================================
GENERATORS["T03"] = r"""#include "testlib.h"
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

    cout << n << "\n";
    for (int i = 0; i < n; ++i) cout << a[i] << (i + 1 == n ? "" : " ");
    cout << "\n";
    return 0;
}
"""

def make_script_t03():
    lines = [
        "gen all_equal 1 1 > $",
        "gen all_equal 1 1000000000 > $",
        "gen all_equal 131072 1000000000 > $",
        "gen all_equal 200000 1000000000 > $",
        "gen cascade 200000 1 > $",
        "gen multi_cascade 200000 2 > $",
        "gen distinct_inc 200000 3 > $",
        "gen all_distinct 200000 4 > $",
        "gen small_vals 200000 5 > $",
        "gen random 200000 6 > $",
    ]
    for sz in [3, 4, 8, 16, 64, 500, 1000, 5000, 20000, 50000, 100000, 199999]:
        for mode in ["all_equal", "cascade", "multi_cascade", "distinct_inc", "small_vals", "random"]:
            v = "1000000000" if mode == "all_equal" else "1"
            lines.append(f"gen {mode} {sz} {v} > $")
    while len(lines) < 102:
        sz = 1000 + (len(lines) * 1993) % 198000
        mode = "multi_cascade" if len(lines) % 2 == 0 else "random"
        lines.append(f"gen {mode} {sz} {len(lines)} > $")
    return "\n".join(lines)

SCRIPTS["T03"] = make_script_t03()

# =============================================================================
# T04 — O painel de Hamming (1 <= N <= 500, 1 <= Q <= 2*10^5, 1 <= A_ij <= 10^6)
# =============================================================================
GENERATORS["T04"] = r"""#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 4);
    int q = opt<int>(3, 5);

    cout << n << " " << q << "\n";
    int cnt = 1;
    for (int i = 0; i < n; ++i) {
        for (int j = 0; j < n; ++j) {
            int val = (type == "random") ? rnd.next(1, 1000000) : cnt++;
            cout << val << (j + 1 == n ? "" : " ");
        }
        cout << "\n";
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
        const char cmds[] = {'D', 'E', 'H', 'V'};
        for (int i = 0; i < q; ++i) s += cmds[rnd.next(0, 3)];
    }

    cout << s << "\n";
    return 0;
}
"""

def make_script_t04():
    lines = ["gen sym 1 2 0 > $"]
    # Todas as 8 simetrias em N=500 com Q máximo (200000 par / 199999 ímpar)
    for sym in range(8):
        q = 200000 if sym < 4 else 199999
        lines.append(f"gen sym 500 {q} {sym} > $")
    lines.append("gen random 500 200000 > $")

    # Todas as 8 simetrias com elementos distintos em múltiplos tamanhos N
    for n in [2, 3, 4, 10, 50, 200]:
        for sym in range(8):
            q = (4 + 2 * sym) if sym < 4 else (5 + 2 * sym)
            lines.append(f"gen sym {n} {q} {sym} > $")

    while len(lines) < 102:
        n = 10 + (len(lines) * 31) % 490
        q = 100 + (len(lines) * 1997) % 199900
        lines.append(f"gen random {n} {q} > $")
    return "\n".join(lines)

SCRIPTS["T04"] = make_script_t04()

# =============================================================================
# G01 — Os volumes de Knuth (1 <= K <= N <= 2*10^5, 1 <= A_i <= 10^9)
# =============================================================================
GENERATORS["G01"] = r"""#include "testlib.h"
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

    cout << n << " " << k << "\n";
    for (int i = 0; i < n; ++i) cout << a[i] << (i + 1 == n ? "" : " ");
    cout << "\n";
    return 0;
}
"""

def make_script_g01():
    lines = [
        "gen all_max 1 1 > $",
        "gen all_max 200000 1 > $",
        "gen all_max 200000 200000 > $",
        "gen all_max 200000 100000 > $",
        "gen alternating_bs 200000 75000 > $",
        "gen alternating_bs 200000 133333 > $",
        "gen dominant 200000 50 > $",
        "gen all_one 200000 3 > $",
        "gen random 200000 1000 > $",
    ]
    for sz in [2, 5, 10, 50, 100, 1000, 10000, 50000, 100000, 199999]:
        ks = sorted({1, max(1, sz // 2), sz})
        for k in ks:
            lines.append(f"gen random {sz} {k} {sz % 17 + 1} > $")
            lines.append(f"gen dominant {sz} {k} {sz % 19 + 1} > $")
    while len(lines) < 102:
        n = 100 + (len(lines) * 1999) % 199900
        k = 1 + (len(lines) * 73) % n
        mode = "alternating_bs" if len(lines) % 3 == 0 else "random"
        lines.append(f"gen {mode} {n} {k} {len(lines)} > $")
    return "\n".join(lines)

SCRIPTS["G01"] = make_script_g01()

# =============================================================================
# G02 — Placar dinâmico de Tarjan (1 <= N, Q <= 2*10^5, -10^9 <= A_i, X <= 10^9)
# =============================================================================
GENERATORS["G02"] = r"""#include "testlib.h"
#include <iostream>
#include <vector>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);
    int q = opt<int>(3, 10);

    cout << n << " " << q << "\n";
    for (int i = 0; i < n; ++i) {
        long long v = 0;
        if (type == "extremes") v = (i % 2 == 0) ? 1000000000LL : -1000000000LL;
        else if (type == "all_max") v = 1000000000LL;
        else if (type == "zero_updates") v = 0;
        else v = rnd.next(-1000000000LL, 1000000000LL);
        cout << v << (i + 1 == n ? "" : " ");
    }
    cout << "\n";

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
            cout << "1 " << p << " " << x << "\n";
        } else {
            int l = rnd.next(1, n);
            int r = rnd.next(l, n);
            if (type == "full_range" || type == "alternating_extremes") { l = 1; r = n; }
            cout << "2 " << l << " " << r << "\n";
        }
    }
    return 0;
}
"""

def make_script_g02():
    lines = [
        "gen extremes 1 1 1 > $",
        "gen zero_updates 1 1 2 > $",
        "gen extremes 1 200000 3 > $",
        "gen all_max 200000 1 4 > $",
        "gen all_max 200000 200000 5 > $",
        "gen extremes 200000 200000 6 > $",
        "gen full_range 200000 200000 7 > $",
        "gen mostly_updates 200000 200000 8 > $",
        "gen mostly_queries 200000 200000 9 > $",
        "gen alternating_extremes 200000 200000 10 > $",
        "gen zero_updates 200000 200000 11 > $",
        "gen random 200000 200000 12 > $",
    ]
    for sz in [2, 5, 10, 50, 500, 5000, 20000, 100000, 199999]:
        for mode in ["extremes", "full_range", "mostly_updates", "mostly_queries", "zero_updates", "random"]:
            lines.append(f"gen {mode} {sz} {sz} {sz % 31 + 1} > $")
    while len(lines) < 102:
        n = 1000 + (len(lines) * 1993) % 199000
        q = 1000 + (len(lines) * 1997) % 199000
        lines.append(f"gen random {n} {q} {len(lines)} > $")
    return "\n".join(lines)

SCRIPTS["G02"] = make_script_g02()

# =============================================================================
# G03 — O cupom de Dijkstra (2 <= N <= 10^5, 0 <= M <= 2*10^5, U != V, 1 <= W <= 10^9)
# =============================================================================
GENERATORS["G03"] = r"""#include "testlib.h"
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

    cout << n << " " << edges.size() << "\n";
    for (auto& [u, v, w] : edges) {
        cout << u << " " << v << " " << w << "\n";
    }
    return 0;
}
"""

def make_script_g03():
    lines = [
        "gen empty 2 0 1 > $",
        "gen empty 100000 0 2 > $",
        "gen disconnected 100000 200000 3 > $",
        "gen line_max 100000 99999 4 > $",
        "gen multi_edges 100000 200000 5 > $",
        "gen greedy_trap 100000 200000 6 > $",
        "gen random 100000 200000 7 > $",
    ]
    for sz in [3, 5, 10, 50, 500, 5000, 20000, 50000, 99999]:
        for mode in ["disconnected", "greedy_trap", "multi_edges", "random"]:
            lines.append(f"gen {mode} {sz} {min(200000, sz * 2)} {sz % 37 + 1} > $")
    while len(lines) < 102:
        n = 5 + (len(lines) * 997) % 99995
        m = min(200000, n + (len(lines) * 313) % 50000)
        mode = "greedy_trap" if len(lines) % 4 == 0 else "random"
        lines.append(f"gen {mode} {n} {m} {len(lines)} > $")
    return "\n".join(lines)

SCRIPTS["G03"] = make_script_g03()

# =============================================================================
# G04 — A revanche de Newton (2 <= N <= 2*10^5, 1 <= A_i <= 2*10^5)
# =============================================================================
GENERATORS["G04"] = r"""#include "testlib.h"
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

    cout << a.size() << "\n";
    for (size_t i = 0; i < a.size(); ++i) cout << a[i] << (i + 1 == a.size() ? "" : " ");
    cout << "\n";
    return 0;
}
"""

def make_script_g04():
    lines = [
        "gen all_one 2 1 > $",
        "gen all_max 2 2 > $",
        "gen all_one 200000 3 > $",
        "gen all_max 200000 4 > $",
        "gen perm 200000 5 > $",
        "gen hidden_gcd 200000 66653 > $",
        "gen hidden_gcd 200000 66643 > $",
        "gen all_primes 17984 6 > $",
        "gen top_half 100000 7 > $",
        "gen highly_composite 200000 8 > $",
        "gen multiples_of_two 200000 9 > $",
        "gen random 200000 10 > $",
    ]
    for sz in [3, 5, 10, 50, 500, 5000, 20000, 50000, 100000, 199999]:
        for mode in ["all_one", "perm", "hidden_gcd", "multiples_of_two", "random"]:
            extra = "66653" if mode == "hidden_gcd" else str(sz % 29 + 1)
            lines.append(f"gen {mode} {sz} {extra} > $")
    while len(lines) < 102:
        sz = 100 + (len(lines) * 1993) % 199900
        lines.append(f"gen random {sz} {len(lines)} > $")
    return "\n".join(lines)

SCRIPTS["G04"] = make_script_g04()

# =============================================================================
# G05 — A assinatura de Liskov (3 <= |S| <= 5*10^5, 'a'-'z')
# =============================================================================
GENERATORS["G05"] = r"""#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 20);

    string s = "";
    if (type == "all_a") {
        s = string(n, 'a');
    } else if (type == "anti_slice") {
        int left = n / 2;
        int right = n - left - 1;
        s = string(left, 'a') + "b" + string(max(1, right), 'a');
        s = s.substr(0, n);
    } else if (type == "border_chain") {
        string block = "abaababaaba";
        while ((int)s.size() < n) s += block;
        s = s.substr(0, n);
    } else if (type == "thue_morse") {
        s = "a";
        while ((int)s.size() < n) {
            string inv = s;
            for (char& ch : inv) ch = (ch == 'a' ? 'b' : 'a');
            s += inv;
        }
        s = s.substr(0, n);
    } else if (type == "two_occurrences_only") {
        // Determinístico: 'x' só aparece nas 2 pontas do prefixo/sufixo, garantindo NAO com borda L1 grande
        int half = max(1, (n - 1) / 2);
        string p = "x" + string(half - 1, 'y');
        int mid_len = n - 2 * half; // 1 (se ímpar) ou 2 (se par)
        string mid = (mid_len == 1) ? "z" : "zw";
        s = p + mid + p;
    } else {
        int alpha = opt<int>(3, 3);
        for (int i = 0; i < n; ++i) s += (char)('a' + rnd.next(0, alpha - 1));
    }

    cout << s << "\n";
    return 0;
}
"""

def make_script_g05():
    lines = [
        "gen all_a 3 1 > $",
        "gen anti_slice 3 2 > $",
        "gen two_occurrences_only 3 3 > $",
        "gen all_a 500000 4 > $",
        "gen anti_slice 500000 5 > $",
        "gen border_chain 500000 6 > $",
        "gen thue_morse 500000 7 > $",
        "gen two_occurrences_only 500000 8 > $",
        "gen two_occurrences_only 499999 9 > $",
        "gen random 500000 2 10 > $",
        "gen random 500000 26 11 > $",
    ]
    for sz in [5, 17, 25, 100, 1000, 10000, 50000, 200000, 499998]:
        for mode in ["all_a", "anti_slice", "border_chain", "thue_morse", "two_occurrences_only"]:
            lines.append(f"gen {mode} {sz} {sz % 23 + 1} > $")
    while len(lines) < 102:
        sz = 100 + (len(lines) * 4999) % 499900
        alpha = 2 + (len(lines) % 5)
        lines.append(f"gen random {sz} {alpha} {len(lines)} > $")
    return "\n".join(lines)

SCRIPTS["G05"] = make_script_g05()

# =============================================================================
# G06 — A estratégia de Bellman e Torvalds (1 <= N <= 5*10^4, 2 <= K <= 8, 1 <= D <= K)
# =============================================================================
GENERATORS["G06"] = r"""#include "testlib.h"
#include <iostream>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);
    int k = opt<int>(3, 4);
    int d = opt<int>(4, 2);
    if (d > k) d = k;

    cout << n << " " << k << " " << d << "\n";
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
        cout << a << " " << b << " " << c << "\n";
    }
    return 0;
}
"""

def make_script_g06():
    lines = [
        "gen all_neg 1 2 1 1 > $",
        "gen all_pos 1 2 2 2 > $",
        "gen all_neg 50000 8 1 3 > $",
        "gen all_neg 50000 8 8 4 > $",
        "gen all_pos 50000 8 8 5 > $",
        "gen sprint_trap 50000 8 2 6 > $",
        "gen sprint_trap 50000 7 7 7 > $",
        "gen rest_before_sprint 50000 8 2 8 > $",
        "gen rest_before_sprint 50000 7 5 9 > $",
        "gen random 50000 8 3 10 > $",
        "gen random 50000 7 6 11 > $",
        "gen random 50000 2 1 12 > $",
    ]
    for k in [2, 3, 4, 5, 6, 7, 8]:
        d_vals = sorted({1, max(1, k // 2), max(1, k - 1), k})
        for d in d_vals:
            sz = [50, 500, 5000, 50000][(k + d) % 4]
            for mode in ["all_neg", "rest_before_sprint", "random"]:
                lines.append(f"gen {mode} {sz} {k} {d} {k*10 + d} > $")
    while len(lines) < 102:
        n = 100 + (len(lines) * 499) % 49900
        k = 2 + (len(lines) % 7)
        d = 1 + (len(lines) % k)
        lines.append(f"gen random {n} {k} {d} {len(lines)} > $")
    return "\n".join(lines)

SCRIPTS["G06"] = make_script_g06()

# =============================================================================
# PARSER, VERIFICAÇÃO DE LIMITES / UNICIDADE / INVARIANTES E TRIAGEM
# =============================================================================

def sql_escape(val):
    if val is None:
        return "NULL"
    escaped = val.replace("\\", "\\\\").replace("'", "\\'")
    return f"'{escaped}'"

def parse_yaml_frontmatter(content):
    meta = {}
    tags = []
    m = re.match(r"^---\s*\n(.*?)\n---\s*\n", content, re.DOTALL)
    if not m:
        return meta, tags, content
    yaml_text = m.group(1)
    body = content[m.end():]
    in_tags = False
    for line in yaml_text.splitlines():
        s = line.strip()
        if not s or s.startswith("#"):
            continue
        if s.startswith("tags:"):
            in_tags = True
            continue
        if in_tags and s.startswith("- "):
            tags.append(s[2:].strip().strip('"').strip("'"))
            continue
        in_tags = False
        if ":" in s:
            k, v = s.split(":", 1)
            meta[k.strip()] = v.strip().strip('"').strip("'")
    return meta, tags, body

def parse_markdown_sections(body):
    sections = {}
    current_key = "intro"
    current_lines = []
    for line in body.splitlines():
        m = re.match(r"^###\s+([A-Za-zÀ-ÿ0-9_\s]+)", line)
        if m:
            sections[current_key] = "\n".join(current_lines).strip()
            current_key = m.group(1).strip().lower()
            current_lines = []
        else:
            current_lines.append(line)
    sections[current_key] = "\n".join(current_lines).strip()
    return sections

def extract_sample_tests(test_cases_text):
    blocks = re.findall(r"```text\s*\n(.*?)```", test_cases_text, re.DOTALL)
    samples = []
    for i in range(0, len(blocks), 2):
        inp = blocks[i].strip("\r\n")
        out = blocks[i + 1].strip("\r\n") if i + 1 < len(blocks) else ""
        if inp and not inp.endswith("\n"):
            inp += "\n"
        if out and not out.endswith("\n"):
            out += "\n"
        samples.append({"input": inp, "output": out, "is_sample": True})
    return samples

def parse_script_lines(script_text):
    parsed = []
    for line in script_text.splitlines():
        t = line.strip()
        if not t or t.startswith("#") or t.startswith("//"):
            continue
        cleaned = re.sub(r">\s*\$?.*$", "", t)
        cleaned = re.sub(r"^(\./)?gen(\.exe)?\b\s*", "", cleaned.strip(), flags=re.I).strip()
        args = re.findall(r'"([^"]*)"|\'([^\']*)\'|(\S+)', cleaned)
        parsed.append([a[0] or a[1] or a[2] for a in args if (a[0] or a[1] or a[2])])
    return parsed

def compare_outputs(actual, expected):
    act_lines = [l.strip().split() for l in actual.strip().splitlines()]
    exp_lines = [l.strip().split() for l in expected.strip().splitlines()]
    return act_lines == exp_lines

def validate_constraints(pid, inp):
    lines = [l.strip() for l in inp.strip().splitlines() if l.strip()]
    if pid == "I01":
        n, k, e, f = map(int, lines[0].split())
        assert 1 <= n <= 10**4 and 1 <= k <= 10**4 and 0 <= e <= 10**8 and 1 <= f <= 10**4
    elif pid == "I02":
        a, b = map(int, lines[0].split())
        assert 1 <= a <= 99 and 1 <= b <= 99
    elif pid == "I03":
        n = int(lines[0])
        assert 1 <= n <= 1000 and len(lines) == n + 1
        for s in lines[1:]:
            assert 1 <= len(s) <= 20 and all(33 <= ord(c) <= 126 for c in s)
    elif pid == "I04":
        n = int(lines[0])
        arr = list(map(int, lines[1].split()))
        assert 2 <= n <= 10**5 and len(arr) == n and all(1 <= x <= 10**9 for x in arr)
    elif pid == "I05":
        s, p = lines[0], lines[1]
        assert 1 <= len(s) <= 2*10**5 and 1 <= len(p) <= 2*10**5
        assert s.isalpha() and s.isupper() and p.isalpha() and p.isupper()
    elif pid == "I06":
        n = int(lines[0])
        assert 2 <= n <= 10**12
    elif pid == "I07":
        n, m = map(int, lines[0].split())
        assert 1 <= n <= 500 and 1 <= m <= 500 and len(lines) == n + 1
        ant = 0
        for row in lines[1:]:
            assert len(row) == m and all(c in ".#123456789" for c in row)
            ant += sum(1 for c in row if c in "123456789")
        assert ant <= 5000
    elif pid == "I08":
        n = int(lines[0])
        arr = list(map(int, lines[1].split()))
        assert 1 <= n <= 2*10**5 and len(arr) == n and all(1 <= x <= 10**9 for x in arr)
    elif pid == "I09":
        a, b, t = map(int, lines[0].split())
        assert 1 <= a <= 10**9 and 1 <= b <= 10**9 and 1 <= t <= 10**18
    elif pid == "I10":
        n, m, k = map(int, lines[0].split())
        f, c = lines[1], lines[2]
        assert 1 <= n <= 2*10**5 and 1 <= m <= 2*10**5 and 1 <= k <= 10**9
        assert len(f) == n and set(f) <= {"0", "1"}
        assert len(c) == m and set(c) <= {"A", "G", "P", "S", "I"}
    elif pid == "I11":
        n, m = map(int, lines[0].split())
        assert 1 <= n <= 1000 and 1 <= m <= 1000 and len(lines) == n + 1
        for row in lines[1:]:
            assert len(row) == m and set(row) <= {".", "A"}
    elif pid == "I12":
        n = int(lines[0])
        arr = list(map(int, lines[1].split()))
        assert 1 <= n <= 2*10**5 and len(arr) == n and all(-10**9 <= x <= 10**9 for x in arr)
    elif pid == "T01":
        n = int(lines[0])
        assert 1 <= n <= 10**5 and len(lines) == n + 1
    elif pid == "T02":
        n, k = map(int, lines[0].split())
        assert 2 <= n <= 10**9 and 1 <= k <= 2*10**5
    elif pid == "T03":
        n = int(lines[0])
        arr = list(map(int, lines[1].split()))
        assert 1 <= n <= 2*10**5 and len(arr) == n and all(1 <= x <= 10**9 for x in arr)
    elif pid == "T04":
        n, q = map(int, lines[0].split())
        assert 1 <= n <= 500 and 1 <= q <= 2*10**5 and len(lines) == n + 2
        assert len(lines[-1]) == q and set(lines[-1]) <= {"D", "E", "H", "V"}
    elif pid == "G01":
        n, k = map(int, lines[0].split())
        arr = list(map(int, lines[1].split()))
        assert 1 <= k <= n <= 2*10**5 and len(arr) == n and all(1 <= x <= 10**9 for x in arr)
    elif pid == "G02":
        n, q = map(int, lines[0].split())
        arr = list(map(int, lines[1].split()))
        assert 1 <= n <= 2*10**5 and 1 <= q <= 2*10**5 and len(arr) == n
        assert len(lines) == q + 2
        has_type2 = any(l.startswith("2 ") for l in lines[2:])
        assert has_type2
    elif pid == "G03":
        n, m = map(int, lines[0].split())
        assert 2 <= n <= 10**5 and 0 <= m <= 2*10**5 and len(lines) == m + 1
        for edge in lines[1:]:
            u, v, w = map(int, edge.split())
            assert 1 <= u <= n and 1 <= v <= n and u != v and 1 <= w <= 10**9
    elif pid == "G04":
        n = int(lines[0])
        arr = list(map(int, lines[1].split()))
        assert 2 <= n <= 2*10**5 and len(arr) == n and all(1 <= x <= 2*10**5 for x in arr)
    elif pid == "G05":
        s = lines[0]
        assert 3 <= len(s) <= 5*10**5 and s.isalpha() and s.islower()
    elif pid == "G06":
        n, k, d = map(int, lines[0].split())
        assert 1 <= n <= 5*10**4 and 2 <= k <= 8 and 1 <= d <= k and len(lines) == n + 1

def eval_d4_symmetry(cmd_str):
    swapped = False
    flip_r = False
    flip_c = False
    for ch in cmd_str:
        if ch == "H":
            flip_c = not flip_c
        elif ch == "V":
            flip_r = not flip_r
        elif ch == "D":
            swapped, flip_r, flip_c = not swapped, flip_c, not flip_r
        elif ch == "E":
            swapped, flip_r, flip_c = not swapped, not flip_c, flip_r
    return (swapped, flip_r, flip_c)

def triage_problem(pid, samples, gen_cpp, gen_script, sol_cpp, time_limit_s):
    with tempfile.TemporaryDirectory() as tmp:
        gen_src = os.path.join(tmp, "gen.cpp")
        gen_bin = os.path.join(tmp, "gen")
        sol_src = os.path.join(tmp, "sol.cpp")
        sol_bin = os.path.join(tmp, "sol")
        with open(gen_src, "w", encoding="utf-8") as f:
            f.write(gen_cpp)
        with open(sol_src, "w", encoding="utf-8") as f:
            f.write(sol_cpp)

        c_gen = subprocess.run(
            ["g++", "-O2", "-std=c++20", "-I", TESTLIB_INCLUDE, gen_src, "-o", gen_bin],
            capture_output=True, text=True
        )
        if c_gen.returncode != 0:
            raise RuntimeError(f"[{pid}] Falha ao compilar gen.cpp:\n{c_gen.stderr}")

        c_sol = subprocess.run(
            ["g++", "-O2", "-std=c++17", sol_src, "-o", sol_bin],
            capture_output=True, text=True
        )
        if c_sol.returncode != 0:
            raise RuntimeError(f"[{pid}] Falha ao compilar {pid}.cpp:\n{c_sol.stderr}")

        seen_hashes = {}
        max_elapsed = 0.0
        t04_distinct_syms = set()
        t04_n500_syms = set()

        # 1. Validar os 3 exemplos oficiais
        for idx, s in enumerate(samples, 1):
            validate_constraints(pid, s["input"])
            h = hashlib.sha256(s["input"].encode("utf-8")).hexdigest()
            if h in seen_hashes:
                raise RuntimeError(f"[{pid}] Exemplo {idx} duplicado com caso {seen_hashes[h]}!")
            seen_hashes[h] = f"sample#{idx}"

            r = subprocess.run(
                [sol_bin], input=s["input"], capture_output=True, text=True, timeout=max(10.0, time_limit_s * 2.0)
            )
            if r.returncode != 0:
                raise RuntimeError(f"[{pid}] Exemplo {idx} RE: {r.stderr}")
            if not compare_outputs(r.stdout, s["output"]):
                raise RuntimeError(f"[{pid}] Exemplo {idx} WA!\nEsperado:\n{s['output']}\nObtido:\n{r.stdout}")

        # 2. Gerar e executar todos os testes do script.txt
        script_args = parse_script_lines(gen_script)
        for idx, args in enumerate(script_args, 1):
            gr = subprocess.run([gen_bin] + args, capture_output=True, text=True, timeout=15.0)
            if gr.returncode != 0 or not gr.stdout.strip():
                raise RuntimeError(f"[{pid}] Gerador falhou no caso {idx} ({args}): {gr.stderr}")

            inp = gr.stdout
            validate_constraints(pid, inp)
            h = hashlib.sha256(inp.encode("utf-8")).hexdigest()
            if h in seen_hashes:
                raise RuntimeError(f"[{pid}] Input duplicado! Caso script #{idx} ({args}) repete {seen_hashes[h]}")
            seen_hashes[h] = f"script#{idx}({args})"

            if pid == "T04":
                lines = [l.strip() for l in inp.strip().splitlines() if l.strip()]
                n_val = int(lines[0].split()[0])
                elems = []
                for row in lines[1:1 + n_val]:
                    elems.extend(row.split())
                if n_val >= 2 and len(set(elems)) == n_val * n_val:
                    sym = eval_d4_symmetry(lines[-1])
                    t04_distinct_syms.add(sym)
                    if n_val == 500:
                        t04_n500_syms.add(sym)

            t0 = time.monotonic()
            sr = subprocess.run(
                [sol_bin], input=inp, capture_output=True, text=True, timeout=max(10.0, time_limit_s * 2.0)
            )
            dt = time.monotonic() - t0
            max_elapsed = max(max_elapsed, dt)
            if sr.returncode != 0:
                raise RuntimeError(f"[{pid}] Solução de controle falhou (RE) no caso gerado {idx} ({args}): {sr.stderr}")
            if not sr.stdout.strip():
                raise RuntimeError(f"[{pid}] Solução de controle produziu saída vazia no caso gerado {idx} ({args})")
            if dt > time_limit_s:
                raise RuntimeError(f"[{pid}] Solução excedeu time_limit={time_limit_s}s ({dt:.3f}s) no caso {idx} ({args})")

        if pid == "T04":
            if len(t04_distinct_syms) != 8:
                raise RuntimeError(f"[T04] Esperava 8 simetrias D4 com elementos distintos, encontrei {len(t04_distinct_syms)}")
            if len(t04_n500_syms) != 8:
                raise RuntimeError(f"[T04] Esperava 8 simetrias D4 em N=500, encontrei {len(t04_n500_syms)}")

        return len(samples) + len(script_args), max_elapsed

def main():
    print("Iniciando processamento, reforço e triagem das 22 questões da Fase Final (Maratona Turing 2026)...")
    parsed_problems = []

    assets_dest_dir = os.path.join(BASE_DIR, "database", "seeders", "prova_final", "assets")
    gen_dir = os.path.join(BASE_DIR, "database", "seeders", "prova_final", "generators")
    os.makedirs(assets_dest_dir, exist_ok=True)
    os.makedirs(gen_dir, exist_ok=True)

    for pid in PROBLEMS_ORDER:
        matches = glob.glob(f"{SOURCE_DIR}/nivel-*/*-{pid} - *.md")
        if not matches:
            print(f"Erro: Markdown para {pid} não encontrado!", file=sys.stderr)
            sys.exit(1)
        md_path = sorted(matches)[0]

        with open(md_path, "r", encoding="utf-8") as f:
            raw_content = f.read()

        meta, yaml_tags, body = parse_yaml_frontmatter(raw_content)
        sections = parse_markdown_sections(body)

        title = meta.get("titulo", f"Problema {pid}")
        diff_raw = meta.get("dificuldade", "Fácil").lower()
        diff = "easy"
        if "dif" in diff_raw and "méd" not in diff_raw and "med" not in diff_raw:
            diff = "hard"
        elif "méd" in diff_raw or "med" in diff_raw:
            diff = "medium"

        # Sem TLE estrito: 5s base (15s Python / 11s Java) para <=1500ms; 8s base (24s Python / 17s Java) para >=2000ms
        ms = int(meta.get("tempo_limite_ms", 1000))
        time_limit = 5 if ms <= 1500 else 8
        memory_limit = int(meta.get("limite_memoria_mb", 256))

        enunciado = sections.get("enunciado", "")
        entrada = sections.get("entrada", "")
        saida = sections.get("saída", sections.get("saida", ""))
        limites = sections.get("limites", "")
        casos_text = sections.get("casos de teste", "")

        samples = extract_sample_tests(casos_text)
        if len(samples) != 3:
            print(f"Erro: Esperava 3 exemplos em {pid}, encontrei {len(samples)}", file=sys.stderr)
            sys.exit(1)

        sample_in = samples[0]["input"]
        sample_out = samples[0]["output"]

        sol_matches = glob.glob(f"{SOURCE_DIR}/nivel-*/solutions/{pid}.cpp")
        if not sol_matches:
            print(f"Erro: Solução C++ para {pid} não encontrada!", file=sys.stderr)
            sys.exit(1)
        sol_source_path = sorted(sol_matches)[0]
        with open(sol_source_path, "r", encoding="utf-8") as f:
            sol_cpp = f.read()
        sol_orig_hash = hashlib.sha256(sol_cpp.encode("utf-8")).hexdigest()

        if pid in ILLUSTRATION_CODES:
            src_png = os.path.join(SOURCE_DIR, "folha-prova", "imagens", "questoes", f"{pid}.png")
            visual_kind = "ilustracao"
        else:
            src_png = os.path.join(SOURCE_DIR, "folha-prova", "diagramas", "png", f"{pid}.png")
            visual_kind = "diagrama"

        if not os.path.isfile(src_png):
            print(f"Erro: Recurso visual não encontrado em {src_png}", file=sys.stderr)
            sys.exit(1)
        shutil.copy2(src_png, os.path.join(assets_dest_dir, f"{pid}.png"))

        gen_cpp = GENERATORS[pid].lstrip("\n")
        gen_script = SCRIPTS[pid].strip() + "\n"

        total_cases, max_dt = triage_problem(pid, samples, gen_cpp, gen_script, sol_cpp, time_limit)

        balloon_name, balloon_hex = BALLOON_COLORS[pid]
        slug_name = re.sub(r"[^a-z0-9]+", "_", title.lower()).strip("_")
        basename = f"{pid.lower()}_{slug_name}"[:50]

        tags = yaml_tags if yaml_tags else [
            "maratona-turing",
            "fase-final",
            meta.get("categoria", "geral").lower(),
            meta.get("origem", "geral").lower(),
        ]

        parsed_problems.append({
            "id": pid,
            "title": title,
            "basename": basename,
            "difficulty": diff,
            "time_limit": time_limit,
            "time_limit_ms": ms,
            "memory_limit": memory_limit,
            "enunciado": enunciado,
            "entrada": entrada,
            "saida": saida,
            "limites": limites,
            "samples": samples,
            "sample_in": sample_in,
            "sample_out": sample_out,
            "sol_cpp": sol_cpp,
            "sol_sha256": sol_orig_hash,
            "gen_cpp": gen_cpp,
            "gen_script": gen_script,
            "balloon_name": balloon_name,
            "balloon_hex": balloon_hex,
            "tags": tags,
            "visual_kind": visual_kind,
        })

        p_dir = os.path.join(gen_dir, pid)
        os.makedirs(p_dir, exist_ok=True)
        with open(os.path.join(p_dir, "gen.cpp"), "w", encoding="utf-8") as f:
            f.write(gen_cpp)
        with open(os.path.join(p_dir, "script.txt"), "w", encoding="utf-8") as f:
            f.write(gen_script)
        with open(os.path.join(p_dir, "solution.cpp"), "w", encoding="utf-8") as f:
            f.write(sol_cpp)

        # Verificar integridade SHA-256 contra o código de controle original
        with open(os.path.join(p_dir, "solution.cpp"), "rb") as f:
            assert hashlib.sha256(f.read()).hexdigest() == sol_orig_hash

        print(f"  [OK] {pid} - {title:<36} | {time_limit}s (Py {time_limit*3}s) | {total_cases} únicos (0 dup, max {max_dt:.3f}s) | {visual_kind}")

    manifest = {
        p["id"]: {
            "title": p["title"],
            "visual_kind": p["visual_kind"],
            "asset_file": f"{p['id']}.png",
            "solution_sha256": p["sol_sha256"],
            "samples": p["samples"],
        }
        for p in parsed_problems
    }
    manifest_path = os.path.join(BASE_DIR, "database", "seeders", "prova_final", "manifest.json")
    with open(manifest_path, "w", encoding="utf-8") as f:
        json.dump(manifest, f, ensure_ascii=False, indent=2)

    sql_dir = os.path.join(BASE_DIR, "database", "sql")
    os.makedirs(sql_dir, exist_ok=True)
    sql_bank_file = os.path.join(sql_dir, "prova_final_problem_bank.sql")
    sql_poly_file = os.path.join(sql_dir, "prova_final_polygon.sql")

    with open(sql_bank_file, "w", encoding="utf-8") as sql:
        sql.write("-- =============================================================================\n")
        sql.write("-- FASE FINAL - MARATONA TURING 2026: PROBLEM BANK\n")
        sql.write("-- Carga idempotente das 22 questões (sem dependência de usuário)\n")
        sql.write("-- =============================================================================\n\n")
        for p in parsed_problems:
            tags_json = json.dumps(p["tags"], ensure_ascii=False)
            sql.write(f"""INSERT INTO problem_bank (
    code, name, description, input_description, output_description,
    sample_input, sample_output, notes, time_limit, memory_limit,
    source, source_url, difficulty, tags, is_active, created_at, updated_at
) VALUES (
    {sql_escape(p['id'])},
    {sql_escape(p['title'])},
    {sql_escape(p['enunciado'])},
    {sql_escape(p['entrada'])},
    {sql_escape(p['saida'])},
    {sql_escape(p['sample_in'])},
    {sql_escape(p['sample_out'])},
    {sql_escape(p['limites'])},
    {p['time_limit']},
    {p['memory_limit']},
    'Maratona Turing 2026 - Fase Final',
    NULL,
    '{p['difficulty']}',
    {sql_escape(tags_json)},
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
    updated_at = NOW();\n\n""")

    codes_sql = ", ".join(sql_escape(p["id"]) for p in parsed_problems)
    with open(sql_poly_file, "w", encoding="utf-8") as sql:
        sql.write("-- FASE FINAL - MARATONA TURING 2026: POLYGON EXERCISES (rascunhos)\n")
        sql.write("-- Requer @prova_owner_id (definido por ProvaPolygonSeeder).\n\n")
        sql.write(f"DELETE FROM polygon_exercises WHERE short_name IN ({codes_sql});\n\n")
        for p in parsed_problems:
            manual_tests_json = json.dumps(p["samples"], ensure_ascii=False)
            sql.write(f"""INSERT INTO polygon_exercises (
    contest_id, name, short_name, basename, time_limit, memory_limit, output_limit,
    description, input_description, output_description, notes,
    color_name, color_hex, generator_source, generator_script,
    manual_tests, solution_accept, solution_tle, solution_wrong,
    additional_solutions, status, calibration_results,
    published_problem_id, published_bank_code, created_by, created_at, updated_at
) VALUES (
    NULL,
    {sql_escape(p['title'])},
    {sql_escape(p['id'])},
    {sql_escape(p['basename'])},
    {p['time_limit']},
    {p['memory_limit']},
    1024,
    {sql_escape(p['enunciado'])},
    {sql_escape(p['entrada'])},
    {sql_escape(p['saida'])},
    {sql_escape(p['limites'])},
    {sql_escape(p['balloon_name'])},
    {sql_escape(p['balloon_hex'])},
    {sql_escape(p['gen_cpp'])},
    {sql_escape(p['gen_script'])},
    {sql_escape(manual_tests_json)},
    {sql_escape(p['sol_cpp'])},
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
);\n\n""")

    print("\nTodas as 22 questões geradas e triadas com 0 duplicatas e códigos de controle intactos!")


if __name__ == "__main__":
    main()
