#include <iostream>
#include <vector>
#include <algorithm>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n;
    if (!(cin >> n)) return 0;

    vector<long long> a(n);
    for (int i = 0; i < n; ++i) {
        cin >> a[i];
    }

    sort(a.begin(), a.end());

    long long ans = a[1] - a[0];
    for (int i = 2; i < n; ++i) {
        ans = min(ans, a[i] - a[i - 1]);
    }

    cout << ans << "\n";

    return 0;
}
