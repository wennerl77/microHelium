#include <iostream>
#include <numeric>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    long long a, b, t;
    if (cin >> a >> b >> t) {
        long long g = std::gcd(a, b);
        long long mmc = (a / g) * b;

        long long ambos = t / mmc;
        long long pelo_menos_um = (t / a) + (t / b) - ambos;

        cout << ambos << "\n" << pelo_menos_um << "\n";
    }

    return 0;
}
