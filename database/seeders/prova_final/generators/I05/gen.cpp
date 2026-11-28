#include "testlib.h"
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
