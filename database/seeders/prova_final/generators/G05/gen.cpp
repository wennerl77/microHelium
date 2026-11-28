#include "testlib.h"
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
