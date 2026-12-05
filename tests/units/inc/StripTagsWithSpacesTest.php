<?php

/**
 * Plain-text summary stripping inserts spaces at block and line-break boundaries so adjacent
 * headings, paragraphs, and list items never merge into a single word ("EnvironmentUNA CMS").
 */
class StripTagsWithSpacesTest extends BxDolTestCase
{
    public function testBlockAndLineBreakTagsBecomeSpaces(): void
    {
        $this->assertSame(
            'Environment UNA CMS 15.0',
            bx_strip_tags_with_spaces('<h3>Environment</h3><p>UNA CMS 15.0</p>')
        );
        $this->assertSame(
            'First line Second line Third line',
            bx_strip_tags_with_spaces('First line<br>Second line<br />Third line')
        );
        $this->assertSame(
            'Item A Item B',
            bx_strip_tags_with_spaces('<ul><li>Item A</li><li>Item B</li></ul>')
        );
        $this->assertSame(
            'Col 1 Col 2',
            bx_strip_tags_with_spaces('<table><tr><td>Col 1</td><td>Col 2</td></tr></table>')
        );
    }

    public function testInlineTagsDoNotSplitWords(): void
    {
        $this->assertSame(
            'Hello world!',
            bx_strip_tags_with_spaces('<p><strong>Hel</strong>lo <em>wor</em>ld!</p>')
        );
    }

    public function testCollapsesWhitespaceAndHandlesEmptyInput(): void
    {
        $this->assertSame('', bx_strip_tags_with_spaces(''));
        $this->assertSame('', bx_strip_tags_with_spaces(null));
        $this->assertSame(
            'One Two',
            bx_strip_tags_with_spaces("<div>  One  </div>\n\n<p>\tTwo </p>")
        );
    }

    public function testPreservesMultibyteCharacters(): void
    {
        $this->assertSame(
            'Café résumé naïve',
            bx_strip_tags_with_spaces('<h2>Café</h2><p>résumé<br>naïve</p>')
        );
    }
}
