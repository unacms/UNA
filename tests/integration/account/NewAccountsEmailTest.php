<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The daily email to the site's staff about new accounts: a title and one row per person,
 * left aligned: the picture or the letter avatar of the notification emails, the name
 * (a link to the profile) and the email address.
 *
 * The test makes the admin account look new for the run and puts its join date back.
 */
#[Group('integration')]
class NewAccountsEmailTest extends BxDolIntegrationTestCase
{
    protected $_aAdded = [];

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        foreach ($this->_aAdded as $iId => $iAdded)
            $oDb->query("UPDATE `sys_accounts` SET `added` = :added WHERE `id` = :id", ['added' => $iAdded, 'id' => $iId]);
        $oDb->cleanMemoryAll();

        parent::tearDown();
    }

    protected function digest(): string
    {
        $oAccount = $this->bxAccount('admin');
        $oDb = BxDolDb::getInstance();
        $this->_aAdded[$oAccount->id()] = (int)$oDb->getOne("SELECT `added` FROM `sys_accounts` WHERE `id` = :id", ['id' => $oAccount->id()]);
        $oDb->query("UPDATE `sys_accounts` SET `added` = :added WHERE `id` = :id", ['added' => time() - 60, 'id' => $oAccount->id()]);
        $oDb->cleanMemoryAll();

        $oCron = new BxDolCronAccount();
        $oMethod = new ReflectionMethod($oCron, 'processNewlyJoined');
        $oMethod->invoke($oCron);

        $aParams = (new ReflectionProperty($oCron, '_aParseParams'))->getValue($oCron);
        $this->assertGreaterThanOrEqual(1, $aParams['account_count'] ?? 0);

        $sOutput = $aParams['account_output'];
        if (($sFile = getenv('UNA_TEST_EMAIL_PREVIEW')) !== false && $sFile !== '')
            file_put_contents($sFile, BxDolEmailTemplates::getInstance()->parseContent('{email_header}' . "\n" . '{account_output}' . "\n" . '{email_footer}', ['account_output' => $sOutput]));

        return $sOutput;
    }

    public function testRowsAreLeftAlignedWithNameAndEmail(): void
    {
        $sOutput = $this->digest();
        $sEmail = $this->bxTestEmail('admin');

        $this->assertMatchesRegularExpression('#<h1 class="bx-email-title"[^>]*text-align: left;[^>]*>New accounts in the last 24 hours</h1>#', $sOutput);
        $this->assertStringContainsString('href="mailto:' . $sEmail . '"', $sOutput);
        $this->assertSame(0, preg_match_all('#<td valign="middle" style="[^"]*text-align: center#', $sOutput), 'The name and email are left aligned.');
        $this->assertStringNotContainsString('inline-block', $sOutput, 'Rows, not tiles that wrap.');
        // a picture or the letter avatar, never the SVG no-picture image
        $this->assertMatchesRegularExpression('#<img src="[^"]+" width="48" height="48"|bgcolor="\#[0-9a-f]{6}"#', $sOutput);
    }
}
