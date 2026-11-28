#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);

    long long a = 1, b = 1, t = 1;
    if (type == "manual") {
        a = opt<long long>(2);
        b = opt<long long>(3);
        t = opt<long long>(4);
    } else if (type == "equal") {
        a = b = rnd.next(1LL, 1000000000LL);
        t = rnd.next(1LL, 1000000000000000000LL);
    } else if (type == "divides") {
        a = rnd.next(1LL, 1000000LL);
        b = a * rnd.next(1LL, 1000LL);
        t = rnd.next(1LL, 1000000000000000000LL);
    } else if (type == "divides_gt") {
        b = rnd.next(1LL, 1000000LL);
        a = b * rnd.next(2LL, 1000LL);
        t = rnd.next(1LL, 1000000000000000000LL);
    } else if (type == "coprime_big") {
        a = 999999937LL;
        b = 999999929LL;
        t = rnd.next(100000000000000000LL, 1000000000000000000LL);
    } else if (type == "t_small") {
        a = rnd.next(100LL, 1000000000LL);
        b = rnd.next(100LL, 1000000000LL);
        t = rnd.next(1LL, min(a, b) - 1);
    } else {
        a = rnd.next(1LL, 1000000000LL);
        b = rnd.next(1LL, 1000000000LL);
        t = rnd.next(1LL, 1000000000000000000LL);
    }

    cout << a << " " << b << " " << t << "\n";
    return 0;
}
