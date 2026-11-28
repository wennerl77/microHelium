#include "testlib.h"
#include <iostream>
#include <string>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);

    cout << n << "\n";
    for (int i = 0; i < n; ++i) {
        int x = 1, y = 1;
        if (type == "all_draw") {
            x = y = rnd.next(1, 1000);
        } else if (type == "a_sweep") {
            x = rnd.next(500, 1000);
            y = rnd.next(1, 499);
        } else if (type == "b_sweep") {
            x = rnd.next(1, 499);
            y = rnd.next(500, 1000);
        } else if (type == "long_streak_draw") {
            // 5 vitórias A, 1 empate (zera seq=5), 4 vitórias B, 1 empate (zera seq=4), 2 vitórias A, 1 empate (zera seq=2), 1 vitória B
            int phase = i % 14;
            if (phase < 5) { x = 10; y = 1; }
            else if (phase == 5) { x = 7; y = 7; }
            else if (phase < 10) { x = 1; y = 10; }
            else if (phase == 10) { x = 8; y = 8; }
            else if (phase < 13) { x = 9; y = 2; }
            else { x = 3; y = 3; }
        } else if (type == "streak_break") {
            int phase = i % 9;
            if (phase < 5) { x = 10; y = 1; }
            else { x = 1; y = 10; }
        } else {
            x = rnd.next(1, 1000);
            y = rnd.next(1, 1000);
        }
        cout << x << " " << y << "\n";
    }
    return 0;
}
