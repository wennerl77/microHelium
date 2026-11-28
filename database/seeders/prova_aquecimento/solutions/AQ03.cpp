#include <algorithm>
#include <iostream>
#include <vector>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(nullptr);

    int n;
    long long m;
    if (!(cin >> n >> m)) {
        return 0;
    }

    vector<long long> t(n);
    for (int i = 0; i < n; ++i) {
        cin >> t[i];
    }

    sort(t.begin(), t.end());

    int count = 0;
    long long total_time = 0;
    for (int i = 0; i < n; ++i) {
        if (total_time + t[i] <= m) {
            total_time += t[i];
            ++count;
        } else {
            break;
        }
    }

    cout << count << " " << total_time << "\n";

    return 0;
}
