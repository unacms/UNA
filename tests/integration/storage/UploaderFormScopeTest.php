<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class UploaderFormScopeTest extends BxDolIntegrationTestCase
{
    private const STORAGE = 'sys_accounts_pictures';

    private function field(array $aOptions = []): string
    {
        $oForm = new BxTemplFormView([
            'form_attrs' => ['id' => 'upload-scope-test', 'method' => 'post'],
            'params' => ['db' => ['submit_name' => 'submit_picture']],
            'inputs' => [],
        ]);
        $aInput = $aOptions + [
            'type' => 'files', 'name' => 'picture', 'storage_object' => self::STORAGE,
            'uploaders' => ['sys_crop', 'sys_html5'], 'multiple' => false, 'ghost_template' => '',
        ];
        return $oForm->genInputFiles($aInput);
    }

    public function testNewFormStartsEmptyAndValidationRetryKeepsItsScope(): void
    {
        $aPost = $_POST;
        try {
            $_POST = [];
            $sForm = $this->field();
            $this->assertSame(1, preg_match('/name="bx_upload_scope\[picture\]" value="([a-f0-9]{16})"/', $sForm, $aMatch));
            $sScope = $aMatch[1];
            $this->assertSame(2, substr_count($sForm, "'form_scope': '" . $sScope . "'"));
            $this->assertStringNotContainsString('.restoreGhosts(', $sForm);
            $this->assertStringNotContainsString($sScope, $this->field());

            $_POST = ['submit_picture' => 1, 'bx_upload_scope' => ['picture' => $sScope]];
            $sRetry = $this->field();
            $this->assertStringContainsString($sScope, $sRetry);
            $this->assertStringContainsString('.restoreGhosts(', $sRetry);
            $_POST['bx_upload_scope']['picture'] = [$sScope];
            $this->assertStringNotContainsString('.restoreGhosts(', $this->field());
            foreach ([['content_id' => 91], ['init_ghosts' => true]] as $aOptions) {
                $sExisting = $this->field($aOptions);
                $this->assertStringNotContainsString('bx_upload_scope[', $sExisting);
                $this->assertStringContainsString('.restoreGhosts(', $sExisting);
            }
            $this->assertStringNotContainsString('.restoreGhosts(', $this->field(['init_ghosts' => false]));
        } finally {
            $_POST = $aPost;
        }
    }

    public function testTwoFormsRestoreAndReplaceOnlyTheirOwnPendingFiles(): void
    {
        $this->bxLoginAsAdmin();
        $iProfile = (int)bx_get_logged_profile_id();
        $oStorage = BxDolStorage::getObjectInstance(self::STORAGE);
        $oUploader = BxDolUploader::getObjectInstance('sys_crop', self::STORAGE, 'scopeTest');
        $sPath = BX_DIRECTORY_PATH_ROOT . 'tmp/scope_' . genRndPwd(8, false) . '.png';
        $aFiles = $aRequests = [];
        try {
            foreach (['0123456789abcdef', 'fedcba9876543210'] as $sScope) {
                file_put_contents($sPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
                $iFile = (int)$oStorage->storeFileFromPath($sPath, false, $iProfile, 0);
                $this->assertGreaterThan(0, $iFile);
                $aFiles[] = $iFile;
                $oUploader->setFormScope($sScope);
                $this->assertSame(1, $oUploader->recordUpload($oStorage, $iFile));
                $aRequests[] = ['uo' => 'sys_crop', 'so' => self::STORAGE, 'uid' => 'scopeTest', 'form_scope' => $sScope];
            }

            $aRestored = BxDolUploader::getGhostsForMany($aRequests, $iProfile);
            $this->assertSame([$aFiles[0]], $aRestored[0]['o']);
            $this->assertSame([$aFiles[1]], $aRestored[1]['o']);
            $this->assertSame([], $oUploader->getGhosts(0, 'array'));
            $this->assertSame([$aFiles[1]], array_keys($oUploader->getGhosts($iProfile, 'array')));
            $aFilter = [0, BxDolUploaderQuery::getUploaderObject('sys_crop')['id']];
            $oUploader->setFormScope(['malformed']);
            $this->assertSame(0, $oUploader->deleteGhostsForProfile($iProfile, $aFilter));
            $oUploader->setFormScope($sScope);
            $this->assertSame(1, $oUploader->deleteGhostsForProfile($iProfile, $aFilter));
            array_pop($aFiles);
            $this->assertNotEmpty($oStorage->getGhost($aFiles[0]));
            $this->assertSame([91, 1], $oUploader->getGhostFilter([91, 1]));
            $this->assertSame([], $oUploader->getGhosts($iProfile, 'array'));
        } finally {
            foreach ($aFiles as $iFile)
                $oStorage->deleteFile($iFile);
            if (file_exists($sPath))
                unlink($sPath);
        }
    }
}
