<?php

/** The Studio labels for voting on comments and on content describe the same action. */
class CommentVoteLabelTest extends \PHPUnit\Framework\TestCase
{
    public function testCommentVoteMatchesContentVote(): void
    {
        foreach (['english' => 'en', 'russian' => 'ru'] as $sModule => $sLang) {
            $sFile = dirname(__DIR__, 3) . '/modules/boonex/' . $sModule . '/data/langs/system/' . $sLang . '.xml';
            $oStrings = simplexml_load_file($sFile, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            $this->assertNotFalse($oStrings);
            $sContent = (string)$oStrings->xpath('//string[@name="_sys_menu_item_title_system_va_vote"]')[0];
            $sComment = (string)$oStrings->xpath('//string[@name="_sys_menu_item_title_system_cmts_item_vote"]')[0];
            $this->assertNotSame('', $sContent);
            $this->assertSame($sContent, $sComment, $sLang);
        }
    }
}
