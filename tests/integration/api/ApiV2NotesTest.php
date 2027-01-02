<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ApiV2NotesTest extends ApiV2TestCase
{
    public function testNotesHaveTheirOwnRoutesAndStorage(): void
    {
        $this->requireModule('bx_notes');
        $this->requireModule('bx_posts');
        $aModule = BxDolModuleQuery::getInstance()->getModuleByName('bx_notes');
        $this->assertSame(1, (int)$aModule['preview']);
        $oNotes = BxDolModule::getInstance('bx_notes');
        $oPosts = BxDolModule::getInstance('bx_posts');
        foreach (['TABLE_ENTRIES', 'URI_VIEW_ENTRY', 'OBJECT_FORM_ENTRY', 'OBJECT_METATAGS'] as $sKey)
            $this->assertNotSame($oPosts->_oConfig->CNF[$sKey], $oNotes->_oConfig->CNF[$sKey], $sKey);

        $aModules = array_column($this->http('GET', '')['json']['modules'], null, 'module');
        $this->assertSame('note', $aModules['bx_notes']['kind']);
        $this->assertSame('post', $aModules['bx_posts']['kind']);
        $aClasses = BxDolApiV2Router::classesFor(['bx_posts' => $oPosts->_aModule], ['bx_posts', 'bx_notes']);
        $this->assertNotContains('BxNotesApiV2', $aClasses);
        $this->assertContains('BxPostsApiV2', $aClasses);
    }

    public function testOnlyTheOwnerCanChangeOrRemoveTheirPrivateNote(): void
    {
        $this->requireModule('bx_notes');
        [$iViewer, $sToken] = $this->userToken();
        $aOwner = ['Authorization' => 'Bearer ' . $sToken, 'Content-Type' => 'application/json'];
        $aOther = ['Authorization' => 'Bearer ' . $this->profileToken($this->ordinaryProfileIdOtherThan([$iViewer])), 'Content-Type' => 'application/json'];
        $aCategories = $this->http('GET', 'notes/categories');
        $this->assertSame(200, $aCategories['status']);
        $aBody = ['title' => 'ApiV2Test private note', 'body_html' => 'Test body', 'audience' => 'private'];
        if ($aCategories['json'])
            $aBody['category_id'] = $aCategories['json'][0]['id'];

        $aCreated = $this->http('POST', 'notes', $aOwner, json_encode($aBody));
        $this->assertSame(201, $aCreated['status'], $aCreated['body']);
        $iId = (int)$aCreated['json']['id'];
        $sPath = 'notes/' . $iId;
        try {
            $this->assertSchema('Note', $aCreated['json']);
            $this->assertSame('bx_notes', $aCreated['json']['module']);
            $this->assertSame('private', $aCreated['json']['audience']);
            $this->assertSame(200, $this->http('GET', $sPath, $aOwner)['status']);
            $this->assertContains($this->http('GET', $sPath)['status'], [403, 404]);
            $this->assertContains($this->http('GET', $sPath, $aOther)['status'], [403, 404]);
            $sPatch = json_encode(['title' => 'ApiV2Test updated note']);
            $this->assertContains($this->http('PATCH', $sPath, $aOther, $sPatch)['status'], [403, 404]);
            $this->assertContains($this->http('DELETE', $sPath, $aOther)['status'], [403, 404]);
            $aChanged = $this->http('PATCH', $sPath, $aOwner, $sPatch);
            $this->assertSame(200, $aChanged['status']);
            $this->assertSame('ApiV2Test updated note', $aChanged['json']['title']);
            $this->assertSame(204, $this->http('DELETE', $sPath, $aOwner)['status']);
            $this->assertSame(404, $this->http('GET', $sPath, $aOwner)['status']);
        } finally {
            BxDolDb::getInstance()->cleanMemoryAll();
            $oModule = BxDolModule::getInstance('bx_notes');
            if ($oModule->_oDb->getContentInfoById($iId))
                $oModule->serviceDeleteEntity($iId);
        }
    }
}
