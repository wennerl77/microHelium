#include "testlib.h"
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
