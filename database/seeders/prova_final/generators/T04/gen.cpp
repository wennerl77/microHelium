#include "testlib.h"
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
