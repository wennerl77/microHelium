#include <iostream>
#include <vector>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n;
    if (cin >> n) {
        int max_val = 0;
        vector<int> a(n);
        for (int i = 0; i < n; ++i) {
            cin >> a[i];
            if (a[i] > max_val) {
                max_val = a[i];
            }
        }

        vector<long long> freq(max_val + 1, 0);
        for (int x : a) {
            freq[x]++;
        }

        long long pares_harmonia = 0;
        int maior_sintonia = 1;

        for (int d = 1; d <= max_val; ++d) {
            long long mult_estritos = 0;
            for (int m = 2 * d; m <= max_val; m += d) {
                mult_estritos += freq[m];
            }
            long long fd = freq[d];
            if (fd > 0) {
                pares_harmonia += fd * (fd - 1) / 2 + fd * mult_estritos;
            }
            if (fd + mult_estritos >= 2) {
                maior_sintonia = d;
            }
        }

        cout << pares_harmonia << "\n" << maior_sintonia << "\n";
    }

    return 0;
}
