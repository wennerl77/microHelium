#include "testlib.h"
#include <iostream>
#include <vector>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);
    int m = opt<int>(3, 10);

    vector<string> g(n, string(m, '.'));
    if (type == "all_dry") {
        // already '.'
    } else if (type == "all_water") {
        for (int i = 0; i < n; ++i) g[i] = string(m, 'A');
    } else if (type == "checkerboard") {
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                if ((i + j) % 2 == 0) g[i][j] = 'A';
    } else if (type == "two_diag_ponds") {
        // Duas grandes lagoas separadas apenas na diagonal (i + j == n - 1 é seco '.')
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                if (i + j != n - 1) g[i][j] = 'A';
    } else if (type == "snake") {
        for (int i = 0; i < n; ++i) {
            if (i % 2 == 0) g[i] = string(m, 'A');
            else if ((i / 2) % 2 == 0) g[i][m - 1] = 'A';
            else g[i][0] = 'A';
        }
    } else if (type == "snake_vert") {
        for (int j = 0; j < m; ++j) {
            if (j % 2 == 0) {
                for (int i = 0; i < n; ++i) g[i][j] = 'A';
            } else if ((j / 2) % 2 == 0) {
                g[n - 1][j] = 'A';
            } else {
                g[0][j] = 'A';
            }
        }
    } else {
        int pct = opt<int>(4, 50);
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                if (rnd.next(1, 100) <= pct) g[i][j] = 'A';
    }

    cout << n << " " << m << "\n";
    for (int i = 0; i < n; ++i) cout << g[i] << "\n";
    return 0;
}
