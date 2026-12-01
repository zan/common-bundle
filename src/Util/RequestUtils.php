<?php


namespace Zan\CommonBundle\Util;


use Symfony\Component\HttpFoundation\Request;

class RequestUtils
{
    /**
     * Returns the parameters in the query string of $request as an array
     *
     * See getParametersFromQueryString() for more details on why this exists
     *
     * @return mixed[]
     */
    public static function getParameters(Request $request): array
    {
        // getQueryString() normalizes parameters and discards repeated names.
        // Read the raw query from this request, including for subrequests and CLI tests.
        $queryString = $request->server->getString('QUERY_STRING');

        return static::getParametersFromQueryString($queryString);
    }

    /**
     * Parses parameters from a query string and adds support for cgi-style arrays (represented by repeated names)
     *
     * For example, ?myVal=one&myVal=two should parse as myVal being an array with two elements ['one', 'two']
     *
     * By default, PHP parses myVal as a string with value 'two'
     *
     * @return mixed[]
     */
    public static function getParametersFromQueryString(string $queryString): array
    {
        // Special case: PHP does not support standard CGI array syntax:
        //      http://example.com?fields=one&fields=two&fields=three
        //      Should parse as 'fields' having a value of ['one', 'two', 'three']
        //      Instead, you end up with 'fields' having a value of 'three' (the last element in the array)
        //
        // To work around this, detect duplicates in the array and replace them with
        // PHP array syntax
        //
        //      http://example.com?fields=one&fields=two&fields=three
        //      becomes
        //      http://example.com?fields[]=one&fields[]=two&fields[]=three

        $toFix = array_fill_keys(static::getToFix($queryString), true);
        $parameters = explode('&', $queryString);
        foreach ($parameters as $index => $parameter) {
            $parts = explode('=', $parameter, 2);
            if (isset($parts[1], $toFix[$parts[0]])) {
                $parameters[$index] = $parts[0] . '[]=' . $parts[1];
            }
        }

        $fixedParams = [];
        parse_str(implode('&', $parameters), $fixedParams);

        return $fixedParams;
    }

    /**
     * Finds repeated parameter names that need PHP array syntax.
     *
     * @return array<string>
     */
    protected static function getToFix(string $queryString): array
    {
        $seenNames = [];
        $toFix = [];

        foreach (explode('&', $queryString) as $parameter) {
            $parts = explode('=', $parameter, 2);
            $name = $parts[0];

            // Let parse_str handle bare flags and explicit PHP bracket syntax.
            if (!isset($parts[1]) || str_contains(urldecode($name), '[')) {
                continue;
            }

            if (isset($seenNames[$name])) {
                $toFix[] = $name;
            }
            $seenNames[$name] = true;
        }

        return $toFix;
    }
}
