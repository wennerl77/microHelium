<?php

namespace App\Services;

use App\Models\Contest;
use Illuminate\Support\Collection;

/**
 * Gera um PDF minimalista (A4) com as credenciais das equipes criadas no agendamento da prova:
 *  - Páginas iniciais: cards individuais (8 por página) para entregar na bancada de cada equipe.
 *  - Última(s) página(s): tabela consolidada de conferência para a organização.
 */
class ExamCredentialsPdfBuilder extends SimplePdfBuilder
{
    /**
     * @param  list<array{school?: ?string, team: string, leader?: ?string, username: string, password?: ?string, path?: ?string, members?: ?string}>  $credentials
     */
    public function build(Contest $contest, array $credentials): string
    {
        $entries = (new Collection($credentials))->map(function (array $row): array {
            $membersRaw = trim((string) ($row['members'] ?? ''));
            $membersList = $membersRaw !== ''
                ? array_values(array_filter(array_map('trim', explode(',', $membersRaw))))
                : [];

            return [
                'school' => trim((string) ($row['school'] ?? '')),
                'team' => trim((string) ($row['team'] ?? '')),
                'leader' => trim((string) ($row['leader'] ?? '')),
                'username' => trim((string) ($row['username'] ?? '')),
                'password' => trim((string) ($row['password'] ?? ($row['path'] ?? ''))),
                'members' => $membersList,
            ];
        })->values();

        $pages = [];

        if ($entries->isNotEmpty()) {
            foreach ($entries->chunk(8) as $chunk) {
                $pages[] = $this->renderCardsPage($contest, $chunk->values());
            }
        }

        foreach ($entries->chunk(28) as $chunk) {
            $pages[] = $this->renderTablePage($contest, $chunk->values(), $entries->count());
        }

        if ($pages === []) {
            $pages[] = $this->renderTablePage($contest, new Collection, 0);
        }

        return $this->compilePdf($pages);
    }

    /**
     * @param  Collection<int, array{school: string, team: string, leader: string, username: string, password: string, members: list<string>}>  $cards
     */
    private function renderCardsPage(Contest $contest, Collection $cards): string
    {
        $ops = [];
        $gapX = 14.0;
        $gapY = 14.0;
        $usableW = self::PAGE_WIDTH - 2 * self::MARGIN;
        $usableH = self::PAGE_HEIGHT - 2 * self::MARGIN;
        $cardW = ($usableW - $gapX) / 2.0;
        $cardH = ($usableH - 3 * $gapY) / 4.0;

        foreach ($cards as $index => $entry) {
            $col = $index % 2;
            $row = intdiv($index, 2);

            $x = self::MARGIN + $col * ($cardW + $gapX);
            $topY = self::PAGE_HEIGHT - self::MARGIN - $row * ($cardH + $gapY);
            $y = $topY - $cardH;

            // Borda minimalista pontilhada para recorte
            $ops[] = 'q';
            $ops[] = '0.796 0.835 0.882 RG 0.75 w [3 3] 0 d';
            $ops[] = sprintf('%.2F %.2F %.2F %.2F re S', $x, $y, $cardW, $cardH);
            $ops[] = 'Q';

            // Faixa superior
            $ops[] = '0.035 0.106 0.290 rg';
            $ops[] = sprintf('%.2F %.2F %.2F 4.00 re f', $x, $topY - 4.0, $cardW);

            $pad = 12.0;
            $innerW = $cardW - 2 * $pad;

            // Escola (discreto no topo)
            if ($entry['school'] !== '') {
                $ops[] = $this->drawText(
                    $x + $pad,
                    $topY - 19.0,
                    $this->truncateToWidth($entry['school'], $innerW, 8.0, false),
                    'F1',
                    8.0,
                    [0.392, 0.455, 0.545]
                );
            }

            // Nome da equipe
            $teamLines = $this->wrapText($entry['team'], $innerW, 13.0, true, 2);
            $cursorY = $topY - 36.0;
            foreach ($teamLines as $line) {
                $ops[] = $this->drawText($x + $pad, $cursorY, $line, 'F2', 13.0, [0.059, 0.090, 0.165]);
                $cursorY -= 16.0;
            }

            // Caixa minimalista de Login e Senha
            $boxTop = $cursorY - 2.0;
            $boxH = 42.0;
            $ops[] = '0.949 0.969 0.980 rg';
            $ops[] = sprintf('%.2F %.2F %.2F %.2F re f', $x + $pad, $boxTop - $boxH, $innerW, $boxH);
            $ops[] = 'q 0.847 0.878 0.910 RG 0.6 w';
            $ops[] = sprintf('%.2F %.2F %.2F %.2F re S Q', $x + $pad, $boxTop - $boxH, $innerW, $boxH);

            $ops[] = $this->drawText($x + $pad + 8.0, $boxTop - 16.0, 'LOGIN:', 'F2', 9.0, [0.278, 0.333, 0.412]);
            $ops[] = $this->drawText($x + $pad + 52.0, $boxTop - 16.0, $this->truncateToWidth($entry['username'], $innerW - 60.0, 11.0, true), 'F3', 11.0, [0.035, 0.106, 0.290]);

            $ops[] = $this->drawText($x + $pad + 8.0, $boxTop - 33.0, 'SENHA:', 'F2', 9.0, [0.278, 0.333, 0.412]);
            $ops[] = $this->drawText($x + $pad + 52.0, $boxTop - 33.0, $this->truncateToWidth($entry['password'], $innerW - 60.0, 11.0, true), 'F3', 11.0, [0.055, 0.455, 0.357]);

            // Integrantes em lista
            $memberY = $boxTop - $boxH - 13.0;
            if ($entry['members'] !== []) {
                foreach (array_slice($entry['members'], 0, 4) as $memberName) {
                    if ($memberY < $y + 10.0) {
                        break;
                    }
                    $ops[] = $this->drawText(
                        $x + $pad,
                        $memberY,
                        $this->truncateToWidth('• '.$memberName, $innerW, 8.5, false),
                        'F1',
                        8.5,
                        [0.278, 0.333, 0.412]
                    );
                    $memberY -= 11.5;
                }
            }

            // Nome da prova discreto no rodapé (sem data)
            $ops[] = $this->drawText(
                $x + $pad,
                $y + 8.0,
                $this->truncateToWidth($contest->name, $innerW, 7.5, false),
                'F1',
                7.5,
                [0.451, 0.514, 0.600]
            );
        }

        return implode("\n", $ops);
    }

