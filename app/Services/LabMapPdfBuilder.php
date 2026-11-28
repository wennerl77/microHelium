<?php

namespace App\Services;

use App\Models\Contest;
use App\Models\ExamParticipation;
use App\Models\LabAssignment;
use App\Models\Site;
use Illuminate\Support\Collection;

/**
 * Gera um PDF vetorial minimalista (A4) do mapeamento de Labs/PCs para um Site:
 *  - Páginas iniciais: cards minimalistas (8 por página) para recortar e colar nos PCs.
 *  - Última página única: tabela resumo (Equipe, Lab, PC) legível de longe.
 */
class LabMapPdfBuilder extends SimplePdfBuilder
{
    /**
     * @return string Binário PDF 1.4 válido
     */
    public function buildForSite(Site $site): string
    {
        $contest = $site->contest()->withTrashed()->first();
        $entries = $this->loadEntries($site, $contest);

        $pages = [];

        // 1) Páginas de cards minimalistas (2 colunas x 4 linhas = 8 cards/página)
        if ($entries->isNotEmpty()) {
            foreach ($entries->chunk(8) as $chunk) {
                $pages[] = $this->renderCardsPage($chunk->values());
            }
        }

        // 2) Última página única: tabela geral para visualização à distância
        $pages[] = $this->renderSummaryTablePage($entries, $contest, $site);

        return $this->compilePdf($pages);
    }

    /**
     * @return Collection<int, array{team_name: string, lab_number: int, lab_name: string, pc_number: ?int, pc_label: string, members: list<string>}>
     */
    private function loadEntries(Site $site, ?Contest $contest): Collection
    {
        $assignments = LabAssignment::query()
            ->where('site_id', $site->id)
            ->with(['lab:id,lab_number,name', 'user:user_id,fullname,username'])
            ->get()
            ->sortBy([
                fn (LabAssignment $a, LabAssignment $b) => ($a->lab?->lab_number ?? 99) <=> ($b->lab?->lab_number ?? 99),
                fn (LabAssignment $a, LabAssignment $b) => ($a->pc_number === null ? 1 : 0) <=> ($b->pc_number === null ? 1 : 0),
                fn (LabAssignment $a, LabAssignment $b) => ($a->pc_number ?? PHP_INT_MAX) <=> ($b->pc_number ?? PHP_INT_MAX),
                fn (LabAssignment $a, LabAssignment $b) => strcmp((string) ($a->user?->fullname ?? ''), (string) ($b->user?->fullname ?? '')),
            ])
            ->values();

        /** @var array<int, list<string>> $membersByUserId */
        $membersByUserId = [];
        if ($contest && $assignments->isNotEmpty()) {
            $participations = ExamParticipation::query()
                ->where('contest_id', $contest->id)
                ->whereIn('user_id', $assignments->pluck('user_id')->all())
                ->with('schoolTeam.members:id,school_team_id,name')
                ->get();

            foreach ($participations as $participation) {
                /** @var list<string> $names */
                $names = $participation->schoolTeam
                    ? $participation->schoolTeam->members->pluck('name')->map(fn ($n) => (string) $n)->values()->all()
                    : [];
                $membersByUserId[(int) $participation->user_id] = $names;
            }
        }

        /** @var Collection<int, array{team_name: string, lab_number: int, lab_name: string, pc_number: ?int, pc_label: string, members: list<string>}> $entries */
        $entries = $assignments->map(function (LabAssignment $row) use ($membersByUserId): array {
            $pcNumber = $row->pc_number !== null ? (int) $row->pc_number : null;
            $fullname = (string) ($row->user?->fullname ?: $row->user?->username ?: "Equipe #{$row->user_id}");
            $pcLabel = $pcNumber !== null
                ? 'PC '.str_pad((string) $pcNumber, 2, '0', STR_PAD_LEFT)
                : 'Sem PC';

            return [
                'team_name' => $fullname,
                'lab_number' => (int) ($row->lab?->lab_number ?? 0),
                'lab_name' => (string) ($row->lab?->name ?? ''),
                'pc_number' => $pcNumber,
                'pc_label' => $pcLabel,
                'members' => $membersByUserId[(int) $row->user_id] ?? [],
            ];
        })->values();

        return $entries;
    }

    /**
     * @param  Collection<int, array{team_name: string, lab_number: int, lab_name: string, pc_number: ?int, pc_label: string, members: list<string>}>  $cards
     */
    private function renderCardsPage(Collection $cards): string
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

