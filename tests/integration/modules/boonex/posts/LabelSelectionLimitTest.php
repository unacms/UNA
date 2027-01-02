<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class LabelSelectionLimitTest extends BxDolIntegrationTestCase
{
    private $sLimit;
    private array $aGet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aGet = $_GET;
        unset($_GET['api']);
        $this->sLimit = getParam('sys_metatags_hashtags_max');
        setParam('sys_metatags_hashtags_max', '2');
    }

    protected function tearDown(): void
    {
        setParam('sys_metatags_hashtags_max', $this->sLimit);
        $_GET = $this->aGet;
        parent::tearDown();
    }

    public function testRepeatedLabelsCountOnceAndZeroMatchesTheIndexer(): void
    {
        $this->assertSame('', BxDolLabel::getSelectionError(['Hiking', 'Running', 'Hiking']));
        $this->assertSame(_t('_sys_form_labels_err_limit', 2), BxDolLabel::getSelectionError(['Hiking', 'Running', 'Sailing']));
        $this->assertNotEmpty(BxDolLabel::getSelectionError([['invalid']]));

        setParam('sys_metatags_hashtags_max', '0');
        $this->assertSame('', BxDolLabel::getSelectionError([]));
        $this->assertSame(_t('_sys_form_labels_err_limit', 0), BxDolLabel::getSelectionError(['Hiking']));
    }

    public function testDirectPostSubmissionHonorsTheSameLimit(): void
    {
        $this->checkPost(['Hiking', 'Running', 'Sailing']);
    }

    public function testApiSubmissionHonorsTheSameLimit(): void
    {
        $_GET['api'] = 1;
        $this->checkPost('Hiking,Running,Sailing');
    }

    private function checkPost($mixedLabels): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts is not installed.');

        // The constructor records API mode. Use a fresh form for each request.
        $oForm = BxDolForm::getObjectInstance('bx_posts', 'bx_posts_entry_add', false, self::class);
        BxDolForm::unSetObjectInstance('bx_posts', 'bx_posts_entry_add', false, self::class);
        // Labels is optional in Studio. Enable the input on this form only.
        $oForm->aInputs['labels'] = ['type' => 'custom', 'name' => 'labels'];
        $oForm->aFormAttrs['method'] = BX_DOL_FORM_METHOD_SPECIFIC;
        $oForm->initChecker([], [
            'do_submit' => 1,
            'csrf_token' => BxDolForm::getCsrfToken(),
            'labels' => $mixedLabels,
        ]);

        $this->assertTrue($oForm->isSubmitted());
        $this->assertFalse($oForm->isValid());
        $this->assertSame(_t('_sys_form_labels_err_limit', 2), $oForm->aInputs['labels']['error'] ?? '');
    }
}
