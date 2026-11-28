#include <iostream>
#include <string>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    string s, p;
    if (!(cin >> s >> p)) {
        return 0;
    }

    int n = static_cast<int>(s.size());
    int m = static_cast<int>(p.size());
    int j = 0;

    for (int i = 0; i < n; i++) {
        if (s[i] == p[j]) {
            j++;
            if (j == m) {
                cout << "SIM\n" << (i + 1) << "\n";
                return 0;
            }
        }
    }

    cout << "NAO\n" << j << "\n";
    return 0;
}