            // Faixa superior discreta
            $ops[] = '0.035 0.106 0.290 rg';
            $ops[] = sprintf('%.2F %.2F %.2F 4.00 re f', $x, $topY - 4.0, $cardW);

            $pad = 14.0;
            $innerW = $cardW - 2 * $pad;

            // Topo: LAB N à esquerda, PC XX em destaque à direita
            $labText = "LAB {$entry['lab_number']}";
            $ops[] = $this->drawText($x + $pad, $topY - 26.0, $labText, 'F2', 13.0, [0.035, 0.106, 0.290]);

            $pcText = $entry['pc_number'] !== null
                ? 'PC '.str_pad((string) $entry['pc_number'], 2, '0', STR_PAD_LEFT)
                : 'SEM PC';
            $pcFontSize = 21.0;
            $pcWidth = $this->estimateWidth($pcText, $pcFontSize, true);
            $ops[] = $this->drawText(
                max($x + $pad + 70.0, $x + $cardW - $pad - $pcWidth),
                $topY - 29.0,
                $pcText,
                'F2',
                $pcFontSize,
                [0.027, 0.082, 0.165]
            );

            // Linha divisória fina
            $ops[] = 'q 0.886 0.910 0.941 RG 0.6 w';
            $ops[] = sprintf('%.2F %.2F m %.2F %.2F l S Q', $x + $pad, $topY - 39.0, $x + $cardW - $pad, $topY - 39.0);

            // Nome da equipe em destaque (até 2 linhas)
            $teamLines = $this->wrapText($entry['team_name'], $innerW, 14.0, true, 2);
            $cursorY = $topY - 60.0;
            foreach ($teamLines as $line) {
                $ops[] = $this->drawText($x + $pad, $cursorY, $line, 'F2', 14.0, [0.059, 0.090, 0.165]);
                $cursorY -= 17.5;
            }

