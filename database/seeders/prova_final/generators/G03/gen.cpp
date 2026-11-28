#include "testlib.h"
#include <iostream>
#include <vector>
#include <tuple>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);
    int m = opt<int>(3, 15);

    vector<tuple<int, int, long long>> edges;
    if (type == "empty") {
        m = 0;
    } else if (type == "disconnected") {
        // Isola o vértice N (ou particiona em [1..N-1] e {N}) garantindo M > 0 quando N >= 3
        if (n >= 3) {
            int split = max(2, n / 2);
            for (int i = 0; i < m; ++i) {
                if (rnd.next(0, 1) == 0 || n - split < 2) {
                    int u = rnd.next(1, split);
                    int v = rnd.next(1, split);
                    while (u == v) v = rnd.next(1, split);
                    edges.push_back({u, v, rnd.next(1LL, 1000000000LL)});
                } else {
                    int u = rnd.next(split + 1, n);
                    int v = rnd.next(split + 1, n);
                    while (u == v) v = rnd.next(split + 1, n);
                    edges.push_back({u, v, rnd.next(1LL, 1000000000LL)});
                }
            }
        }
    } else if (type == "greedy_trap") {
        // Caminho sem cupom: cadeia 1 -> 2 -> ... -> mid (pesos 1000) -> N (cupom reduz só 500)
        // Caminho ótimo com cupom: 1 -> hub peso 1 -> N peso ~chain_total + 101 (com cupom cai pela metade!)
        if (n < 4) {
            for (int i = 1; i < n; ++i) edges.push_back({i, i + 1, 1000LL});
            if (n == 3) {
                edges.push_back({1, 3, 2101LL});
                edges.push_back({1, 3, 2102LL});
            }
        } else {
            int mid = max(2, min(n - 2, n / 2));
            long long w_chain = 1000LL;
            for (int i = 1; i < mid; ++i) {
                edges.push_back({i, i + 1, w_chain});
            }
            edges.push_back({mid, n, w_chain});
            long long chain_total = w_chain * mid;
            long long big_edge = chain_total + 101LL;
            int hub = mid + 1;
            if (hub < n) {
                edges.push_back({1, hub, 1LL});
                edges.push_back({hub, n, big_edge});
            }
            // Adiciona ruído entre nós isolados do atalho sem violar u != v
            if (hub + 2 <= n - 1) {
                while ((int)edges.size() < m) {
                    int u = rnd.next(hub + 1, n - 1);
                    int v = rnd.next(hub + 1, n - 1);
                    while (u == v) v = rnd.next(hub + 1, n - 1);
                    edges.push_back({u, v, rnd.next(1000000LL, 1000000000LL)});
                }
            }
        }
    } else if (type == "line_max") {
        m = min(m, n - 1);
        for (int i = 1; i <= m; ++i) {
            edges.push_back({i, i + 1, 1000000000LL});
        }
    } else if (type == "multi_edges") {
        // Caminho longo 1->2->...->N com múltiplas arestas paralelas em nós intermediários
        for (int i = 1; i < n && (int)edges.size() < m; ++i) {
            long long w1 = rnd.next(500000LL, 1000000000LL);
            edges.push_back({i, i + 1, w1});
            if ((int)edges.size() < m) {
                edges.push_back({i, i + 1, rnd.next(1LL, w1)});
            }
        }
        while ((int)edges.size() < m) {
            int u = rnd.next(1, n - 1);
            int v = u + 1; // arestas paralelas ao longo do caminho
            edges.push_back({u, v, rnd.next(1LL, 1000000000LL)});
        }
    } else {
        for (int i = 2; i <= n && (int)edges.size() < m; ++i) {
            int p = rnd.next(1, i - 1);
            edges.push_back({p, i, rnd.next(1LL, 1000000000LL)});
        }
        while ((int)edges.size() < m) {
            int u = rnd.next(1, n);
            int v = rnd.next(1, n);
            while (u == v) v = rnd.next(1, n);
            edges.push_back({u, v, rnd.next(1LL, 1000000000LL)});
        }
    }

    cout << n << " " << edges.size() << "\n";
    for (auto& [u, v, w] : edges) {
        cout << u << " " << v << " " << w << "\n";
    }
    return 0;
}
