#include <iostream>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    long long n;
    if (cin >> n) {
        int distintos = 0;
        long long maior_primo = 0;

        for (long long d = 2; d * d <= n; ++d) {
            if (n % d == 0) {
                ++distintos;
                maior_primo = d;
                while (n % d == 0) {
                    n /= d;
                }
            }
        }

        if (n > 1) {
            ++distintos;
            maior_primo = n;
        }

        cout << distintos << "\n" << maior_primo << "\n";
    }

    return 0;
}
