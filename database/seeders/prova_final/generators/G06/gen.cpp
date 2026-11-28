#include "testlib.h"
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
