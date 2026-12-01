<?php

namespace Zan\CommonBundle\Tests\Util;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Zan\CommonBundle\Util\RequestUtils;

class RequestUtilsTest extends TestCase
{
    public function testGetParametersFromSymfonyRequest(): void
    {
        $hadQueryString = array_key_exists('QUERY_STRING', $_SERVER);
        $original = $_SERVER['QUERY_STRING'] ?? null;
        unset($_SERVER['QUERY_STRING']);

        try {
            $request = Request::create('/?name=hello%20world&fields=one&fields=two');
            self::assertSame([
                'name' => 'hello world',
                'fields' => ['one', 'two'],
            ], RequestUtils::getParameters($request));
        } finally {
            if ($hadQueryString) {
                $_SERVER['QUERY_STRING'] = $original;
            }
        }
    }

    public function testGetParametersFromEmptyRequest(): void
    {
        $hadQueryString = array_key_exists('QUERY_STRING', $_SERVER);
        $original = $_SERVER['QUERY_STRING'] ?? null;
        unset($_SERVER['QUERY_STRING']);

        try {
            self::assertSame([], RequestUtils::getParameters(Request::create('/')));
        } finally {
            if ($hadQueryString) {
                $_SERVER['QUERY_STRING'] = $original;
            }
        }
    }

    public function testRequestQueryIsIndependentOfServerGlobals(): void
    {
        $hadQueryString = array_key_exists('QUERY_STRING', $_SERVER);
        $original = $_SERVER['QUERY_STRING'] ?? null;
        $_SERVER['QUERY_STRING'] = 'fields=unrelated';

        try {
            $request = Request::create('/?fields=one&fields=two');
            self::assertSame(['fields' => ['one', 'two']], RequestUtils::getParameters($request));
            self::assertSame([], RequestUtils::getParameters(Request::create('/')));
        } finally {
            if ($hadQueryString) {
                $_SERVER['QUERY_STRING'] = $original;
            } else {
                unset($_SERVER['QUERY_STRING']);
            }
        }
    }

    public function testGetParametersBasic()
    {
        $params = RequestUtils::getParametersFromQueryString('name1=val1&name2=val2');

        $this->assertCount(2, $params);
        $this->assertEquals('val1', $params['name1']);
        $this->assertEquals('val2', $params['name2']);
    }

    /**
     * Verifies that query strings like arrVal=one&arrVal=two return arrVal as an array
     */
    public function testGetParametersCgiArraySyntax()
    {
        $params = RequestUtils::getParametersFromQueryString('name1=val1&arrVal=one&arrVal=two');

        $this->assertCount(2, $params);
        $this->assertEquals('val1', $params['name1']);

        $this->assertIsArray($params['arrVal']);
        $this->assertEquals('one', $params['arrVal'][0]);
        $this->assertEquals('two', $params['arrVal'][1]);
    }

    /**
     * Verifies that query strings like arrVal=one&arrVal=two work if one of the names appears in the value
     */
    public function testGetParametersCgiArrayParamInData()
    {
        $params = RequestUtils::getParametersFromQueryString('name1=val1&arrVal=one&arrVal=arrVal');

        $this->assertCount(2, $params);
        $this->assertEquals('val1', $params['name1']);

        $this->assertIsArray($params['arrVal']);
        $this->assertEquals('one', $params['arrVal'][0]);
        $this->assertEquals('arrVal', $params['arrVal'][1]);
    }

    public function testGetParametersPreservesPhpArraySyntax(): void
    {
        self::assertSame(
            ['fields' => ['one', 'two']],
            RequestUtils::getParametersFromQueryString('fields[]=one&fields[]=two')
        );
    }

    public function testGetParametersPreservesEncodedPhpArraySyntax(): void
    {
        self::assertSame(
            ['fields' => ['one', 'two']],
            RequestUtils::getParametersFromQueryString('fields%5B%5D=one&fields%5B%5D=two')
        );
    }

    public function testGetParametersPreservesRepeatedValuesAfterBareFlag(): void
    {
        self::assertSame(
            ['flag' => '', 'fields' => ['one', 'two']],
            RequestUtils::getParametersFromQueryString('flag&fields=one&fields=two')
        );
    }
}
