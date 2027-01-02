<?php

/**
 * A notification's text takes its markers from the event's content. A reaction to a profile keeps the reaction's
 * name as a list there (subentry_sample_params), which used to stop the whole page with a TypeError.
 */
class BxNtfsTemplateMarkersTest extends BxDolTestCase
{
    protected function parse(string $sText, array $aContent): string
    {
        bx_import('Template', 'bx_notifications');

        $oTemplate = (new ReflectionClass('BxNtfsTemplate'))->newInstanceWithoutConstructor();
        $aEvent = ['content' => $aContent];

        return (new ReflectionMethod($oTemplate, '_parseContentLangKey'))->invokeArgs($oTemplate, [$sText, &$aEvent]);
    }

    protected function setUp(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_notifications'))
            $this->markTestSkipped('bx_notifications is not installed');
    }

    public function testListInContentIsNotAMarker(): void
    {
        $sText = $this->parse('{author_name} added a {subentry_sample} {entry_caption}', [
            'author_name' => 'Lily',
            'subentry_sample' => null,
            'subentry_sample_params' => ['_sys_pre_lists_vote_reactions_love'],
            'entry_caption' => 'Amara',
        ]);

        $this->assertSame('Lily added a  Amara', $sText);
    }

    public function testTextsAndNumbersAreReplaced(): void
    {
        $sText = $this->parse('{author_name} #{entry_author} {lang_key}', [
            'author_name' => 'Lily',
            'entry_author' => 12,
            'lang_key' => 'x',
        ]);

        $this->assertSame('Lily #12 {lang_key}', $sText);
    }
}
