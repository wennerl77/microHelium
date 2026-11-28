#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);

    long long n = 1, k = 1, e = 0, f = 1;

    if (type == "manual") {
        n = opt<long long>(2);
        k = opt<long long>(3);
        e = opt<long long>(4);
        f = opt<long long>(5);
    } else if (type == "enough_exact") {
        n = rnd.next(1LL, 10000LL);
        k = rnd.next(1LL, 10000LL);
        e = n * k;
        f = rnd.next(1LL, 10000LL);
    } else if (type == "enough_more") {
        n = rnd.next(1LL, 5000LL);
        k = rnd.next(1LL, 5000LL);
        e = rnd.next(n * k + 1, 100000000LL);
        f = rnd.next(1LL, 10000LL);
    } else if (type == "exact_mult") {
        f = rnd.next(1LL, 10000LL);
        long long batches = rnd.next(1LL, 10000LL);
        long long faltam = f * batches;
        n = rnd.next(1LL, 10000LL);
        k = (faltam + n - 1) / n;
        if (k > 10000) { k = 10000; n = 10000; }
        long long total = n * k;
        e = (total >= faltam) ? (total - faltam) : 0;
        if (e > 100000000LL) e = 100000000LL;
    } else if (type == "rem_one") {
        f = rnd.next(2LL, 10000LL);
        n = rnd.next(1LL, 10000LL);
        k = rnd.next(1LL, 10000LL);
        long long total = n * k;
        if (total > 1) {
            long long m = rnd.next(0LL, (total - 1) / f);
            long long faltam = m * f + 1;
            e = total - faltam;
        }
    } else if (type == "rem_f_minus_1") {
        f = rnd.next(3LL, 10000LL);
        n = rnd.next(100LL, 10000LL);
        k = rnd.next(100LL, 10000LL);
        long long total = n * k;
        long long m = rnd.next(0LL, max(0LL, (total - f + 1) / f));
        long long faltam = m * f + (f - 1);
        if (faltam > total) faltam = total;
        e = total - faltam;
    } else if (type == "small") {
        n = rnd.next(1LL, 50LL);
        k = rnd.next(1LL, 50LL);
        e = rnd.next(0LL, 3000LL);
        f = rnd.next(1LL, 50LL);
    } else {
        n = rnd.next(1LL, 10000LL);
        k = rnd.next(1LL, 10000LL);
        e = rnd.next(0LL, 100000000LL);
        f = rnd.next(1LL, 10000LL);
    }

    cout << n << " " << k << " " << e << " " << f << "\n";
    return 0;
}
