#include <iostream>
#include <string>

using namespace std;

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    long long n, m, k;
    if (!(cin >> n >> m >> k)) {
        return 0;
    }

    string f, c;
    cin >> f >> c;

    long long pos = 0; // 0-indexado: quadro 1 -> indice 0
    long long dir = 1; // +1 horario, -1 anti-horario
    long long passo_salto = k % n;

    for (long long idx = 0; idx < m; idx++) {
        char cmd = c[idx];
        if (cmd == 'A') {
            pos = ((pos + dir) % n + n) % n;
        } else if (cmd == 'G') {
            dir = -dir;
        } else if (cmd == 'P') {
            f[pos] = (f[pos] == '0' ? '1' : '0');
        } else if (cmd == 'S') {
            if (f[pos] == '1') {
                pos = ((pos + dir * passo_salto) % n + n) % n;
            }
        } else if (cmd == 'I') {
            if (f[pos] == '0') {
                idx++; // ignora a proxima instrucao
            }
        }
    }

    cout << (pos + 1) << "\n" << f << "\n";
    return 0;
}
