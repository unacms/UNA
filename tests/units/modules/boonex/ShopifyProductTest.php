<?php

class ShopifyProductTest extends BxDolTestCase
{
    public function testStandardBuyButtonsUseTheSharedProductLookup(): void
    {
        $dir = BX_DIRECTORY_PATH_MODULES . 'boonex/shopify/';
        foreach (['entry-buy', 'unit', 'unit_full', 'unit_gallery'] as $template)
            $this->assertStringContainsString(".buyProduct('__entry_code__', this)", file_get_contents($dir . 'template/' . $template . '.html'));

        $script = file_get_contents($dir . 'js/shop.js');
        $this->assertSame(3, substr_count($script, '.fetchProductByCode(sProduct,'));
        $this->assertStringContainsString('oData.byId.id !== oData.byHandle.id', $script);

        $node = trim((string)shell_exec('command -v node 2>/dev/null'));
        if ($node !== '') {
            $file = __DIR__ . '/shopify_product.test.mjs';
            exec(escapeshellarg($node) . ' --test ' . escapeshellarg($file) . ' 2>&1', $output, $code);
            $this->assertSame(0, $code, implode("\n", $output));
        }
    }
}
