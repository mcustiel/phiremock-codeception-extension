<?php

class BasicTestCest
{
    // tests
    public function phiremockServesCommittedExpectations(AcceptanceTester $I)
    {
        $I->sendGET('/__phiremock/expectations');
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson([
            'request' => [
                'method' => 'GET',
                'url' => [
                    'isEqualTo' => '/__acceptance__/unique-expectation',
                ],
            ],
        ]);

        $I->sendGET('/__acceptance__/unique-expectation');
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson([
            'source' => 'committed-expectations',
        ]);
        $I->seeHttpHeader('Content-Type', 'application/json');
    }
}
