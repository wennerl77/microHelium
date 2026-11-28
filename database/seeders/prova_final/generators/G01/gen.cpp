#include "testlib.h"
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
