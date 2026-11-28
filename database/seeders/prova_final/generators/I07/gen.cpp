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
    if (type == "no_antennas") {
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                g[i][j] = (rnd.next(0, 3) == 0) ? '#' : '.';
    } else if (type == "all_walls") {
        for (int i = 0; i < n; ++i) g[i] = string(m, '#');
    } else if (type == "boxed_in") {
        // Mesas '.' + antenas presentes, mas TODAS cercadas por '#' nas 4 direções -> 0 0
        int placed = 0;
        for (int i = 1; i + 1 < n && placed < 2000; i += 4) {
            for (int j = 1; j + 1 < m && placed < 2000; j += 4) {
                g[i][j] = (char)('1' + rnd.next(0, 8));
                g[i - 1][j] = '#';
                g[i + 1][j] = '#';
                g[i][j - 1] = '#';
                g[i][j + 1] = '#';
                placed++;
            }
        }
    } else if (type == "max_5000") {
        int limit = min(5000, n * m);
        vector<int> pos = rnd.distinct(limit, 0, n * m - 1);
        for (int idx : pos) {
            g[idx / m][idx % m] = '9';
        }
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                if (g[i][j] == '.' && rnd.next(0, 19) == 0) g[i][j] = '#';
    } else if (type == "collinear") {
        // Antenas adjacentes e misturadas no interior (sem '#' entre elas)
        int r_mid = n / 2;
        int c_mid = m / 2;
        int antennas = 0;
        for (int j = 0; j < m && antennas < 2500; ++j) {
            if (j % 4 == 0 || j % 4 == 1) {
                g[r_mid][j] = (j % 4 == 0) ? '9' : '1';
                antennas++;
            }
        }
        for (int i = 0; i < n && antennas < 5000; ++i) {
            if (g[i][c_mid] == '.' && (i % 3 == 0)) {
                g[i][c_mid] = (i % 6 == 0) ? '9' : '2';
                antennas++;
            }
        }
    } else {
        int max_ant = min(5000, max(1, (n * m) / 10));
        int ant_cnt = rnd.next(0, max_ant);
        vector<int> pos = rnd.distinct(ant_cnt, 0, n * m - 1);
        for (int idx : pos) {
            g[idx / m][idx % m] = (char)('1' + rnd.next(0, 8));
        }
        for (int i = 0; i < n; ++i)
            for (int j = 0; j < m; ++j)
                if (g[i][j] == '.' && rnd.next(0, 6) == 0) g[i][j] = '#';
    }

    cout << n << " " << m << "\n";
    for (int i = 0; i < n; ++i) cout << g[i] << "\n";
    return 0;
}
