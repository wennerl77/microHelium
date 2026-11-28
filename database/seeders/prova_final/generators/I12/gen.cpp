#include "testlib.h"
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
