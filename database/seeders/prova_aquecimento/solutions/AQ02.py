import sys


def main():
    dados = sys.stdin.read().split()
    if len(dados) < 2:
        return
    n = int(dados[0])
    s = dados[1][:n]

    x = 0
    y = 0
    for cmd in s:
        if cmd == "C":
            y += 1
        elif cmd == "B":
            y -= 1
        elif cmd == "D":
            x += 1
        elif cmd == "E":
            x -= 1

    print(f"{x} {y}")
    print(abs(x) + abs(y))


if __name__ == "__main__":
    main()
