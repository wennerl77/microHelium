#include <iostream>
#include <string>

using namespace std;

bool cracha_autentico(const string& s) {
    if (s.size() != 8) {
        return false;
    }
    for (int i = 0; i < 3; i++) {
        if (s[i] < 'A' || s[i] > 'Z') {
            return false;
        }
    }
    if (s[3] != '-') {
        return false;
    }
    for (int i = 4; i < 8; i++) {
        if (s[i] < '0' || s[i] > '9') {
            return false;
        }
    }
    int soma = (s[4] - '0') + (s[5] - '0') + (s[6] - '0');
    int dv = s[7] - '0';
    return (soma % 10) == dv;
}

int main() {
    ios_base::sync_with_stdio(false);
    cin.tie(NULL);

    int n;
    if (!(cin >> n)) {
        return 0;
    }

    int validos = 0;
    for (int i = 0; i < n; i++) {
        string s;
        cin >> s;
        if (cracha_autentico(s)) {
            validos++;
        }
    }

    cout << validos << "\n";
    return 0;
}
