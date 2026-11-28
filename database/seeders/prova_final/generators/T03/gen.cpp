#include "testlib.h"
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
