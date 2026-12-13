<?php

/**
 * Messenger's LiveKit call window shows each member: their camera while it sends video, otherwise their picture (or
 * the first letter of their name) and name, never an empty black tile. A call keeps the service it went through, and
 * leaving names the call, so a call left open in the chat is not ended with the time since it started.
 */
class MessengerCallWindowTest extends \PHPUnit\Framework\TestCase
{
    private const ROOT = __DIR__ . '/../../../../modules/boonex/messenger/';

    private static function read(string $sPath): string
    {
        $s = file_get_contents((str_starts_with($sPath, 'migrations/') ? __DIR__ . '/../../../fixtures/rc5/modules/boonex/messenger/' : self::ROOT) . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r", '', $s);
    }

    public function testATileHasThePictureTheLetterAndTheName(): void
    {
        $sForm = self::read('template/livekit_video_form.html');
        $this->assertMatchesRegularExpression('#<template class="bx-messenger-livekit-tile-tpl">\s*<div class="bx-messenger-livekit-tile">#', $sForm);
        foreach (['bx-messenger-livekit-avatar', 'bx-messenger-livekit-letter', 'bx-messenger-livekit-name'] as $sClass)
            $this->assertStringContainsString('class="' . $sClass . '"', $sForm);

        $sJs = self::read('js/livekit-call.js');
        $this->assertStringNotContainsString('document.createElement', $sJs, 'The tile comes from the template.');
        $this->assertStringContainsString("oArea.querySelector('.bx-messenger-livekit-tile-tpl')", $sJs);
        $this->assertStringContainsString('oParticipant.metadata', $sJs, 'The picture and the colour come from the token the site signs.');
    }

    public function testTheVideoShowsOnlyWhileTheMemberSendsIt(): void
    {
        $sCss = self::read('template/css/livekit-call.css');
        $this->assertMatchesRegularExpression('#\.bx-messenger-livekit-tile video \{[^}]*display: none;#', $sCss, 'A muted or missing camera leaves no black area.');
        $this->assertMatchesRegularExpression('#\.bx-messenger-livekit-tile\.has-video video \{[^}]*display: block;#', $sCss);
        $this->assertMatchesRegularExpression('#\.bx-messenger-livekit-tile\.has-video \.bx-messenger-livekit-person \{[^}]*display: none;#', $sCss);

        // A camera turned off is muted, not unpublished.
        $sJs = self::read('js/livekit-call.js');
        $this->assertStringContainsString('RoomEvent.TrackMuted', $sJs);
        $this->assertStringContainsString('RoomEvent.TrackUnmuted', $sJs);
        // A shared screen (NEO web shares one) is video too: its tile shows it, though the camera is off.
        $this->assertStringContainsString('oParticipant.videoTrackPublications', $sJs);
        $this->assertStringContainsString('oPublication.track && !oPublication.isMuted', $sJs);
        $this->assertStringNotContainsString('getTrackPublication(Track.Source.Camera)', $sJs);
    }

    public function testTheTokenCarriesThePictureAndTheColour(): void
    {
        $sModule = self::read('classes/BxMessengerModule.php');
        $this->assertMatchesRegularExpression("#'avatar' => \\\$oProfile->hasImage\(\) \? \(string\) \\\$oProfile->getAvatar\(\) : ''#", $sModule, 'No picture: the letter shows, not a default image.');
        $this->assertStringContainsString("'color' => BxDolTemplate::getColorHex(\$oProfile->id())", $sModule);
    }

    public function testLeavingNamesTheCall(): void
    {
        $sJs = self::read('js/livekit-call.js');
        $this->assertStringContainsString('oApi._callId = +oData.call || 0;', $sJs);
        $this->assertSame(4, substr_count($sJs, 'oMessenger.onJitsiClose('));
        $this->assertSame(4, preg_match_all('#oMessenger\.onJitsiClose\([^)]*, (oApi\._callId|oData\.call)\)#', $sJs), 'Every way out of the window leaves its own call.');

        $this->assertStringContainsString("(int) bx_get('call')", self::read('classes/BxMessengerModule.php'));
        $this->assertStringContainsString("call: iCall || (oJitsi && oJitsi._callId) || 0", self::read('js/messenger.js'));

        // The site's Jitsi window keeps its call too, so closing an old window touches no newer call of the chat.
        $this->assertStringContainsString('oApi._callId = +oData.call || 0;', self::read('template/jitsi_video_form.html'));
    }

    public function testACallKeepsItsService(): void
    {
        $this->assertMatchesRegularExpression("#CREATE TABLE IF NOT EXISTS `bx_messenger_jvc_track` \([^;]*`provider` varchar\(16\) NOT NULL default ''#s", self::read('install/sql/install.sql'));
        $this->assertStringContainsString("'FJVCT_PROVIDER' => 'provider'", self::read('classes/BxMessengerConfig.php'));

        $sMigration = self::read('migrations/2026121170_install_call_provider.php');
        $this->assertStringContainsString('UNA-Migration-Scope: install', $sMigration);
        $this->assertStringContainsString("BxDolMigrationsHelper::addColumn('bx_messenger_jvc_track', 'provider', \"varchar(16) NOT NULL default '' AFTER `joined`\");", $sMigration);
    }

    public function testACallWhoseEndIsNotKnownHasNoDuration(): void
    {
        $sDb = self::read('classes/BxMessengerDb.php');
        $this->assertMatchesRegularExpression('#function closeAllOpenedConversations.*?`\{\$this->CNF\[\'FJVCT_END\'\]\}`= `\{\$this->CNF\[\'FJVCT_START\'\]\}`#s', $sDb, 'A call left open ends at its start, not now.');

        foreach (['install/langs/en.xml', 'migrations/2026121171_install_call_ended_en.xml'] as $sFile)
            $this->assertStringContainsString('_bx_messenger_jitsi_conference_ended', self::read($sFile), $sFile);
    }
}
