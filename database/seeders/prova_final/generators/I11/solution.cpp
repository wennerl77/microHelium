#include <iostream>
#include <vector>
#include <string>
#include <queue>
#include <utility>
#include <algorithm>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n, m;
    if (!(cin >> n >> m)) return 0;

    vector<string> grid(n);
    for (int i = 0; i < n; ++i) {
        cin >> grid[i];
    }

    int lagoas = 0;
    int maior = 0;
    const int dr[4] = {-1, 1, 0, 0};
    const int dc[4] = {0, 0, -1, 1};
    queue<pair<int, int>> q;

    for (int i = 0; i < n; ++i) {
        for (int j = 0; j < m; ++j) {
            if (grid[i][j] == 'A') {
                ++lagoas;
                int tam = 0;
                grid[i][j] = '.';
                q.push({i, j});

                while (!q.empty()) {
                    auto [r, c] = q.front();
                    q.pop();
                    ++tam;

                    for (int d = 0; d < 4; ++d) {
                        int nr = r + dr[d];
                        int nc = c + dc[d];
                        if (nr >= 0 && nr < n && nc >= 0 && nc < m && grid[nr][nc] == 'A') {
                            grid[nr][nc] = '.';
                            q.push({nr, nc});
                        }
                    }
                }

                maior = max(maior, tam);
            }
        }
    }

    cout << lagoas << " " << maior << "\n";

    return 0;
}
