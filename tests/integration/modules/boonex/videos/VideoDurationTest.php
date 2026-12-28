<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class VideoDurationTest extends BxDolIntegrationTestCase
{
    public function testOnlyChangingTheFileClearsItsCachedDuration(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_videos')) {
            $this->markTestSkipped('Videos is not installed.');
        }

        $this->bxLoginAsUser();
        $oDb = BxDolDb::getInstance();
        $iVideo = random_int(1900000000, 1999999999);
        $oDb->query('INSERT INTO `bx_videos_entries` SET `title` = :title, `author` = :author, `video` = :video, `duration` = 17,
            `cat` = 0, `multicat` = \'\', `text` = \'\', `labels` = \'\', `location` = \'\'', [
            'title' => 'Duration test',
            'author' => bx_get_logged_profile_id(),
            'video' => $iVideo,
        ]);
        $iId = (int)$oDb->lastId();
        $aPost = $_POST;
        try {
            foreach ([null, $iVideo, $iVideo + 1] as $iFile) {
                $_POST = ['video_source' => 'upload'];
                if ($iFile !== null) {
                    $_POST['video'] = (string)$iFile;
                }
                $oForm = BxDolForm::getObjectInstance('bx_videos', 'bx_videos_entry_edit', false);
                $oForm->initChecker($oDb->getRow('SELECT * FROM `bx_videos_entries` WHERE `id` = :id', ['id' => $iId]));
                $oForm->update($iId);
                $aRow = $oDb->getRow('SELECT `video`, `duration` FROM `bx_videos_entries` WHERE `id` = :id', ['id' => $iId]);
                $this->assertSame($iFile ?? $iVideo, (int)$aRow['video']);
                $this->assertSame($iFile === $iVideo + 1 ? 0 : 17, (int)$aRow['duration']);
            }
        } finally {
            $_POST = $aPost;
            $oDb->query('DELETE FROM `bx_videos_entries` WHERE `id` = :id', ['id' => $iId]);
        }
    }
}
