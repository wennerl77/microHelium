#include <cstdlib>
#include <iostream>
#include <string>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(nullptr);

    int n;
    string s;
    if (cin >> n >> s) {
        long long x = 0;
        long long y = 0;
        for (int i = 0; i < n; ++i) {
            char cmd = s[i];
            if (cmd == 'C') {
                ++y;
            } else if (cmd == 'B') {
                --y;
            } else if (cmd == 'D') {
                ++x;
            } else if (cmd == 'E') {
                --x;
            }
        }
        long long dist = llabs(x) + llabs(y);
        cout << x << " " << y << "\n" << dist << "\n";
    }

    return 0;
}
