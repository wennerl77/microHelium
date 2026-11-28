#include <iostream>
#include <string>
#include <vector>
#include <algorithm>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    string s;
    if (!(cin >> s)) return 0;

    int n = static_cast<int>(s.size());
    if (n < 3) {
        cout << "NAO\n";
        return 0;
    }

    vector<int> pi(n, 0);
    for (int i = 1; i < n; ++i) {
        int j = pi[i - 1];
        while (j > 0 && s[i] != s[j]) {
            j = pi[j - 1];
        }
        if (s[i] == s[j]) {
            ++j;
        }
        pi[i] = j;
    }

    int max_internal = 0;
    for (int i = 1; i < n - 1; ++i) {
        max_internal = max(max_internal, pi[i]);
    }

    int len = pi[n - 1];
    while (len > max_internal) {
        len = pi[len - 1];
    }

    if (len == 0) {
        cout << "NAO\n";
    } else {
        cout << s.substr(0, len) << "\n";
    }

    return 0;
}
