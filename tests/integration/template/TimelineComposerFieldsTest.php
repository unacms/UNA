<?php

#[\PHPUnit\Framework\Attributes\Group("integration")]
class TimelineComposerFieldsTest extends BxDolTestCase
{
    public function testOptionalFieldsRenderOnceInDisplayOrder(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            self::markTestSkipped('Timeline is not installed.');

        $oModule = BxDolModule::getInstance('bx_timeline');
        $oForm = clone $oModule->getFormPostObject([]);
        unset($oForm->aInputs['location'], $oForm->aInputs['attachments'], $oForm->aInputs['object_privacy_view']);
        foreach (['extra_second', 'extra_first'] as $sName)
            $oForm->aInputs[$sName] = ['name' => $sName, 'type' => 'text', 'caption' => $sName];

        $oDoc = new DOMDocument();
        $oDoc->loadHTML(preg_replace('~<script\b[^>]*>.*?</script>~is', '', $oForm->genRows()), LIBXML_NOERROR | LIBXML_NOWARNING);
        $oPath = new DOMXPath($oDoc);
        $sBody = '//div[@class="bx-tl-composer-body"]';
        $this->assertSame(['extra_second', 'extra_first'], array_map(
            static fn ($oInput) => $oInput->getAttribute('name'),
            iterator_to_array($oPath->query($sBody . '//input[starts-with(@name, "extra_")]'))
        ));
        foreach (['location', 'attachments', 'object_privacy_view'] as $sName)
            $this->assertSame(0, $oPath->query('//*[@id="bx-form-element-' . $sName . '"]')->length);
        $this->assertSame(1, $oPath->query('//div[@class="bx-tl-composer-actions"]//button[@type="submit"]')->length);
    }
}
