#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);

    if (type == "manual") {
        long long n = opt<long long>(2);
        long long m = opt<long long>(3);
        long long k = opt<long long>(4);
        string f = opt<string>(5);
        string c = opt<string>(6);
        cout << n << " " << m << " " << k << "\n" << f << "\n" << c << "\n";
        return 0;
    }

    int n = opt<int>(2, 10);
    int m = opt<int>(3, 10);
    long long k = opt<long long>(4, 1);

    string f(n, '0'), c(m, 'A');
    const char cmds[] = {'A', 'G', 'P', 'S', 'I'};

    if (type == "all_S") {
        f = string(n, '1');
        c = string(m, 'S');
    } else if (type == "all_S_anti") {
        f = string(n, '1');
        c = "G" + string(max(0, m - 1), 'S');
    } else if (type == "all_I") {
        for (int i = 0; i < n; ++i) f[i] = (i % 2 == 0) ? '0' : '1';
        c = string(m, 'I');
    } else if (type == "anti_cw") {
        for (int i = 0; i < n; ++i) f[i] = (char)('0' + rnd.next(0, 1));
        c[0] = 'G';
        for (int i = 1; i < m; ++i) c[i] = cmds[rnd.next(0, 4)];
    } else {
        for (int i = 0; i < n; ++i) f[i] = (char)('0' + rnd.next(0, 1));
        for (int i = 0; i < m; ++i) c[i] = cmds[rnd.next(0, 4)];
    }

    cout << n << " " << m << " " << k << "\n";
    cout << f << "\n" << c << "\n";
    return 0;
}
