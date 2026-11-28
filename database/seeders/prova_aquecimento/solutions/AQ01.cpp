#include <iostream>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(nullptr);

    long long p, q, r, c;
    if (cin >> p >> q >> r >> c) {
        long long total = p * q * r;
        if (total <= c) {
            cout << "SUPORTA\n" << (c - total) << "\n";
        } else {
            cout << "ESTOURO\n" << (total - c) << "\n";
        }
    }

    return 0;
}
