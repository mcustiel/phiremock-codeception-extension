<?php

class SecurePhiremockCest
{
    // tests
    public function phiremockIsRunningOverHttps(AcceptanceTester $I)
    {
        $I->sendGET('/__phiremock/expectations');
        $I->seeResponseCodeIs(200);
    }
}
