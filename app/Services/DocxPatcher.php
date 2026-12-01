<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

/**
 * Applies a find-and-replace to a .docx file stored on the private disk.
 *
 * Word documents split text across multiple <w:r> runs, so a plain
 * str_replace on the raw XML will miss most matches.  This class works
 * paragraph-by-paragraph: it concatenates every <w:t> value inside a
 * <w:p>, locates the search string in that plain text, then rebuilds the
 * affected runs — keeping the formatting of the first matched run and
 * discarding the intermediate ones.
 */
class DocxPatcher
{
    /**
     * Patch every occurrence of $search with $replace inside a stored .docx.
     * Returns true if at least one substitution was made.
     *
     * @throws \RuntimeException if the file cannot be opened or no match found.
     */
    public function patch(string $storagePath, string $search, string $replace): bool
    {
        $disk  = Storage::disk('private');
        $bytes = (string) $disk->get($storagePath);

        $tmp = tempnam(sys_get_temp_dir(), 'p3docx') . '.docx';
        file_put_contents($tmp, $bytes);

        $zip = new \ZipArchive();
        if ($zip->open($tmp) !== true) {
            @unlink($tmp);
            throw new \RuntimeException('Could not open .docx as zip');
        }

        // Main body + all headers and footers.
        $targets = ['word/document.xml'];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('#^word/(header|footer)\d*\.xml$#i', (string) $name)) {
                $targets[] = $name;
            }
        }

        $patched = false;
        foreach ($targets as $target) {
            $xml = $zip->getFromName($target);
            if ($xml === false) {
                continue;
            }
            $newXml = $this->patchXml($xml, $search, $replace);
            if ($newXml !== $xml) {
                $zip->addFromString($target, $newXml);
                $patched = true;
            }
        }

        $zip->close();

        if ($patched) {
            $disk->put($storagePath, (string) file_get_contents($tmp));
        }

        @unlink($tmp);

        return $patched;
    }

    // ── XML patching ─────────────────────────────────────────────────────

    private function patchXml(string $xml, string $search, string $replace): string
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        if (! @$dom->loadXML($xml, LIBXML_COMPACT | LIBXML_NONET)) {
            // DOM failed — raw fallback for simple (un-split) text.
            return $this->rawReplace($xml, $search, $replace);
        }

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $paragraphs = $xpath->query('//w:p');
        if ($paragraphs === false || $paragraphs->length === 0) {
            return $this->rawReplace($xml, $search, $replace);
        }

        $changed = false;
        foreach ($paragraphs as $para) {
            $changed = $this->patchParagraph($para, $xpath, $search, $replace) || $changed;
        }

        if (! $changed) {
            return $xml;
        }

        $result = $dom->saveXML();
        return ($result !== false) ? $result : $xml;
    }

    /**
     * Find and replace all occurrences of $search inside a single <w:p>.
     * Returns true if the paragraph was modified.
     */
    private function patchParagraph(
        \DOMElement $para,
        \DOMXPath $xpath,
        string $search,
        string $replace
    ): bool {
        $changed = false;

        // Keep looping until no more matches remain in this paragraph.
        while (true) {
            // Build the run map fresh each iteration (DOM changed last pass).
            [$plainText, $map] = $this->buildRunMap($para, $xpath);

            $pos = mb_stripos($plainText, $search);
            if ($pos === false) {
                break;
            }

            $len = mb_strlen($search);
            $matchMap = array_slice($map, $pos, $len);
            if (count($matchMap) < $len) {
                break; // map too short — shouldn't happen but be safe.
            }

            // Identify the unique DOM run elements that cover the match.
            $seenIds   = [];
            $matchRuns = [];
            foreach ($matchMap as $m) {
                $id = spl_object_id($m['run']);
                if (! isset($seenIds[$id])) {
                    $seenIds[$id] = true;
                    $matchRuns[]  = $m['run'];
                }
            }

            // ── Build the replacement run ─────────────────────────────
            /** @var \DOMElement $firstRun */
            $firstRun = $matchRuns[0];
            /** @var \DOMElement $newRun */
            $newRun = $firstRun->cloneNode(true);

            // Set the single <w:t> in the new run to the replacement text.
            $newTNodes = $xpath->query('w:t', $newRun);
            if ($newTNodes !== false && $newTNodes->length > 0) {
                $newT = $newTNodes->item(0);
                $newT->nodeValue = $replace;
                if (preg_match('/^\s|\s$/', $replace)) {
                    $newT->setAttribute('xml:space', 'preserve');
                } else {
                    $newT->removeAttribute('xml:space');
                }
                // Drop any extra w:t siblings.
                for ($ti = $newTNodes->length - 1; $ti > 0; $ti--) {
                    $newRun->removeChild($newTNodes->item($ti));
                }
            }

            // ── Prefix run: text in the first matched run before the match ─
            $prefixRun   = null;
            $firstChar   = $matchMap[0];
            if ($firstChar['offset'] > 0) {
                $prefixRun = $firstRun->cloneNode(true);
                $prefixTs  = $xpath->query('w:t', $prefixRun);
                if ($prefixTs !== false && $prefixTs->length > 0) {
                    $pt = $prefixTs->item(0);
                    $pt->nodeValue = mb_substr((string) $firstChar['tNode']->nodeValue, 0, $firstChar['offset']);
                    if (preg_match('/^\s|\s$/', $pt->nodeValue)) {
                        $pt->setAttribute('xml:space', 'preserve');
                    }
                    for ($ti = $prefixTs->length - 1; $ti > 0; $ti--) {
                        $prefixRun->removeChild($prefixTs->item($ti));
                    }
                }
            }

            // ── Suffix run: text in the last matched run after the match ───
            $suffixRun  = null;
            $lastChar   = $matchMap[$len - 1];
            $lastRun    = $matchRuns[count($matchRuns) - 1];
            $lastRunTxt = $this->runText($lastRun, $xpath);
            $suffixStart = $lastChar['offset'] + 1;
            if ($suffixStart < mb_strlen($lastRunTxt)) {
                $suffixRun = $lastRun->cloneNode(true);
                $suffixTs  = $xpath->query('w:t', $suffixRun);
                if ($suffixTs !== false && $suffixTs->length > 0) {
                    $st = $suffixTs->item(0);
                    $st->nodeValue = mb_substr($lastRunTxt, $suffixStart);
                    if (preg_match('/^\s|\s$/', $st->nodeValue)) {
                        $st->setAttribute('xml:space', 'preserve');
                    }
                    for ($ti = $suffixTs->length - 1; $ti > 0; $ti--) {
                        $suffixRun->removeChild($suffixTs->item($ti));
                    }
                }
            }

            // ── Splice: insert prefix → replacement → suffix → remove old runs
            $anchor = $matchRuns[0]; // insert before this node
            if ($prefixRun !== null) {
                $para->insertBefore($prefixRun, $anchor);
            }
            $para->insertBefore($newRun, $anchor);
            if ($suffixRun !== null) {
                $para->insertBefore($suffixRun, $anchor);
            }
            foreach ($matchRuns as $mr) {
                $para->removeChild($mr);
            }

            $changed = true;
        }

        return $changed;
    }

    /**
     * Build a character-level map for every <w:t> inside <w:r> children of $para.
     *
     * Returns [string $plainText, array $map] where each $map entry is:
     *   ['run' => DOMElement, 'tNode' => DOMElement, 'offset' => int]
     *
     * @return array{string, list<array{run: \DOMElement, tNode: \DOMElement, offset: int}>}
     */
    private function buildRunMap(\DOMElement $para, \DOMXPath $xpath): array
    {
        $plainText = '';
        $map       = [];

        $runs = $xpath->query('w:r', $para);
        if ($runs === false) {
            return [$plainText, $map];
        }

        foreach ($runs as $run) {
            $tNodes = $xpath->query('w:t', $run);
            if ($tNodes === false) {
                continue;
            }
            foreach ($tNodes as $tNode) {
                $text = (string) ($tNode->nodeValue ?? '');
                for ($c = 0; $c < mb_strlen($text); $c++) {
                    $map[] = ['run' => $run, 'tNode' => $tNode, 'offset' => $c];
                }
                $plainText .= $text;
            }
        }

        return [$plainText, $map];
    }

    /** Concatenate all w:t values inside a single run. */
    private function runText(\DOMElement $run, \DOMXPath $xpath): string
    {
        $text   = '';
        $tNodes = $xpath->query('w:t', $run);
        if ($tNodes !== false) {
            foreach ($tNodes as $t) {
                $text .= (string) ($t->nodeValue ?? '');
            }
        }
        return $text;
    }

    /** Raw string replace fallback when DOM cannot parse the XML. */
    private function rawReplace(string $xml, string $search, string $replace): string
    {
        $xmlSearch  = htmlspecialchars($search,  ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $xmlReplace = htmlspecialchars($replace, ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $new = str_replace($xmlSearch, $xmlReplace, $xml);
        if ($new === $xml) {
            $new = str_replace($search, $replace, $xml);
        }
        return $new;
    }
}
