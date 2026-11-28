#include <iostream>
#include <vector>
#include <algorithm>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n, k, d;
    if (!(cin >> n >> k >> d)) return 0;

    const long long NEG_INF = -4000000000000000000LL;

    vector<long long> dp0(k + 1, NEG_INF);
    vector<long long> dp1(k + 1, NEG_INF);
    dp0[0] = 0;

    for (int i = 0; i < n; ++i) {
        long long a, b, c;
        cin >> a >> b >> c;

        vector<long long> ndp0(k + 1, NEG_INF);
        vector<long long> ndp1(k + 1, NEG_INF);

        for (int f = 0; f <= k; ++f) {
            long long best_any = max(dp0[f], dp1[f]);
            if (best_any > NEG_INF / 2) {
                int nf_rest = max(0, f - d);
                ndp0[nf_rest] = max(ndp0[nf_rest], best_any + c);

                if (f + 1 <= k) {
                    ndp0[f + 1] = max(ndp0[f + 1], best_any + a);
                }
            }

            if (dp0[f] > NEG_INF / 2 && f + 2 <= k) {
                ndp1[f + 2] = max(ndp1[f + 2], dp0[f] + b);
            }
        }

        dp0.swap(ndp0);
        dp1.swap(ndp1);
    }

    long long ans = NEG_INF;
    for (int f = 0; f <= k; ++f) {
        ans = max(ans, max(dp0[f], dp1[f]));
    }

    cout << ans << "\n";

    return 0;
}
