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

    int distintos = 0;
    int pares = 0;
    int i = 0;
    while (i < n) {
        int j = i + 1;
        while (j < n && a[j] == a[i]) {
            ++j;
        }
        ++distintos;
        pares += (j - i) / 2;
        i = j;
    }

    cout << distintos << " " << pares << "\n";

    return 0;
}
