<?php
// includes/financial_scanner.php — EZS Bookkeeping Services
// Uses SimpleXLSXReader (no composer/vendor required — pure PHP built-ins only).

require_once __DIR__ . '/SimpleXLSXReader.php';

/**
 * Scan an .xlsx financial statement for errors.
 *
 * Template cell map:
 *   A2        Business / trade name
 *   S6        Current year period label  (e.g. "December 31,2025")
 *   U6        Previous year period label (e.g. "December 31,2024")
 *
 *   STATEMENT OF FINANCIAL POSITION
 *   L21       Total Assets
 *   L34       Total Liabilities
 *   L37       Capital End (owner's equity)
 *   L39       Total Liabilities & Owner's Equity
 *
 *   STATEMENT OF CHANGES IN EQUITY
 *   S9        Current Year Capital Beginning
 *   U14       Previous Year Capital End  → must equal S9
 *
 *   STATEMENT OF CASH FLOWS
 *   Z30       Current Year Cash Beginning
 *   AA31      Previous Year Cash End     → must equal Z30
 *
 * @param string $filePath    Absolute path to the uploaded .xlsx file
 * @param string $companyName Client's registered company / trade name
 * @return array ['errors'=>string[], 'warnings'=>string[], 'summary'=>array]
 */
function scanFinancialXlsx(string $filePath, string $companyName = ''): array
{
    $r = new SimpleXLSXReader($filePath);

    if (!$r->isLoaded()) {
        return [
            'errors'   => ['Cannot read the Excel file: ' . $r->getError()
                         . ' — make sure it is a valid .xlsx (Office 2007+) file.'],
            'warnings' => [],
            'summary'  => [],
        ];
    }

    // ── Extract values ────────────────────────────────────────
    $tradeName   = $r->cell('A',  2);
    $cyPeriod    = $r->cell('S',  6);   // Current year period
    $pyPeriod    = $r->cell('U',  6);   // Previous year period

    $totalAssets = $r->numCell('L', 21);
    $totalLiab   = $r->numCell('L', 34);
    $capitalEnd  = $r->numCell('L', 37);
    $totalLiabEq = $r->numCell('L', 39);

    $cyCapBeg    = $r->numCell('S',  9);   // Current Year Capital Beginning
    $pyCapEnd    = $r->numCell('U', 14);   // Previous Year Capital End

    $cyCashBeg   = $r->numCell('Z',  30);  // Current Year Cash Beginning
    $pyCashEnd   = $r->numCell('AA', 31);  // Previous Year Cash End

    $summary = compact(
        'tradeName','cyPeriod','pyPeriod',
        'totalAssets','totalLiab','capitalEnd','totalLiabEq',
        'cyCapBeg','pyCapEnd','cyCashBeg','pyCashEnd'
    );

    $errors = $warnings = [];

    // ── CHECK 1: Total Assets = Total Liabilities & Owner's Equity ───────────
    if ($totalAssets !== null && $totalLiabEq !== null) {
        $diff = abs($totalAssets - $totalLiabEq);
        if ($diff > 1.00) {
            $errors[] = sprintf(
                'BALANCE SHEET UNBALANCED — Total Assets (%s) ≠ Total Liabilities & Owner\'s Equity (%s). Difference: %s.',
                peso($totalAssets), peso($totalLiabEq), peso($diff)
            );
        }
    } else {
        if ($totalAssets  === null) $warnings[] = 'Total Assets value not found in cell L21.';
        if ($totalLiabEq  === null) $warnings[] = 'Total Liabilities & Owner\'s Equity value not found in cell L39.';
    }

    // ── CHECK 2: Previous Year Capital End = Current Year Capital Beginning ──
    if ($pyCapEnd !== null && $cyCapBeg !== null) {
        $diff = abs($pyCapEnd - $cyCapBeg);
        if ($diff > 1.00) {
            $pyLbl = $pyPeriod ? "($pyPeriod)" : '(Previous Year)';
            $cyLbl = $cyPeriod ? "($cyPeriod)" : '(Current Year)';
            $errors[] = sprintf(
                'CAPITAL CONTINUITY ERROR — Previous Year Capital End %s (%s) ≠ Current Year Capital Beginning %s (%s). Difference: %s.',
                $pyLbl, peso($pyCapEnd), $cyLbl, peso($cyCapBeg), peso($diff)
            );
        }
    } else {
        if ($pyCapEnd === null) $warnings[] = 'Previous Year Capital End not found in cell U14.';
        if ($cyCapBeg === null) $warnings[] = 'Current Year Capital Beginning not found in cell S9.';
    }

    // ── CHECK 3: Previous Year Cash End = Current Year Cash Beginning ─────────
    if ($pyCashEnd !== null && $cyCashBeg !== null) {
        $diff = abs($pyCashEnd - $cyCashBeg);
        if ($diff > 1.00) {
            $pyLbl = $pyPeriod ? "($pyPeriod)" : '(Previous Year)';
            $cyLbl = $cyPeriod ? "($cyPeriod)" : '(Current Year)';
            $errors[] = sprintf(
                'CASH CONTINUITY ERROR — Previous Year Cash End %s (%s) ≠ Current Year Cash Beginning %s (%s). Difference: %s.',
                $pyLbl, peso($pyCashEnd), $cyLbl, peso($cyCashBeg), peso($diff)
            );
        }
    } else {
        if ($pyCashEnd  === null) $warnings[] = 'Previous Year Cash End not found in cell AA31.';
        if ($cyCashBeg  === null) $warnings[] = 'Current Year Cash Beginning not found in cell Z30.';
    }

    // ── CHECK 4: Trade Name ───────────────────────────────────────────────────
    if ($tradeName !== null && $tradeName !== '') {
        if ($companyName !== '' && !tradeNamesMatch($tradeName, $companyName)) {
            $errors[] = sprintf(
                'INCORRECT TRADE NAME — File contains "%s" but client is registered as "%s".',
                $tradeName, $companyName
            );
        }
    } else {
        $warnings[] = 'Trade name not found in cell A2.';
    }

    // ── CHECK 5: Accounting Period ────────────────────────────────────────────
    if ($cyPeriod) {
        if (!preg_match('/\b(19|20)\d{2}\b/', $cyPeriod)) {
            $warnings[] = "Current year period found (\"$cyPeriod\") but no recognisable year detected.";
        }
    } else {
        $warnings[] = 'Current year period label not found in cell S6.';
    }

    return ['errors' => $errors, 'warnings' => $warnings, 'summary' => $summary];
}

// ── Helpers ───────────────────────────────────────────────────

function peso(float $v): string
{
    return '₱' . number_format(abs($v), 2);
}

function tradeNamesMatch(string $a, string $b): bool
{
    $norm = function(string $s): string {
        $s = mb_strtolower($s);
        $s = preg_replace('/\b(inc\.?|corp\.?|co\.?|ltd\.?|llc\.?|company|corporation|incorporated|enterprises?)\b/i', '', $s);
        $s = preg_replace('/[^a-z0-9\s]/', '', $s);
        return preg_replace('/\s+/', ' ', trim($s));
    };
    $na = $norm($a); $nb = $norm($b);
    if ($na === $nb) return true;
    similar_text($na, $nb, $pct);
    return $pct >= 82.0;
}
