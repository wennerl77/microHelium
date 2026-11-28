#include "testlib.h"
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
