<?php

use PHPUnit\Framework\TestCase;

class BxDolCloudinaryTranscoderTest extends TestCase
{
    public function testStandardAudioAndVideoFilters(): void
    {
        $this->assertSame(['format' => 'mp3', 'transformation' => 'br_128k,af_44100'],
            BxDolCloudinaryTranscoder::conversion('applyFilter_Mp3', []));
        $this->assertSame('br_192k,af_44100',
            BxDolCloudinaryTranscoder::conversion('applyFilter_Mp3', ['audio_bitrate' => '192'])['transformation']);
        $this->assertSame(['format' => 'mp4', 'transformation' =>
            'c_scale,h_720,vc_h264,ac_aac,af_44100,br_av:video_(value_1536k);audio_(value_128k)'],
            BxDolCloudinaryTranscoder::conversion('applyFilter_Mp4', [
                'force_type' => 'mp4', 'h' => '720', 'video_bitrate' => '1536',
            ]));
        $this->assertSame(['format' => 'webm', 'transformation' =>
            'c_scale,w_640,h_480,af_44100,br_av:video_(value_512k);audio_(value_96k)'],
            BxDolCloudinaryTranscoder::conversion('applyFilter_Webm', ['w' => 640, 'h' => 480, 'audio_bitrate' => 96]));
        $this->assertStringContainsString('h_360', BxDolCloudinaryTranscoder::conversion('applyFilter_Mp4', [])['transformation']);
    }

    public function testExtensionOptionsAndUnrecognizedRulesStayLocal(): void
    {
        foreach ([['ffmpeg_options' => ['ar' => 22050]], ['h' => 0], ['w' => []], ['video_bitrate' => '512k'],
            ['force_type' => 'webm'], ['quality' => 80], ['h' => '720,c_fill']] as $params)
            $this->assertNull(BxDolCloudinaryTranscoder::conversion('applyFilter_Mp4', $params));

        $this->assertNull(BxDolCloudinaryTranscoder::conversion('applyFilter_Poster', []));
        $this->assertNull(BxDolCloudinaryTranscoder::conversion('applyFilter_Mp3', ['h' => 480]));
    }
}
