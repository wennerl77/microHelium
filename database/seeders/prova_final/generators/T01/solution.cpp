#include <iostream>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n;
    if (!(cin >> n)) {
        return 0;
    }

    int pts_a = 0, pts_b = 0;
    int seq_a = 0, seq_b = 0;

    for (int i = 0; i < n; i++) {
        int x, y;
        cin >> x >> y;

        if (x > y) {
            pts_a += 1;
            if (seq_b >= 3) {
                pts_a += 2;
            }
            seq_a++;
            seq_b = 0;
            if (seq_a >= 3) {
                pts_a += 1;
            }
        } else if (y > x) {
            pts_b += 1;
            if (seq_a >= 3) {
                pts_b += 2;
            }
            seq_b++;
            seq_a = 0;
            if (seq_b >= 3) {
                pts_b += 1;
            }
        } else {
            seq_a = 0;
            seq_b = 0;
        }
    }

    cout << pts_a << " " << pts_b << "\n";
    if (pts_a > pts_b) {
        cout << "A\n";
    } else if (pts_b > pts_a) {
        cout << "B\n";
    } else {
        cout << "EMPATE\n";
    }

    return 0;
}
