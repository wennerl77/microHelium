#include <iostream>
#include <vector>

using namespace std;

struct Fenwick {
    int n;
    vector<long long> bit;

    Fenwick(int n) : n(n), bit(n + 1, 0) {}

    void add(int idx, long long val) {
        for (; idx <= n; idx += idx & -idx) {
            bit[idx] += val;
        }
    }

    long long query(int idx) const {
        long long s = 0;
        for (; idx > 0; idx -= idx & -idx) {
            s += bit[idx];
        }
        return s;
    }

    long long range_query(int l, int r) const {
        return query(r) - query(l - 1);
    }
};

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n, q;
    if (!(cin >> n >> q)) return 0;

    Fenwick fw(n);
    for (int i = 1; i <= n; ++i) {
        long long x;
        cin >> x;
        fw.add(i, x);
    }

    while (q--) {
        int tipo;
        cin >> tipo;
        if (tipo == 1) {
            int p;
            long long x;
            cin >> p >> x;
            fw.add(p, x);
        } else {
            int l, r;
            cin >> l >> r;
            cout << fw.range_query(l, r) << "\n";
        }
    }

    return 0;
}
