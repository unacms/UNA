<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Studio > Agents: the logs of an agent and the data of a vector store are grids of one agent or store, whose id comes
 * with the grid's requests in bp. The grid takes that id as a number and no other marker from bp.
 */
#[Group('integration')]
class StudioAgentsGridMarkersTest extends BxDolIntegrationTestCase
{
    protected $_aGetBackup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->_aGetBackup = $_GET;
    }

    protected function tearDown(): void
    {
        $_GET = $this->_aGetBackup ?? [];
        parent::tearDown();
    }

    /**
     * The grid's markers, made from its object as getObjectInstance makes it, without the operator check that comes
     * after.
     */
    protected function markers(string $sObject, array $aBrowseParams): array
    {
        $_GET['bp'] = urlencode(json_encode($aBrowseParams));

        $aObject = BxDolGridQuery::getGridObject($sObject);
        $this->assertNotEmpty($aObject, $sObject);
        $oGrid = new $aObject['override_class_name']($aObject, BxDolStudioTemplate::getInstance());

        return (array)$this->bxGetProtected($oGrid, '_aMarkers', BxDolGrid::class);
    }

    public function testIdIsANumber(): void
    {
        foreach (['sys_studio_agents_logs' => 'agent_id', 'sys_studio_agents_vector_store_data' => 'vector_store_id'] as $sObject => $sKey) {
            $aMarkers = $this->markers($sObject, [$sKey => '12abc', 'other' => 'value']);

            $this->assertSame(12, $aMarkers[$sKey], $sObject);
            $this->assertArrayNotHasKey('other', $aMarkers, $sObject);

            $this->assertSame(0, $this->markers($sObject, ['other' => 'value'])[$sKey], $sObject);
        }
    }
}
