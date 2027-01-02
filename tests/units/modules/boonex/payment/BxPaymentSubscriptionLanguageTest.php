<?php

class BxPaymentSubscriptionLanguageTest extends \PHPUnit\Framework\TestCase
{
    public function testRussianInstallIncludesSubscriptionChangeMessages(): void
    {
        $sRoot = BX_DIRECTORY_PATH_MODULES . 'boonex/';
        $oEnglish = simplexml_load_file($sRoot . 'payment/install/langs/en.xml');
        $oRussian = simplexml_load_file($sRoot . 'russian/data/langs/bx_payment/ru.xml');
        $aTranslations = [];
        foreach ($oRussian->string as $oString)
            $aTranslations[(string)$oString['name']][] = trim((string)$oString);

        $aKeys = [];
        foreach ($oEnglish->string as $oString) {
            $sKey = (string)$oString['name'];
            if (preg_match('/^_bx_payment_(?:et_txt_(?:name|subject|body)_subscription_attention|msg_subscription_(?:changed|canceled)|err_(?:cannot_change_subscription|change_)|txt_subscription_attention_)/', $sKey))
                $aKeys[] = $sKey;
        }

        $this->assertNotEmpty($aKeys);
        foreach ($aKeys as $sKey) {
            $this->assertCount(1, $aTranslations[$sKey] ?? [], $sKey);
            $this->assertNotSame('', $aTranslations[$sKey][0], $sKey);
        }
    }
}