            // Membros da equipe em lista vertical (1 por linha)
            if ($entry['members'] !== []) {
                $cursorY -= 4.0;
                $maxMembers = 5;
                $membersToShow = array_slice($entry['members'], 0, $maxMembers);
                $remaining = count($entry['members']) - count($membersToShow);

                foreach ($membersToShow as $idx => $memberName) {
                    if ($cursorY < $y + 14.0) {
                        break;
                    }
                    $text = '• '.$memberName;
                    if ($remaining > 0 && $idx === count($membersToShow) - 1) {
                        $text .= " (+{$remaining})";
                    }
                    $ops[] = $this->drawText(
                        $x + $pad,
                        $cursorY,
                        $this->truncateToWidth($text, $innerW, 9.5, false),
                        'F1',
                        9.5,
                        [0.278, 0.333, 0.412]
                    );
                    $cursorY -= 13.5;
                }
            }
        }

        return implode("\n", $ops);
    }

    /**
     * Última página única: tabela geral minimalista legível de longe (Equipe, Lab, PC).
     *
     * @param  Collection<int, array{team_name: string, lab_number: int, lab_name: string, pc_number: ?int, pc_label: string, members: list<string>}>  $entries
     */
    private function renderSummaryTablePage(Collection $entries, ?Contest $contest, Site $site): string
    {
        $ops = [];
        $usableW = self::PAGE_WIDTH - 2 * self::MARGIN;
        $topY = self::PAGE_HEIGHT - self::MARGIN;

        $title = 'Mapeamento de Equipes — Labs 1 a 3';
        $subtitle = ($contest ? "{$contest->name}  ·  " : '')."{$site->name}  ·  {$entries->count()} equipe(s)";

        $ops[] = $this->drawText(self::MARGIN, $topY - 18.0, $title, 'F2', 17.0, [0.035, 0.106, 0.290]);
        $ops[] = $this->drawText(self::MARGIN, $topY - 36.0, $this->truncateToWidth($subtitle, $usableW, 10.0, false), 'F1', 10.0, [0.278, 0.333, 0.412]);

        $ops[] = 'q 0.035 0.106 0.290 RG 1.2 w';
        $ops[] = sprintf('%.2F %.2F m %.2F %.2F l S Q', self::MARGIN, $topY - 46.0, self::PAGE_WIDTH - self::MARGIN, $topY - 46.0);

        if ($entries->isEmpty()) {
            $ops[] = $this->drawText(self::MARGIN, $topY - 80.0, 'Nenhuma equipe alocada neste site até o momento.', 'F1', 12.0, [0.278, 0.333, 0.412]);

            return implode("\n", $ops);
        }

        $tableTopY = $topY - 62.0;
        $bottomY = self::MARGIN + 16.0;
        $availH = $tableTopY - $bottomY;

        $count = $entries->count();
        $twoColumns = $count > 28;

        if (! $twoColumns) {
            $headerH = 26.0;
            $rowH = min(28.0, max(16.0, ($availH - $headerH) / max(1, $count)));
            $fontSize = $rowH >= 22.0 ? 12.0 : ($rowH >= 18.5 ? 11.0 : 9.5);

            $ops[] = $this->renderTableBlock(
                $entries->values(),
                self::MARGIN,
                $tableTopY,
                $usableW,
                $headerH,
                $rowH,
                $fontSize
            );
        } else {
            $colGap = 16.0;
            $colW = ($usableW - $colGap) / 2.0;
            $perCol = (int) ceil($count / 2);
            $headerH = 21.0;
            $rowH = min(21.0, max(11.0, ($availH - $headerH) / max(1, $perCol)));
            $fontSize = $rowH >= 18.0 ? 9.5 : ($rowH >= 14.0 ? 8.5 : 7.5);

            $leftRows = $entries->slice(0, $perCol)->values();
            $rightRows = $entries->slice($perCol)->values();

            $ops[] = $this->renderTableBlock($leftRows, self::MARGIN, $tableTopY, $colW, $headerH, $rowH, $fontSize);
            if ($rightRows->isNotEmpty()) {
                $ops[] = $this->renderTableBlock($rightRows, self::MARGIN + $colW + $colGap, $tableTopY, $colW, $headerH, $rowH, $fontSize);
            }
        }

        return implode("\n", $ops);
    }

    /**
     * @param  Collection<int, array{team_name: string, lab_number: int, lab_name: string, pc_number: ?int, pc_label: string, members: list<string>}>  $rows
     */
    private function renderTableBlock(
        Collection $rows,
        float $x,
        float $topY,
        float $width,
        float $headerH,
        float $rowH,
        float $fontSize
    ): string {
        $ops = [];

        // Cabeçalho da tabela (somente Equipe, Lab e PC)
        $ops[] = '0.035 0.106 0.290 rg';
        $ops[] = sprintf('%.2F %.2F %.2F %.2F re f', $x, $topY - $headerH, $width, $headerH);

        $headerFont = max(8.0, $fontSize - 0.5);
        $headerTextY = $topY - $headerH + ($headerH - $headerFont) / 2.0 + 1.5;

        $colTeam = $x + 8.0;
        $colLab = $x + $width * 0.64;
        $colPc = $x + $width * 0.82;

        $ops[] = $this->drawText($colTeam, $headerTextY, 'EQUIPE', 'F2', $headerFont, [1.0, 1.0, 1.0]);
        $ops[] = $this->drawText($colLab, $headerTextY, 'LAB', 'F2', $headerFont, [1.0, 1.0, 1.0]);
        $ops[] = $this->drawText($colPc, $headerTextY, 'PC', 'F2', $headerFont, [1.0, 1.0, 1.0]);

        $cursorTop = $topY - $headerH;
        foreach ($rows as $idx => $entry) {
            $rowBottom = $cursorTop - $rowH;

            if ($idx % 2 === 1) {
                $ops[] = '0.949 0.969 0.980 rg';
                $ops[] = sprintf('%.2F %.2F %.2F %.2F re f', $x, $rowBottom, $width, $rowH);
            }

            $ops[] = 'q 0.847 0.878 0.910 RG 0.4 w';
            $ops[] = sprintf('%.2F %.2F m %.2F %.2F l S Q', $x, $rowBottom, $x + $width, $rowBottom);

            $textY = $rowBottom + ($rowH - $fontSize) / 2.0 + 1.5;
            $teamMaxW = $width * 0.58;

            $ops[] = $this->drawText($colTeam, $textY, $this->truncateToWidth($entry['team_name'], $teamMaxW, $fontSize, true), 'F2', $fontSize, [0.059, 0.090, 0.165]);
            $ops[] = $this->drawText($colLab, $textY, "Lab {$entry['lab_number']}", 'F2', $fontSize, [0.035, 0.106, 0.290]);
            $ops[] = $this->drawText($colPc, $textY, $entry['pc_label'], 'F2', $fontSize, [0.027, 0.082, 0.165]);

            $cursorTop = $rowBottom;
        }

        return implode("\n", $ops);
    }
}
