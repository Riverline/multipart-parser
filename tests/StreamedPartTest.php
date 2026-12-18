<?php

/*
 * This file is part of the MultiPartParser package.
 *
 * (c) Romain Cambien <romain@cambien.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Riverline\MultiPartParser;

use PHPUnit\Framework\TestCase;

/**
 * Class StreamedPartTest
 */
class StreamedPartTest extends TestCase
{
    /**
     * Test a multipart with invalid stream resource
     */
    public function testInvalidStreamResource()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Input is not a stream");
        new StreamedPart('invalid stream resource');
    }

    /**
     * Test a multipart document without boundary header
     */
    public function testNoBoundaryPart()
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage("Can't find boundary in content type");
        new StreamedPart(fopen(__DIR__ . '/_data/no_boundary.txt', 'r'));
    }

    /**
     * Test a multipart document without first boundary
     */
    public function testNoFirstBoundaryPart()
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage("Can't find multi-part content");
        new StreamedPart(fopen(__DIR__ . '/_data/no_first_boundary.txt', 'r'));
    }

    /**
     * Test a multipart document without last boundary
     */
    public function testNoLastBoundaryPart()
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage("Can't find multi-part content");
        new StreamedPart(fopen(__DIR__ . '/_data/no_last_boundary.txt', 'r'));
    }

    /**
     * Test a document without multipart
     */
    public function testNoMultiPart()
    {
        $part = new StreamedPart(fopen(__DIR__ . '/_data/no_multipart.txt', 'r'));

        self::assertFalse($part->isMultiPart());
        self::assertEquals('bar', $part->getBody());
        self::assertEquals(array(
            'user-agent' => 'curl/7.21.2 (x86_64-apple-darwin)',
            'host' => 'localhost:8080',
            'accept' => '*/*',
            'expect' => '100-continue',
            'content-type' => 'text/plain',
        ), $part->getHeaders());
    }

    /**
     * Test that is not possible to get a body for a multi part document
     */
    public function testCantGetBodyForAMultiPartMessage()
    {
        $part = new StreamedPart(fopen(__DIR__ . '/_data/simple_multipart.txt', 'rb'));

        self::assertTrue($part->isMultiPart());

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage("MultiPart content, there aren't body");
        $part->getBody();
    }

    /**
     * Test multipart without new line at the end
     */
    public function testNoNewLineAtTheEndOfTheParts()
    {
        $content = "Content-Type: multipart/related; boundary=delimiter\r\n".
            "\r\n" .
            "--delimiter\r\n" .
            "Content-Type:mime/type\r\n" .
            "\r\n" .
            "Content\r\n" .
            "--delimiter--";


        $stream = fopen('php://temp', 'rw');
        fwrite($stream, $content);
        rewind($stream);

        $part = new StreamedPart($stream);
          /** @var Part[] $parts */
        $parts = $part->getParts();
        self::assertEquals('Content', $parts[0]->getBody());

    }

    /**
     * Test multipart without new line at the end
     */
    public function testNoNewLineAtTheEndOfThePartsWhenNewLineIsOneCharacterLong()
    {
        $content = "Content-Type: multipart/related; boundary=delimiter\n".
            "\n" .
            "--delimiter\n" .
            "Content-Type:mime/type\n" .
            "\n" .
            "Content\n" .
            "--delimiter--";


        $stream = fopen('php://temp', 'rw');
        fwrite($stream, $content);
        rewind($stream);

        $part = new StreamedPart($stream);
        /** @var Part[] $parts */
        $parts = $part->getParts();
        self::assertEquals('Content', $parts[0]->getBody());
    }

    /**
     * Test that is not possible to get parts for a not multi part document
     */
    public function testCantGetPartsForANotMultiPartMessage()
    {
        $part = new StreamedPart(fopen(__DIR__ . '/_data/no_multipart.txt', 'r'));

        self::assertFalse($part->isMultiPart());

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage("Not MultiPart content, there aren't any parts");
        $part->getParts();
    }

    /**
     * Test a simple multipart document
     */
    public function testSimpleMultiPart()
    {
        $part = new StreamedPart(fopen(__DIR__ . '/_data/simple_multipart.txt', 'rb'));

        self::assertTrue($part->isMultiPart());
        self::assertCount(3, $part->getParts());

        /** @var Part[] $parts */
        $parts = $part->getParts();

        self::assertEquals('image/png', $parts[0]->getMimeType());
        self::assertEquals(
            "\x89\x50\x4e\x47\x0d\x0a\x1a\x0a\x00\x00\x00\x0d\x49\x48\x44\x52\x00\x00\x00\x01\x00\x00\x00\x01\x08\x06\x00\x00\x00\x1f\x15\xc4\x89\x00\x00\x00\x0a\x49\x44\x41\x54\x78\x9c\x63\x00\x01\x00\x00\x05\x00\x01",
            $parts[0]->getBody()
        );
        self::assertEquals('bar', $parts[1]->getBody());
        self::assertEquals('rfc', $parts[2]->getBody());
    }

    /**
     * Test multi line header
     */
    public function testMultiLineHeader()
    {
        $part = new StreamedPart(fopen(__DIR__ . '/_data/simple_multipart.txt', 'rb'));

        self::assertEquals('line one line two with space line three with tab', $part->getHeader('X-Multi-Line'));
    }

    /**
     * Test filter by name on a simple multipart document
     */
    public function testFilterByName()
    {
        $part = new StreamedPart(fopen(__DIR__ . '/_data/simple_multipart.txt', 'rb'));

        self::assertCount(1, $part->getPartsByName('foo'));
    }

    /**
     * Test correct part content (e.g. \r of separator not part of body)
     */
    public function testPartContent()
    {
        $part = new StreamedPart(fopen(__DIR__ . '/_data/simple_multipart.txt', 'rb'));

        $foo = $part->getPartsByName('foo');

        self::assertEquals("bar", $foo[0]->getBody());
    }

    /**
     * Test RFC 5987 encoded header
     */
    public function testRFC5987Header()
    {
        $part = new StreamedPart(fopen(__DIR__ . '/_data/simple_multipart.txt', 'rb'));

        $parts = $part->getParts();
        $header = $parts[2]->getHeader('Content-Disposition');

        self::assertEquals('£ rates', StreamedPart::getHeaderOption($header, 'text1'));
        self::assertEquals('£ and € rates', StreamedPart::getHeaderOption($header, 'text2'));
    }

    /**
     * Test header helpers
     */
    public function testHeaderHelpers()
    {
        $part = new StreamedPart(fopen(__DIR__ . '/_data/simple_multipart.txt', 'rb'));

        $parts = $part->getParts();
        $header = $parts[1]->getHeader('Content-Disposition');

        self::assertEquals('form-data', StreamedPart::getHeaderValue($header));
        self::assertEquals('foo', StreamedPart::getHeaderOption($header, 'name'));
    }

    /**
     * Test reading headers with very long values that could cause a DoS or DoW
     */
    public function testInvalidHeadersAreRejected()
    {
        $content = "Content-Type: multipart/form-data; boundary=a\n".
            "\n" .
            "--a\n" .
            "Content-Disposition: form-data; name=\"0\";\n" .
            "Content-Type: ; *=auto''" . str_repeat('a', 10000) .
            "\r\n\r\n\r\n--a--\r\n";
        $stream = fopen('php://temp', 'rw');
        fwrite($stream, $content);
        rewind($stream);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Malformed header: header value is too long');
        new StreamedPart($stream);
    }

    /**
     * Test file helper
     */
    public function testFileHelper()
    {
        $part = new StreamedPart(fopen(__DIR__ . '/_data/simple_multipart.txt', 'rb'));

        $parts = $part->getParts();

        self::assertTrue($parts[0]->isFile());
        self::assertEquals('a.png', $parts[0]->getFileName());
    }


    /**
     * Test a nested multipart document
     */
    public function testNestedMultiPart()
    {
        $part = new StreamedPart(fopen(__DIR__ . '/_data/nested_multipart.txt', 'r'));

        self::assertTrue($part->isMultiPart());

        $parts = $part->getParts();

        self::assertTrue($parts[0]->isMultiPart());
    }

    /**
     * Test a email document with base64 encoding
     */
    public function testEmailBase64()
    {
        $part = new StreamedPart(fopen(__DIR__ . '/_data/email_base64.txt', 'r'));

        self::assertTrue($part->isMultiPart());
        self::assertEquals('This is thé subject', $part->getHeader('Subject'));

        /** @var Part[] $parts */
        $parts = $part->getParts();

        self::assertEquals('This is the content', $parts[0]->getBody());
        self::assertEquals('This is the côntént', $parts[1]->getBody());
    }

    /**
     * Test binary file with base64 encoding
     */
    public function testBase64WithOctetStream()
    {
        $part = new StreamedPart(fopen(__DIR__ . '/_data/binary_base64.txt', 'r'));

        self::assertTrue($part->isMultiPart());

        /** @var Part[] $parts */
        $parts = $part->getParts();

        self::assertCount(2, $parts);
        self::assertEquals('bar', $parts[0]->getBody());
        self::assertEquals('test.bin', $parts[1]->getFileName());
        self::assertEquals(hex2bin('6566ffff'), $parts[1]->getBody());
    }

    /**
     * Test a quoted printable decoding
     */
    public function testQuotedPrintable()
    {
        $part = new StreamedPart(fopen(__DIR__ . '/_data/quoted_printable.txt', 'r'));

        self::assertTrue($part->isMultiPart());
        self::assertEquals('mûltîpàrt', $part->getHeader('Subject'));

        /** @var Part[] $parts */
        $parts = $part->getParts();

        self::assertEquals('This is the content', $parts[0]->getBody());
        self::assertEquals('This is the côntént', $parts[1]->getBody());
    }

    /**
     * Test capitalized content type like "Multipart/Related"
     */
    public function testCapitalized()
    {
        $part = new StreamedPart(fopen(__DIR__ . '/_data/capitalized_multipart.txt', 'r'));

        self::assertTrue($part->isMultiPart());
    }

    /**
     * Test multipart with missing Content-Type header in parts (PHP 8.4 compatibility)
     * This reproduces the scenario where text form fields don't include Content-Type headers
     */
    public function testMissingContentTypeHeader()
    {
        // Create multipart content similar to standard browser form submissions
        $content = "Content-Type: multipart/form-data; boundary=----WebKitFormBoundary\r\n";
        $content .= "\r\n";
        $content .= "------WebKitFormBoundary\r\n";
        $content .= "Content-Disposition: form-data; name=\"title\"\r\n";
        $content .= "\r\n";
        $content .= "Hello World\r\n";
        $content .= "------WebKitFormBoundary\r\n";
        $content .= "Content-Disposition: form-data; name=\"description\"\r\n";
        $content .= "\r\n";
        $content .= "Test description\r\n";
        $content .= "------WebKitFormBoundary\r\n";
        $content .= "Content-Disposition: form-data; name=\"image\"; filename=\"photo.png\"\r\n";
        $content .= "Content-Type: image/png\r\n";
        $content .= "\r\n";
        $content .= "image data\r\n";
        $content .= "------WebKitFormBoundary--\r\n";

        $stream = fopen('php://temp', 'rw');
        fwrite($stream, $content);
        rewind($stream);

        $part = new StreamedPart($stream);

        self::assertTrue($part->isMultiPart());
        self::assertCount(3, $part->getParts());

        $parts = $part->getParts();

        // First part without Content-Type header should work without errors
        self::assertEquals('title', $parts[0]->getName());
        self::assertEquals('Hello World', $parts[0]->getBody());

        // Second part without Content-Type header should also work
        self::assertEquals('description', $parts[1]->getName());
        self::assertEquals('Test description', $parts[1]->getBody());

        // Third part with Content-Type header should work as before
        self::assertEquals('image', $parts[2]->getName());
        self::assertTrue($parts[2]->isFile());
        self::assertEquals('image/png', $parts[2]->getMimeType());
        self::assertEquals('image data', $parts[2]->getBody());
    }

    /**
     * @param string $headers
     *
     * @return StreamedPart
     */
    private function createPartFromHeaders($headers)
    {
        $stream = fopen('php://temp', 'rw');
        fwrite($stream, $headers."\r\n\r\nContent");
        rewind($stream);

        return new StreamedPart($stream);
    }

    /**
     * Test raw UTF-8 in headers, it's how browsers send non-ASCII names ( RFC 7578 )
     */
    public function testRawUtf8Header()
    {
        $part = $this->createPartFromHeaders(
            "Content-Disposition: form-data; name=\"prénom\"; filename=\"日本語 résumé.png\""
        );

        self::assertEquals('prénom', $part->getName());
        self::assertEquals('日本語 résumé.png', $part->getFileName());
    }

    /**
     * Test raw UTF-8 next to an encoded-word
     */
    public function testRawUtf8NextToEncodedWord()
    {
        $part = $this->createPartFromHeaders("Subject: =?UTF-8?B?w6l0w6k=?= et été");

        self::assertEquals('été et été', $part->getHeader('Subject'));
    }

    /**
     * Test encoded-words decoding ( RFC 2047 )
     */
    public function testEncodedWords()
    {
        $part = $this->createPartFromHeaders(
            "X-Latin1: =?ISO-8859-1?Q?caf=E9_cr=E8me?=\r\n".
            "X-Lowercase: =?utf-8?q?caf=c3=a9?=\r\n".
            "X-Mime-Name: =?Shift_JIS?B?k/qWe4zq?=\r\n".
            "X-In-Quotes: attachment; filename=\"=?UTF-8?B?w6l0w6kucGRm?=\"\r\n".
            "X-Separated: =?UTF-8?Q?a?= - =?UTF-8?Q?b?="
        );

        self::assertEquals('café crème', $part->getHeader('X-Latin1'));
        self::assertEquals('café', $part->getHeader('X-Lowercase'));
        self::assertEquals('日本語', $part->getHeader('X-Mime-Name'));
        self::assertEquals('attachment; filename="été.pdf"', $part->getHeader('X-In-Quotes'));
        self::assertEquals('a - b', $part->getHeader('X-Separated'));
    }

    /**
     * Test malformed encoded-words, decoded as tolerantly as mb_decode_mimeheader() on PHP >= 8.3
     */
    public function testMalformedEncodedWords()
    {
        $values = array(
            'X-Language' => array('=?UTF-8*fr?Q?=C3=A9t=C3=A9?=', 'été'),
            'X-Missing-Padding' => array('=?UTF-8?B?w6l0w6k?=', 'été'),
            'X-Spaces-Q' => array('=?UTF-8?Q?caf=C3=A9 cr=C3=A8me?=', 'café crème'),
            'X-Spaces-B' => array('=?UTF-8?B?w6l0 w6k=?=', 'été'),
            'X-Question-Mark' => array('=?UTF-8?Q?what?_ok?=', 'what? ok'),
            'X-Unclosed' => array('=?UTF-8?Q?abc', 'abc'),
            'X-Adjacent' => array('=?UTF-8?Q?a?= =?UTF-8?Q?b?=', 'a b'),
            'X-Unknown-Charset' => array('=?x-unknown?Q?abc?=', '=?x-unknown?Q?abc?='),
            'X-Not-Charset' => array('=?base64?Q?abc?=', '=?base64?Q?abc?='),
            'X-Not-Encoded' => array('a=?b', 'a=?b'),
        );

        $headers = '';
        foreach ($values as $key => $value) {
            $headers .= "$key: {$value[0]}\r\n";
        }
        $part = $this->createPartFromHeaders(rtrim($headers));

        foreach ($values as $key => $value) {
            self::assertEquals($value[1], $part->getHeader($key), $key);
        }
    }

    /**
     * Test that header values are always valid UTF-8 and bare CR are replaced
     */
    public function testHeadersSanitization()
    {
        $part = $this->createPartFromHeaders(
            "X-Invalid-Utf8: caf\xE9\r\n".
            "X-Bare-Cr: a\rb"
        );

        self::assertEquals('caf?', $part->getHeader('X-Invalid-Utf8'));
        self::assertEquals('a b', $part->getHeader('X-Bare-Cr'));
    }

    /**
     * @param string $headers
     * @param string $body
     *
     * @return StreamedPart
     */
    private function createPartWithBody($headers, $body)
    {
        $stream = fopen('php://temp', 'rw');
        fwrite($stream, $headers."\r\n\r\n".$body);
        rewind($stream);

        return new StreamedPart($stream);
    }

    /**
     * Test that binary bodies are never charset converted, whatever their Content-Type
     * ( a detect order that matches any bytes, so a detection would always corrupt them )
     */
    public function testBinaryBodyNotConverted()
    {
        $binary = "\xE9\xFF\x00abc";

        $detectOrder = mb_detect_order();
        mb_detect_order(array('ISO-8859-1'));
        try {
            foreach (array('image/png', 'application/pdf', 'application/octet-stream; name="a.bin"') as $contentType) {
                $part = $this->createPartWithBody(
                    "Content-Type: $contentType\r\nContent-Transfer-Encoding: base64",
                    base64_encode($binary)
                );

                self::assertTrue($binary === $part->getBody(), $contentType);
            }
        } finally {
            mb_detect_order($detectOrder);
        }
    }

    /**
     * Test that text bodies are still converted
     */
    public function testTextBodyConverted()
    {
        $part = $this->createPartWithBody(
            "Content-Type: text/plain; charset=ISO-8859-1\r\nContent-Transfer-Encoding: quoted-printable",
            'caf=E9'
        );
        self::assertEquals('café', $part->getBody());

        // Malformed Content-Type are still considered as text: the charset is detected
        // ( detection results vary with PHP versions, so use a detect order that always matches )
        $detectOrder = mb_detect_order();
        mb_detect_order(array('ISO-8859-1'));
        try {
            $part = $this->createPartWithBody("Content-Type: text\r\nContent-Transfer-Encoding: 8bit", "caf\xE9");
            self::assertEquals('café', $part->getBody());
        } finally {
            mb_detect_order($detectOrder);
        }

        // A declared charset is used whatever the Content-Type
        $part = $this->createPartWithBody(
            "Content-Type: application/json; charset=ISO-8859-1\r\nContent-Transfer-Encoding: base64",
            base64_encode("\"caf\xE9\"")
        );
        self::assertEquals('"café"', $part->getBody());
    }

    /**
     * Test that an unsupported charset doesn't throw
     */
    public function testUnsupportedCharset()
    {
        $part = $this->createPartWithBody(
            "Content-Type: text/plain; charset=x-unknown\r\nContent-Transfer-Encoding: 8bit\r\n".
            "Content-Disposition: attachment; filename*=x-unknown''caf%E9.txt",
            'body'
        );

        self::assertEquals('body', $part->getBody());
        self::assertEquals('caf?.txt', $part->getFileName());
    }

    /**
     * Test quoted strings in header options
     */
    public function testQuotedHeaderOptions()
    {
        $header = 'form-data; name="a;b=c"; filename="say \"hi\".txt"; path="\\\\server\\share\\file.txt"; spaces=" x "';

        self::assertEquals('form-data', StreamedPart::getHeaderValue($header));
        self::assertEquals('a;b=c', StreamedPart::getHeaderOption($header, 'name'));
        self::assertEquals('say "hi".txt', StreamedPart::getHeaderOption($header, 'filename'));
        self::assertEquals('\\\\server\\share\\file.txt', StreamedPart::getHeaderOption($header, 'path'));
        // Spaces are trimmed as before
        self::assertEquals('x', StreamedPart::getHeaderOption($header, 'spaces'));
    }

    /**
     * Test malformed header options, parsed as before
     */
    public function testMalformedHeaderOptions()
    {
        // Unclosed quote
        $header = 'attachment; filename="abc; name=x';
        self::assertEquals(array('filename' => 'abc', 'name' => 'x'), StreamedPart::getHeaderOptions($header));

        // Windows path ending with a backslash
        $header = 'form-data; filename="C:\\dir\\"; name="f"';
        self::assertEquals(array('filename' => 'C:\\dir\\', 'name' => 'f'), StreamedPart::getHeaderOptions($header));

        // Garbage after a quoted string
        $header = 'attachment; filename="a.pdf" junk; name=x';
        self::assertEquals(array('filename' => 'a.pdf" junk', 'name' => 'x'), StreamedPart::getHeaderOptions($header));

        // Extended option without charset
        self::assertEquals('abc%20d', StreamedPart::getHeaderOption('attachment; filename*=abc%20d', 'filename'));
    }

    /**
     * Test case-insensitive header options
     */
    public function testCaseInsensitiveHeaderOptions()
    {
        $content = "Content-Type: multipart/mixed; BOUNDARY=X\r\n\r\n--X\r\n\r\nbody\r\n--X--\r\n";

        $stream = fopen('php://temp', 'rw');
        fwrite($stream, $content);
        rewind($stream);

        $part = new StreamedPart($stream);

        self::assertCount(1, $part->getParts());
        self::assertEquals('X', StreamedPart::getHeaderOption($part->getHeader('Content-Type'), 'Boundary'));
        // Options keep their original case
        self::assertEquals(array('BOUNDARY' => 'X'), StreamedPart::getHeaderOptions($part->getHeader('Content-Type')));
        self::assertEquals('text/plain', StreamedPart::getHeaderValue('text/plain ; charset=utf-8'));
    }

    /**
     * Test that extended options take precedence and RFC 2231 continuations
     */
    public function testExtendedHeaderOptions()
    {
        $before = "attachment; filename*=UTF-8''r%C3%A9sum%C3%A9.pdf; filename=\"resume.pdf\"";
        $after = "attachment; filename=\"resume.pdf\"; filename*=UTF-8''r%C3%A9sum%C3%A9.pdf";
        self::assertEquals('résumé.pdf', StreamedPart::getHeaderOption($before, 'filename'));
        self::assertEquals('résumé.pdf', StreamedPart::getHeaderOption($after, 'filename'));
        $mixedCase = "attachment; FileName*=UTF-8''r%C3%A9sum%C3%A9.pdf; filename=\"resume.pdf\"";
        self::assertEquals(array('FileName' => 'résumé.pdf'), StreamedPart::getHeaderOptions($mixedCase));

        $continuations = "attachment; filename*1*=%C3%A9_long; filename*0*=UTF-8'fr'tr%C3%A8s; filename*2=\" name.pdf\"";
        self::assertEquals('trèsé_long name.pdf', StreamedPart::getHeaderOption($continuations, 'filename'));
    }

    /**
     * @param string $contentType
     * @param string $body
     *
     * @return StreamedPart
     */
    private function createMultiPart($contentType, $body)
    {
        $stream = fopen('php://temp', 'rw');
        fwrite($stream, "Content-Type: $contentType\r\n\r\n".$body);
        rewind($stream);

        return new StreamedPart($stream);
    }

    /**
     * @param int $levels number of nested multipart levels, the root included
     *
     * @return string
     */
    private function createNestedBody($levels)
    {
        $head = $tail = '';
        for ($i = 0; $i < $levels - 1; $i++) {
            $head .= "--b$i\r\nContent-Type: multipart/mixed; boundary=b".($i + 1)."\r\n\r\n";
            $tail = "\r\n--b$i--".$tail;
        }
        $last = $levels - 1;

        return $head."--b$last\r\n\r\nx\r\n--b$last--".$tail;
    }

    /**
     * Test that only the line break before the separator is removed from the body
     */
    public function testBodyLineBreaksAreKept()
    {
        $bodies = array(
            '',
            "\r",
            "\n",
            "abc\r",
            "abc\n",
            "abc\r\n",
            "abc\n\r",
            "abc\r\r\r",
            // Lines are read by chunks of 8191 bytes, the final \r\n is split between two chunks
            str_repeat('x', 8190),
            str_repeat('x', 8189)."\r",
            str_repeat('x', 8191 + 8190),
            // Other positions around the end of the chunk
            str_repeat('x', 8189),
            str_repeat('x', 8191),
            str_repeat('x', 8190)."\r",
            str_repeat('x', 8192),
        );

        foreach ($bodies as $body) {
            $parts = $this->createMultiPart(
                'multipart/form-data; boundary=a',
                "--a\r\n\r\n".$body."\r\n--a\r\n\r\n".$body."\r\n--a--\r\n"
            )->getParts();

            self::assertCount(2, $parts);
            // Compared as hexadecimal to get readable failures
            self::assertSame(bin2hex($body), bin2hex($parts[0]->getBody()));
            self::assertSame(bin2hex($body), bin2hex($parts[1]->getBody()));
        }
    }

    /**
     * Test that a separator is only detected at the beginning of a line, even after a full chunk
     */
    public function testSeparatorInsideALine()
    {
        foreach (array('--a', '--a--') as $separator) {
            $body = str_repeat('x', 8191).$separator."\r\nend";
            $parts = $this->createMultiPart(
                'multipart/form-data; boundary=a',
                "--a\r\n\r\n".$body."\r\n--a--\r\n"
            )->getParts();

            self::assertCount(1, $parts);
            self::assertSame(bin2hex($body), bin2hex($parts[0]->getBody()));
        }
    }

    /**
     * Test that whitespace after a separator is ignored ( transport padding, RFC 2046 )
     */
    public function testWhitespaceAfterSeparator()
    {
        $parts = $this->createMultiPart(
            'multipart/form-data; boundary=a',
            "--a \t\r\n\r\none\r\n--a\t\r\n\r\ntwo \r\n--a-- \r\n"
        )->getParts();

        self::assertCount(2, $parts);
        self::assertSame('one', $parts[0]->getBody());
        self::assertSame('two ', $parts[1]->getBody());
    }

    /**
     * Test that adjacent separators don't copy the rest of the content for each of them
     */
    public function testAdjacentSeparators()
    {
        $part = $this->createMultiPart(
            'multipart/form-data; boundary=a',
            str_repeat("--a\r\n", 50000)."Content-Disposition: form-data; name=\"f\"\r\n\r\nx\r\n--a--"
        );

        $parts = $part->getParts();
        self::assertCount(1, $parts);
        self::assertEquals('f', $parts[0]->getName());
        self::assertEquals('x', $parts[0]->getBody());
        // The rest of the content used to be copied for each separator: hundreds of MB
        self::assertTrue(memory_get_peak_usage() < 64 * 1024 * 1024);
    }

    /**
     * Test the maximum number of parts, nested parts included
     */
    public function testMaxParts()
    {
        $parts = str_repeat("--a\r\nContent-Disposition: form-data; name=\"f\"\r\n\r\nx\r\n", StreamedPart::DEFAULT_MAX_PARTS);

        $part = $this->createMultiPart('multipart/form-data; boundary=a', $parts.'--a--');
        self::assertCount(StreamedPart::DEFAULT_MAX_PARTS, $part->getParts());

        try {
            $this->createMultiPart('multipart/form-data; boundary=a', $parts."--a\r\n\r\nx\r\n--a--");
            self::assertTrue(false, 'Too many parts should throw');
        } catch (LimitExceededException $e) {
            self::assertTrue($e instanceof \LogicException);
        }

        // Nested parts count too
        StreamedPart::setMaxParts(2);
        try {
            $this->createMultiPart('multipart/mixed; boundary=b0', $this->createNestedBody(3));
            self::assertTrue(false, 'Too many nested parts should throw');
        } catch (LimitExceededException $e) {
            self::assertEquals('Too many parts, the limit is 2', $e->getMessage());
        } finally {
            StreamedPart::setMaxParts(StreamedPart::DEFAULT_MAX_PARTS);
        }

        // The count is per content
        $part = $this->createMultiPart('multipart/form-data; boundary=a', $parts.'--a--');
        self::assertCount(StreamedPart::DEFAULT_MAX_PARTS, $part->getParts());
    }

    /**
     * Test the maximum number of nested multipart levels
     */
    public function testMaxDepth()
    {
        $part = $this->createMultiPart('multipart/mixed; boundary=b0', $this->createNestedBody(StreamedPart::DEFAULT_MAX_DEPTH));
        self::assertCount(1, $part->getParts());

        try {
            $this->createMultiPart('multipart/mixed; boundary=b0', $this->createNestedBody(StreamedPart::DEFAULT_MAX_DEPTH + 1));
            self::assertTrue(false, 'Too many nested levels should throw');
        } catch (LimitExceededException $e) {
            self::assertEquals('Too many nested multipart levels, the limit is 16', $e->getMessage());
        }

        // The depth is restored after an exception
        $part = $this->createMultiPart('multipart/mixed; boundary=b0', $this->createNestedBody(StreamedPart::DEFAULT_MAX_DEPTH));
        self::assertCount(1, $part->getParts());
    }

    /**
     * Test that limits can be removed
     */
    public function testNoLimits()
    {
        StreamedPart::setMaxParts(null);
        StreamedPart::setMaxDepth(null);
        try {
            $part = $this->createMultiPart('multipart/mixed; boundary=b0', $this->createNestedBody(StreamedPart::DEFAULT_MAX_DEPTH + 5));
            self::assertCount(1, $part->getParts());
        } finally {
            StreamedPart::setMaxParts(StreamedPart::DEFAULT_MAX_PARTS);
            StreamedPart::setMaxDepth(StreamedPart::DEFAULT_MAX_DEPTH);
        }
    }

}
