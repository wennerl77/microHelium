#include <iostream>
#include <vector>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    long long n, k;
    if (cin >> n >> k) {
        long long q = n / k;
        long long s = n % k;

        vector<long long> cnt(k, q);
        for (long long r = 1; r <= s; ++r) {
            cnt[r]++;
        }

        long long pares = cnt[0] * (cnt[0] - 1) / 2;
        for (long long r = 1; r * 2 < k; ++r) {
            pares += cnt[r] * cnt[k - r];
        }
        if (k % 2 == 0) {
            long long meio = k / 2;
            pares += cnt[meio] * (cnt[meio] - 1) / 2;
        }

        cout << pares << "\n";
    }

    return 0;
}
