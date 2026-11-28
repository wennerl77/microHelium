#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);

    int a = 1, b = 1;
    if (type == "manual") {
        a = opt<int>(2);
        b = opt<int>(3);
    } else if (type == "ambigua") {
        a = rnd.next(1, 12);
        b = rnd.next(1, 12);
    } else if (type == "br_only") {
        int dias[13] = {0, 31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31};
        b = rnd.next(1, 12);
        a = rnd.next(13, dias[b]);
    } else if (type == "eua_only") {
        int dias[13] = {0, 31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31};
        a = rnd.next(1, 12);
        b = rnd.next(13, dias[a]);
    } else if (type == "invalid") {
        a = rnd.next(13, 99);
        b = rnd.next(13, 99);
    } else {
        a = rnd.next(1, 99);
        b = rnd.next(1, 99);
    }

    cout << a << " " << b << "\n";
    return 0;
}
