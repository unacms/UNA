<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class WikiDocumentTest extends BxDolIntegrationTestCase
{
    private function render(string $sText, bool $bUnsafe = false): string
    {
        return $this->bxCallProtected(BxDolWiki::getObjectInstance('system'), 'renderMarkdown', $sText, $bUnsafe);
    }

    public function testYamlHeaderAndBody(): void
    {
        $sSource = <<<'WIKI'
---
title: Accounts
description: >
  Manage
  accounts
platforms: [android, ios, web, web]
tags:
  - Core
  - " "
  - [nested]
packageName: ~15.0
iconUrl: sys_wiki_files/waizpcp2dtccyxz7mntwbj5gyynkhl2z
sourceCodeUrl: https://example.org/accounts?a=1&b=2
---

Open **Accounts**.

```html
<em>Example</em>
```
WIKI;
        $sHtml = $this->render("\xEF\xBB\xBF" . str_replace("\n", "\r\n", $sSource));
        $this->assertStringContainsString('>Accounts</h1>', $sHtml);
        $this->assertStringContainsString('Manage accounts', $sHtml);
        $this->assertSame(1, substr_count($sHtml, '>web</span>'));
        $this->assertStringContainsString('>Core</span>', $sHtml);
        $this->assertStringNotContainsString('nested', $sHtml);
        $this->assertStringContainsString('<code>~15.0</code>', $sHtml);
        $this->assertStringContainsString('storage.php?o=sys_wiki_files&f=waizpcp2dtccyxz7mntwbj5gyynkhl2z', html_entity_decode($sHtml));
        $this->assertStringContainsString('href="https://example.org/accounts?a=1&amp;b=2"', $sHtml);
        $this->assertStringContainsString('Open <strong>Accounts</strong>', $sHtml);
        $this->assertStringContainsString('&lt;em&gt;Example&lt;/em&gt;', $sHtml);
        $this->assertStringNotContainsString('platforms:', $sHtml);
    }

    public function testOrdinaryMarkdownAndInvalidHeadersKeepTheirContent(): void
    {
        $oParser = new BxDolParsedown();
        $oParser->setSafeMode(true);
        foreach (['ordinary', "---\ntext\n---", "---\ntitle: Incomplete", "---\ntitle: [\n---",
            "---\ntitle: [a, b]\n---", "---\ntitle: one\ntitle: two\n---",
            "---\ntitle: &name Example\ndescription: *name\n---", "---\ntitle: " . str_repeat('X', 17000) . "\n---"] as $sSource) {
            $sSource .= "\n\nBody";
            $this->assertSame($oParser->text($sSource), $this->render($sSource));
        }
    }

    public function testHeaderFieldsArePlainTextEvenWhenHtmlIsAllowedInTheBody(): void
    {
        $sSource = <<<'WIKI'
---
title: "<b>Header</b>"
description: "{{~example~}} __block_id__"
tags: ["<span>label</span>"]
iconUrl: "data:text/plain,abc"
sourceCodeUrl: "javascript:void(0)"
---
<div>Body</div>
WIKI;
        foreach ([true, false] as $bUnsafe) {
            $sHtml = $this->render($sSource, $bUnsafe);
            $this->assertStringContainsString('&lt;b&gt;Header&lt;/b&gt;', $sHtml);
            $this->assertStringContainsString('&lt;span&gt;label&lt;/span&gt;', $sHtml);
            $this->assertStringNotContainsString('{{~', $sHtml);
            $this->assertStringNotContainsString('__block_id__', $sHtml);
            $this->assertStringNotContainsString('href=', $sHtml);
            $this->assertStringNotContainsString('src=', $sHtml);
            $this->assertSame($bUnsafe, str_contains($sHtml, '<div>Body</div>'));
        }
    }
}
