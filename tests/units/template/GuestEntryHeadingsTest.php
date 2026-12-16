<?php

class GuestEntryHeadingsTest extends BxDolTestCase
{
    public function testKeepsSiblingsAndClosesGapsUnderThePageTitle(): void
    {
        $sInput = '<H3 id="tips">Café</H3><h5>One</h5><h6>Child</h6><h5>Two</h5><h3>Next</h3><h2>End</h2>';
        $sExpected = '<H2 id="tips">Café</H2><h3>One</h3><h4>Child</h4><h3>Two</h3><h2>Next</h2><h2>End</h2>';
        $this->assertSame($sExpected, bx_normalize_entry_headings($sInput));
        $this->assertSame($sExpected, bx_normalize_entry_headings($sExpected));
    }

    public function testPreservesUnrelatedMarkupAndValidLevels(): void
    {
        $sBefore = '<!-- <h2>note</h2> --><p title="> <h2>">A &amp; B</p><textarea><h2>Text</h2></textarea>';
        $sAfter = '<h2>A</h2><h3>B</h3><h4>C</h4><h2>D</h2><pre>&lt;h5&gt;</pre>';
        $this->assertSame($sBefore . '<h2><em>Tips</em></h2>' . $sAfter,
            bx_normalize_entry_headings($sBefore . '<h4><em>Tips</em></h4>' . $sAfter));
        $this->assertSame($sAfter, bx_normalize_entry_headings($sAfter));
        $this->assertSame('', bx_normalize_entry_headings(''));
        $this->assertNull(bx_normalize_entry_headings(null));
    }
}
