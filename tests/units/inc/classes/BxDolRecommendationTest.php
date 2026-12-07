<?php

/**
 * Unit tests for BxDolRecommendation connection filtering and BxDolRecommendationQuery exclusion SQL:
 * mutual-connection recommendations exclude connections in both directions (including pending requests),
 * while one-way recommendations only exclude outgoing connections.
 */
class BxDolRecommendationTest extends BxDolTestCase
{
    private function makeRecommendation(): BxDolRecommendation
    {
        return (new ReflectionClass(BxDolRecommendation::class))->newInstanceWithoutConstructor();
    }

    private function makeQuery(array $aObject): BxDolRecommendationQuery
    {
        $oQuery = new BxDolRecommendationQuery();
        $oQuery->init($aObject);
        return $oQuery;
    }

    public function testIsConnectedForMutualChecksBothDirections(): void
    {
        $oRec = $this->makeRecommendation();

        // Outgoing connection or pending request (viewer -> other)
        $oOutgoing = $this->createStub(BxDolConnection::class);
        $oOutgoing->method('getType')->willReturn(BX_CONNECTIONS_TYPE_MUTUAL);
        $oOutgoing->method('isConnected')->willReturnCallback(fn($iA, $iB) => $iA === 10 && $iB === 20);

        $this->assertTrue($this->bxCallProtected($oRec, '_isConnected', $oOutgoing, 10, 20));
        $this->assertTrue($this->bxCallProtected($oRec, '_isConnected', $oOutgoing, 20, 10), 'Incoming pending request must also count as connected for mutual recommendations.');
        $this->assertFalse($this->bxCallProtected($oRec, '_isConnected', $oOutgoing, 10, 30));
    }

    public function testIsConnectedForOneWayChecksOutgoingOnly(): void
    {
        $oRec = $this->makeRecommendation();

        $oOneWay = $this->createStub(BxDolConnection::class);
        $oOneWay->method('getType')->willReturn(BX_CONNECTIONS_TYPE_ONE_WAY);
        $oOneWay->method('isConnected')->willReturnCallback(fn($iA, $iB) => $iA === 20 && $iB === 10);

        // 20 follows 10: 10 should still be able to receive 20 as a follow suggestion,
        // while 20 must not receive 10 again.
        $this->assertFalse($this->bxCallProtected($oRec, '_isConnected', $oOneWay, 10, 20));
        $this->assertTrue($this->bxCallProtected($oRec, '_isConnected', $oOneWay, 20, 10));
    }

    public function testIsConnectedHandlesMissingConnection(): void
    {
        $oRec = $this->makeRecommendation();
        $this->assertFalse($this->bxCallProtected($oRec, '_isConnected', false, 10, 20));
        $this->assertFalse($this->bxCallProtected($oRec, '_isConnected', null, 10, 20));
    }

    public function testConnectedExclusionWhereForMutualIncludesBothDirections(): void
    {
        $oQuery = $this->makeQuery(['connection' => 'sys_profiles_friends']);
        $sWhere = $this->bxCallProtected($oQuery, '_getConnectedExclusionWhere');

        $this->assertStringContainsString('`sys_profiles_conn_friends` AS `co`', $sWhere);
        $this->assertStringContainsString('`co`.`initiator` = `d`.`profile_id` AND `co`.`content` = `d`.`item_id`', $sWhere);
        $this->assertStringContainsString('`sys_profiles_conn_friends` AS `ci`', $sWhere);
        $this->assertStringContainsString('`ci`.`initiator` = `d`.`item_id` AND `ci`.`content` = `d`.`profile_id`', $sWhere);
    }

    public function testConnectedExclusionWhereForOneWayChecksOutgoingOnly(): void
    {
        $oQuery = $this->makeQuery(['connection' => 'sys_profiles_subscriptions']);
        $sWhere = $this->bxCallProtected($oQuery, '_getConnectedExclusionWhere');

        $this->assertStringContainsString('`sys_profiles_conn_subscriptions` AS `co`', $sWhere);
        $this->assertStringContainsString('`co`.`initiator` = `d`.`profile_id` AND `co`.`content` = `d`.`item_id`', $sWhere);
        $this->assertStringNotContainsString('AS `ci`', $sWhere);
    }

    public function testConnectedExclusionWhereIsEmptyWithoutConnection(): void
    {
        $oQuery = $this->makeQuery(['connection' => '']);
        $this->assertSame('', $this->bxCallProtected($oQuery, '_getConnectedExclusionWhere'));
    }
}
