#include "testlib.h"
#include <iostream>
#include <vector>
#include <numeric>
#include <algorithm>

using namespace std;

int main(int argc, char* argv[]) {
    registerGen(argc, argv, 1);
    string type = opt<string>(1);
    int n = opt<int>(2, 10);

    vector<int> a(n);
    if (type == "all_one") {
        for (int i = 0; i < n; ++i) a[i] = 1;
    } else if (type == "all_max") {
        for (int i = 0; i < n; ++i) a[i] = 200000;
    } else if (type == "perm") {
        for (int i = 0; i < n; ++i) a[i] = 1 + (i % 200000);
        shuffle(a.begin(), a.end());
    } else if (type == "hidden_gcd") {
        // Maior sintonia D não está presente no vetor (fd[D] == 0, mult_estritos[D] >= 2)
        int d = opt<int>(3, 66653); // 2*d=133306, 3*d=199959 <= 200000
        a[0] = 2 * d;
        a[1] = 3 * d;
        // Demais elementos pequenos coprimos/primos para nunca bater sintonia >= d
        vector<int> small_primes = {2, 3, 5, 7, 11, 13, 17, 19, 23, 29, 31, 37, 41};
        for (int i = 2; i < n; ++i) a[i] = small_primes[i % small_primes.size()];
        shuffle(a.begin(), a.end());
    } else if (type == "all_primes") {
        vector<bool> is_p(200001, true);
        vector<int> primes;
        for (int i = 2; i <= 200000; ++i) {
            if (is_p[i]) {
                primes.push_back(i);
                for (long long j = 1LL * i * i; j <= 200000; j += i) is_p[j] = false;
            }
        }
        n = min(n, (int)primes.size());
        a.resize(n);
        for (int i = 0; i < n; ++i) a[i] = primes[i];
        shuffle(a.begin(), a.end());
    } else if (type == "top_half") {
        // 100001..200000 -> 0 pares em ressonância!
        n = min(n, 100000);
        a.resize(n);
        for (int i = 0; i < n; ++i) a[i] = 100001 + i;
        shuffle(a.begin(), a.end());
    } else if (type == "highly_composite") {
        int vals[] = {166320, 196560, 184800, 110880, 151200};
        for (int i = 0; i < n; ++i) a[i] = vals[i % 5];
        shuffle(a.begin(), a.end());
    } else if (type == "multiples_of_two") {
        for (int i = 0; i < n; ++i) a[i] = 2 * rnd.next(1, 100000);
    } else {
        for (int i = 0; i < n; ++i) a[i] = rnd.next(1, 200000);
    }

    cout << a.size() << "\n";
    for (size_t i = 0; i < a.size(); ++i) cout << a[i] << (i + 1 == a.size() ? "" : " ");
    cout << "\n";
    return 0;
}
