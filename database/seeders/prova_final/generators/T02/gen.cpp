#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);

    long long n = 2, k = 1;
    if (type == "manual") {
        n = opt<long long>(2);
        k = opt<long long>(3);
    } else if (type == "k_one") {
        n = rnd.next(2LL, 1000000000LL);
        k = 1;
    } else if (type == "k_even") {
        n = rnd.next(2LL, 1000000000LL);
        k = rnd.next(1LL, 100000LL) * 2;
    } else if (type == "k_odd") {
        n = rnd.next(2LL, 1000000000LL);
        k = rnd.next(0LL, 99999LL) * 2 + 1;
    } else if (type == "n_less_k") {
        k = rnd.next(10LL, 200000LL);
        n = rnd.next(2LL, k - 1);
    } else {
        n = rnd.next(2LL, 1000000000LL);
        k = rnd.next(1LL, 200000LL);
    }

    cout << n << " " << k << "\n";
    return 0;
}
