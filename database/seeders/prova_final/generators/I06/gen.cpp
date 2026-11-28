#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);

    long long n = 2;
    if (type == "manual") {
        n = opt<long long>(2);
    } else if (type == "random") {
        long long lo = opt<long long>(2, 2);
        long long hi = opt<long long>(3, 1000000000000LL);
        n = rnd.next(lo, hi);
    }

    cout << n << "\n";
    return 0;
}
