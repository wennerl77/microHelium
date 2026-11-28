#include <iostream>

using namespace std;

bool data_valida(int dia, int mes) {
    static const int dias_mes[13] = {
        0, 31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31
    };
    if (mes < 1 || mes > 12) {
        return false;
    }
    return dia >= 1 && dia <= dias_mes[mes];
}

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int a, b;
    if (!(cin >> a >> b)) {
        return 0;
    }

    bool ok_br = data_valida(a, b);
    bool ok_eua = data_valida(b, a);

    if (ok_br && ok_eua) {
        cout << "AMBIGUA\n";
    } else if (ok_br) {
        cout << "BR\n";
    } else if (ok_eua) {
        cout << "EUA\n";
    } else {
        cout << "INVALIDA\n";
    }

    return 0;
}
