#include <iostream>
#include <string>
#include <vector>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n, m;
    if (!(cin >> n >> m)) {
        return 0;
    }

    vector<string> grid(n);
    for (int i = 0; i < n; i++) {
        cin >> grid[i];
    }

    vector<vector<int>> cobertura(n, vector<int>(m, 0));
    const int dr[4] = {-1, 1, 0, 0};
    const int dc[4] = {0, 0, -1, 1};

    for (int r = 0; r < n; r++) {
        for (int c = 0; c < m; c++) {
            if (grid[r][c] >= '1' && grid[r][c] <= '9') {
                int alcance = grid[r][c] - '0';
                for (int dir = 0; dir < 4; dir++) {
                    for (int passo = 1; passo <= alcance; passo++) {
                        int nr = r + dr[dir] * passo;
                        int nc = c + dc[dir] * passo;
                        if (nr < 0 || nr >= n || nc < 0 || nc >= m || grid[nr][nc] == '#') {
                            break;
                        }
                        cobertura[nr][nc]++;
                    }
                }
            }
        }
    }

    int estaveis = 0;
    int interferencia = 0;
    for (int r = 0; r < n; r++) {
        for (int c = 0; c < m; c++) {
            if (grid[r][c] == '.') {
                if (cobertura[r][c] == 1) {
                    estaveis++;
                } else if (cobertura[r][c] >= 2) {
                    interferencia++;
                }
            }
        }
    }

    cout << estaveis << " " << interferencia << "\n";
    return 0;
}
