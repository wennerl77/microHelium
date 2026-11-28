#include <iostream>
#include <vector>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n;
    if (!(cin >> n)) return 0;

    vector<long long> st;
    st.reserve(n);

    for (int i = 0; i < n; ++i) {
        long long x;
        cin >> x;
        st.push_back(x);
        while (st.size() >= 2 && st.back() == st[st.size() - 2]) {
            st.pop_back();
            st.back()++;
        }
    }

    cout << st.size() << "\n";
    for (size_t i = 0; i < st.size(); ++i) {
        if (i > 0) cout << " ";
        cout << st[i];
    }
    cout << "\n";

    return 0;
}
