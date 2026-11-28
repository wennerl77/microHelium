import sys


def main():
    dados = sys.stdin.read().split()
    if len(dados) < 2:
        return
    n = int(dados[0])
    m = int(dados[1])
    tempos = sorted(int(x) for x in dados[2 : 2 + n])

    count = 0
    total_time = 0
    for tempo in tempos:
        if total_time + tempo <= m:
            total_time += tempo
            count += 1
        else:
            break

    print(f"{count} {total_time}")


if __name__ == "__main__":
    main()
