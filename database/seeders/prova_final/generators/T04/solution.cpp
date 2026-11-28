#include <iostream>
#include <string>
#include <vector>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n, q;
    if (!(cin >> n >> q)) {
        return 0;
    }

    vector<vector<int>> a(n, vector<int>(n));
    for (int i = 0; i < n; i++) {
        for (int j = 0; j < n; j++) {
            cin >> a[i][j];
        }
    }

    string s;
    cin >> s;

    // Representa onde uma celula original (r, c) (0-indexada) vai parar:
    // nr = swapped ? c : r;  nc = swapped ? r : c;
    // se flip_r -> nr = n - 1 - nr;
    // se flip_c -> nc = n - 1 - nc;
    bool swapped = false;
    bool flip_r = false;
    bool flip_c = false;

    for (char cmd : s) {
        if (cmd == 'H') {
            flip_c = !flip_c;
        } else if (cmd == 'V') {
            flip_r = !flip_r;
        } else if (cmd == 'D') {
            // (nr, nc) -> (nc, n - 1 - nr)
            bool novo_flip_r = flip_c;
            bool novo_flip_c = !flip_r;
            swapped = !swapped;
            flip_r = novo_flip_r;
            flip_c = novo_flip_c;
        } else if (cmd == 'E') {
            // (nr, nc) -> (n - 1 - nc, nr)
            bool novo_flip_r = !flip_c;
            bool novo_flip_c = flip_r;
            swapped = !swapped;
            flip_r = novo_flip_r;
            flip_c = novo_flip_c;
        }
    }

    vector<vector<int>> res(n, vector<int>(n));
    for (int r = 0; r < n; r++) {
        for (int c = 0; c < n; c++) {
            int nr = swapped ? c : r;
            int nc = swapped ? r : c;
            if (flip_r) {
                nr = n - 1 - nr;
            }
            if (flip_c) {
                nc = n - 1 - nc;
            }
            res[nr][nc] = a[r][c];
        }
    }

    for (int i = 0; i < n; i++) {
        for (int j = 0; j < n; j++) {
            if (j > 0) {
                cout << " ";
            }
            cout << res[i][j];
        }
        cout << "\n";
    }

    return 0;
}
