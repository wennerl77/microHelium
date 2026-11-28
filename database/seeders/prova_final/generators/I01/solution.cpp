#include <iostream>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    long long n, k, e, f;
    if (cin >> n >> k >> e >> f) {
        long long total = n * k;
        long long faltam = (total > e) ? (total - e) : 0;
        long long fornadas = (faltam == 0) ? 0 : (faltam + f - 1) / f;

        cout << faltam << "\n" << fornadas << "\n";
    }

    return 0;
}
