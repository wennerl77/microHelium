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
