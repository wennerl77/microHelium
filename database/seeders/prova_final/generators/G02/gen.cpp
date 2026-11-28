#include "testlib.h"
#include <iostream>
#include <vector>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);
    int q = opt<int>(3, 10);

    cout << n << " " << q << "\n";
    for (int i = 0; i < n; ++i) {
        long long v = 0;
        if (type == "extremes") v = (i % 2 == 0) ? 1000000000LL : -1000000000LL;
        else if (type == "all_max") v = 1000000000LL;
        else if (type == "zero_updates") v = 0;
        else v = rnd.next(-1000000000LL, 1000000000LL);
        cout << v << (i + 1 == n ? "" : " ");
    }
    cout << "\n";

    for (int i = 0; i < q; ++i) {
        bool force_query = (i == q - 1);
        int op = force_query ? 2 : rnd.next(1, 2);
        if (type == "mostly_updates" && !force_query) {
            op = (rnd.next(1, 10) <= 8) ? 1 : 2;
        } else if (type == "mostly_queries") {
            op = (i % 10 == 0 && !force_query) ? 1 : 2;
        } else if (type == "alternating_extremes") {
            op = (i % 2 == 0 && !force_query) ? 1 : 2;
        }

        if (op == 1) {
            int p = (type == "alternating_extremes") ? 1 : rnd.next(1, n);
            long long x = 0;
            if (type == "all_max") x = 1000000000LL;
            else if (type == "zero_updates") x = (i % 2 == 0) ? 0LL : rnd.next(-1000000000LL, 1000000000LL);
            else if (type == "alternating_extremes") x = (i % 4 == 0) ? 1000000000LL : -1000000000LL;
            else x = rnd.next(-1000000000LL, 1000000000LL);
            cout << "1 " << p << " " << x << "\n";
        } else {
            int l = rnd.next(1, n);
            int r = rnd.next(l, n);
            if (type == "full_range" || type == "alternating_extremes") { l = 1; r = n; }
            cout << "2 " << l << " " << r << "\n";
        }
    }
    return 0;
}
