<?php

/**
 * A page object without a `meta_description` (a missing key or a NULL value) must not hand null to strip_tags():
 * PHP 8.1+ reports it as a deprecation on every such page view.
 */
class PageMetaDescriptionTest extends BxDolTestCase
{
    private function getMetaDescription(array $aObject): string
    {
        $oRef = new ReflectionClass('BxTemplPage');
        $oPage = $oRef->newInstanceWithoutConstructor();

        $this->setProtected($oRef, $oPage, '_aObject', $aObject);
        $this->setProtected($oRef, $oPage, '_aMarkers', []);
        $this->setProtected($oRef, $oPage, '_oQuery', new class {
            public function getPageTextBlocks($bApi)
            {
                return [];
            }
        });

        $oMethod = $oRef->getMethod('_getPageMetaDesc');
        $oMethod->setAccessible(true);

        return $oMethod->invoke($oPage);
    }

    private function setProtected(ReflectionClass $oRef, $oPage, string $sName, $mixedValue): void
    {
        $oProperty = $oRef->getProperty($sName);
        $oProperty->setAccessible(true);
        $oProperty->setValue($oPage, $mixedValue);
    }

    public function testPageWithoutMetaDescriptionGetsTheDefaultOne(): void
    {
        $this->assertNotSame('', trim($this->getMetaDescription(['title' => '_sys_page_title'])));
    }

    public function testPageWithEmptyMetaDescriptionGetsTheDefaultOne(): void
    {
        $this->assertNotSame('', trim($this->getMetaDescription(['title' => '_sys_page_title', 'meta_description' => ''])));
    }

    /**
     * A database that allows NULL in `sys_objects_page.meta_description` (an altered column, or a module installer
     * that omits it) gives a page object that holds the key with a null value.
     */
    public function testPageWithNullMetaDescriptionGetsTheDefaultOne(): void
    {
        $this->assertNotSame('', trim($this->getMetaDescription(['title' => '_sys_page_title', 'meta_description' => null])));
    }
}
