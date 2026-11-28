import sys


def main():
    dados = sys.stdin.read().split()
    if len(dados) < 4:
        return
    p, q, r, c = map(int, dados[:4])
    total = p * q * r
    if total <= c:
        print("SUPORTA")
        print(c - total)
    else:
        print("ESTOURO")
        print(total - c)


if __name__ == "__main__":
    main()
