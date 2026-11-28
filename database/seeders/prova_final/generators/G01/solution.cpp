#include <iostream>
#include <vector>
#include <algorithm>
#include <numeric>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n, k;
    if (!(cin >> n >> k)) return 0;

    vector<long long> a(n);
    long long lo = 0, hi = 0;
    for (int i = 0; i < n; ++i) {
        cin >> a[i];
        lo = max(lo, a[i]);
        hi += a[i];
    }

    auto cabe = [&](long long cap) -> bool {
        int volumes = 1;
        long long atual = 0;
        for (int i = 0; i < n; ++i) {
            if (atual + a[i] <= cap) {
                atual += a[i];
            } else {
                ++volumes;
                atual = a[i];
                if (volumes > k) return false;
            }
        }
        return true;
    };

    while (lo < hi) {
        long long mid = lo + (hi - lo) / 2;
        if (cabe(mid)) {
            hi = mid;
        } else {
            lo = mid + 1;
        }
    }

    cout << lo << "\n";

    return 0;
}