    /**
     * @param  Collection<int, array{school: string, team: string, leader: string, username: string, password: string, members: list<string>}>  $rows
     */
    private function renderTablePage(Contest $contest, Collection $rows, int $totalCount): string
    {
        $ops = [];
        $usableW = self::PAGE_WIDTH - 2 * self::MARGIN;
        $topY = self::PAGE_HEIGHT - self::MARGIN;

        $ops[] = $this->drawText(self::MARGIN, $topY - 18.0, 'Credenciais de Acesso — Equipes', 'F2', 16.0, [0.035, 0.106, 0.290]);
        $ops[] = $this->drawText(
            self::MARGIN,
            $topY - 36.0,
            $this->truncateToWidth("{$contest->name}  ·  {$totalCount} equipe(s)", $usableW, 10.0, false),
            'F1',
            10.0,
            [0.278, 0.333, 0.412]
        );

        $ops[] = 'q 0.035 0.106 0.290 RG 1.2 w';
        $ops[] = sprintf('%.2F %.2F m %.2F %.2F l S Q', self::MARGIN, $topY - 46.0, self::PAGE_WIDTH - self::MARGIN, $topY - 46.0);

        if ($rows->isEmpty()) {
            $ops[] = $this->drawText(self::MARGIN, $topY - 80.0, 'Nenhuma credencial informada.', 'F1', 12.0, [0.278, 0.333, 0.412]);

            return implode("\n", $ops);
        }

        $tableTopY = $topY - 62.0;
        $headerH = 24.0;
        $rowH = 22.0;

        $ops[] = '0.035 0.106 0.290 rg';
        $ops[] = sprintf('%.2F %.2F %.2F %.2F re f', self::MARGIN, $tableTopY - $headerH, $usableW, $headerH);

        $colSchool = self::MARGIN + 6.0;
        $colTeam = self::MARGIN + $usableW * 0.25;
        $colUser = self::MARGIN + $usableW * 0.56;
        $colPass = self::MARGIN + $usableW * 0.78;
        $headerTextY = $tableTopY - 16.0;

        $ops[] = $this->drawText($colSchool, $headerTextY, 'ESCOLA', 'F2', 9.0, [1.0, 1.0, 1.0]);
        $ops[] = $this->drawText($colTeam, $headerTextY, 'EQUIPE', 'F2', 9.0, [1.0, 1.0, 1.0]);
        $ops[] = $this->drawText($colUser, $headerTextY, 'LOGIN', 'F2', 9.0, [1.0, 1.0, 1.0]);
        $ops[] = $this->drawText($colPass, $headerTextY, 'SENHA', 'F2', 9.0, [1.0, 1.0, 1.0]);

        $cursorTop = $tableTopY - $headerH;
        foreach ($rows as $idx => $entry) {
            $rowBottom = $cursorTop - $rowH;

            if ($idx % 2 === 1) {
                $ops[] = '0.949 0.969 0.980 rg';
                $ops[] = sprintf('%.2F %.2F %.2F %.2F re f', self::MARGIN, $rowBottom, $usableW, $rowH);
            }

            $ops[] = 'q 0.847 0.878 0.910 RG 0.4 w';
            $ops[] = sprintf('%.2F %.2F m %.2F %.2F l S Q', self::MARGIN, $rowBottom, self::PAGE_WIDTH - self::MARGIN, $rowBottom);

            $textY = $rowBottom + 7.5;
            $ops[] = $this->drawText($colSchool, $textY, $this->truncateToWidth($entry['school'], $usableW * 0.22, 8.5, false), 'F1', 8.5, [0.278, 0.333, 0.412]);
            $ops[] = $this->drawText($colTeam, $textY, $this->truncateToWidth($entry['team'], $usableW * 0.29, 9.5, true), 'F2', 9.5, [0.059, 0.090, 0.165]);
            $ops[] = $this->drawText($colUser, $textY, $this->truncateToWidth($entry['username'], $usableW * 0.20, 9.5, true), 'F3', 9.5, [0.035, 0.106, 0.290]);
            $ops[] = $this->drawText($colPass, $textY, $this->truncateToWidth($entry['password'], $usableW * 0.20, 9.5, true), 'F3', 9.5, [0.055, 0.455, 0.357]);

            $cursorTop = $rowBottom;
        }

        return implode("\n", $ops);
    }
}
