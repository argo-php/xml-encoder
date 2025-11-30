<?php

declare(strict_types=1);

namespace ArgoTest\Serializer\XmlEncoder;

use Argo\Serializer\Context\ContextBag;
use Argo\Serializer\Exception\DecodeException;
use Argo\Serializer\Exception\EncodeException;
use Argo\Serializer\XmlEncoder\Context\XmlEncoderContext;
use Argo\Serializer\XmlEncoder\XmlEncoder;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(XmlEncoder::class)]
class XmlEncoderTest extends TestCase
{
    private XmlEncoder $encoder;

    protected function setUp(): void
    {
        $this->encoder = new XmlEncoder();
    }

    public function testEncodeScalar()
    {
        $expected = <<<XML
<?xml version="1.0"?>
<response>foo</response>

XML;

        $this->assertEquals($expected, $this->encoder->encode('foo', 'xml'));
    }

    public function testEncodeArray()
    {
        $data = ['foo' => 'bar'];

        $expected = <<<XML
<?xml version="1.0"?>
<response><foo>bar</foo></response>

XML;

        $this->assertEquals($expected, $this->encoder->encode($data, 'xml'));
    }

    public function testEncodeEmptyArray()
    {
        $data = [];

        $expected = <<<XML
<?xml version="1.0"?>
<response/>

XML;

        $this->assertEquals($expected, $this->encoder->encode($data, 'xml'));
    }

    public function testDocTypeIsNotAllowed()
    {
        $this->expectException(DecodeException::class);
        $this->expectExceptionMessage('Document types are not allowed.');
        $this->encoder->decode('<?xml version="1.0"?><!DOCTYPE foo><foo></foo>', 'foo');
    }

    public function testAttributes()
    {
        $data = [
            'foo-bar' => [
                '@id' => 1,
                '@name' => 'Bar',
            ],
            'Foo' => [
                'Bar' => 'Test',
                '@Type' => 'test',
            ],
            'föo_bär' => 'a',
            'Bar' => [1, 2, 3],
            'a' => 'b',
            'scalars' => [
                '@bool-true' => true,
                '@bool-false' => false,
                '@int' => 3,
                '@float' => 3.4,
                '@sring' => 'a',
            ],
        ];
        $expected = '<?xml version="1.0"?>' . "\n"
            . '<response>'
            . '<foo-bar id="1" name="Bar"/>'
            . '<Foo Type="test"><Bar>Test</Bar></Foo>'
            . '<föo_bär>a</föo_bär>'
            . '<Bar>1</Bar>'
            . '<Bar>2</Bar>'
            . '<Bar>3</Bar>'
            . '<a>b</a>'
            . '<scalars bool-true="1" bool-false="0" int="3" float="3.4" sring="a"/>'
            . '</response>' . "\n";
        $this->assertEquals($expected, $this->encoder->encode($data, 'xml'));
    }

    public function testElementNameValid()
    {
        $data = [
            'foo-bar' => 'a',
            'foo_bar' => 'a',
            'föo_bär' => 'a',
        ];

        $expected = '<?xml version="1.0"?>' . "\n"
            . '<response>'
            . '<foo-bar>a</foo-bar>'
            . '<foo_bar>a</foo_bar>'
            . '<föo_bär>a</föo_bär>'
            . '</response>' . "\n";

        $this->assertEquals($expected, $this->encoder->encode($data, 'xml'));
    }

    public function testEncodeSimpleXML()
    {
        $array = ['person' => ['firstname' => 'Peter']];

        $expected = '<?xml version="1.0"?>' . "\n"
            . '<response><person><firstname>Peter</firstname></person></response>' . "\n";

        $this->assertEquals($expected, $this->encoder->encode($array, 'xml'));
    }

    public function testEncodeXmlAttributes()
    {
        $array = ['person' => ['firstname' => 'Peter']];

        $expected = '<?xml version="1.1" encoding="utf-8" standalone="yes"?>' . "\n"
            . '<response><person><firstname>Peter</firstname></person></response>' . "\n";

        $context = new ContextBag(
            new XmlEncoderContext(encoding: 'utf-8', standalone: true, version: '1.1'),
        );

        $this->assertSame($expected, $this->encoder->encode($array, 'xml', $context));
    }

    public function testEncodeRemovingEmptyTags()
    {
        $array = ['person' => ['firstname' => 'Peter', 'lastname' => null]];

        $expected = '<?xml version="1.0"?>' . "\n"
            . '<response><person><firstname>Peter</firstname></person></response>' . "\n";

        $context = new ContextBag(
            new XmlEncoderContext(removeEmptyTags: true),
        );

        $this->assertSame($expected, $this->encoder->encode($array, 'xml', $context));
    }

    public function testEncodeNotRemovingEmptyTags()
    {
        $array = ['person' => ['firstname' => 'Peter', 'lastname' => null]];

        $expected = '<?xml version="1.0"?>' . "\n"
            . '<response><person><firstname>Peter</firstname><lastname/></person></response>' . "\n";

        $this->assertSame($expected, $this->encoder->encode($array, 'xml'));
    }

    public function testContext()
    {
        $array = ['person' => ['name' => 'George Abitbol', 'age' => null]];
        $expected = <<<'XML'
<?xml version="1.0"?>
<response>
  <person>
    <name>George Abitbol</name>
    <age></age>
  </person>
</response>

XML;
        $context = new ContextBag(
            new XmlEncoderContext(saveOptions: \LIBXML_NOEMPTYTAG, formatOutput: true),
        );

        $this->assertSame($expected, $this->encoder->encode($array, 'xml', $context));
    }

    public function testEncodeScalarRootAttributes()
    {
        $array = [
            '#' => 'Paul',
            '@eye-color' => 'brown',
        ];

        $expected = '<?xml version="1.0"?>' . "\n"
            . '<response eye-color="brown">Paul</response>' . "\n";

        $this->assertEquals($expected, $this->encoder->encode($array, 'xml'));
    }

    public function testEncodeRootAttributes()
    {
        $array = [
            'firstname' => 'Paul',
            '@eye-color' => 'brown',
        ];

        $expected = '<?xml version="1.0"?>' . "\n"
            . '<response eye-color="brown"><firstname>Paul</firstname></response>' . "\n";

        $this->assertEquals($expected, $this->encoder->encode($array, 'xml'));
    }

    public function testEncodeCdataWrapping()
    {
        $array = [
            'firstname' => 'Paul & Martha <or Me>',
        ];

        $expected = '<?xml version="1.0"?>' . "\n"
            . '<response><firstname><![CDATA[Paul & Martha <or Me>]]></firstname></response>' . "\n";

        $this->assertEquals($expected, $this->encoder->encode($array, 'xml'));
    }

    public function testEnableCdataWrapping()
    {
        $array = [
            'firstname' => 'Paul & Martha <or Me>',
        ];

        $expected = '<?xml version="1.0"?>' . "\n"
            . '<response><firstname><![CDATA[Paul & Martha <or Me>]]></firstname></response>' . "\n";

        $context = new ContextBag(
            new XmlEncoderContext(CDataWrapping: true),
        );

        $this->assertEquals($expected, $this->encoder->encode($array, 'xml', $context));
    }

    public function testDisableCdataWrapping()
    {
        $array = [
            'firstname' => 'Paul & Martha <or Me>',
        ];

        $expected = '<?xml version="1.0"?>' . "\n"
            . '<response><firstname>Paul &amp; Martha &lt;or Me&gt;</firstname></response>' . "\n";

        $context = new ContextBag(
            new XmlEncoderContext(CDataWrapping: false),
        );

        $this->assertEquals($expected, $this->encoder->encode($array, 'xml', $context));
    }

    public function testEncodeScalarWithAttribute()
    {
        $array = [
            'person' => ['@eye-color' => 'brown', '#' => 'Peter'],
        ];

        $expected = '<?xml version="1.0"?>' . "\n"
            . '<response><person eye-color="brown">Peter</person></response>' . "\n";

        $this->assertEquals($expected, $this->encoder->encode($array, 'xml'));
    }

    public function testDecodeScalar()
    {
        $source = <<<XML
<?xml version="1.0"?>
<response>foo</response>
XML;

        $this->assertEquals('foo', $this->encoder->decode($source, 'xml'));
    }

    public function testDecodeBigDigitAttributes()
    {
        $source = <<<XML
<?xml version="1.0"?>
<document index="182077241760011681341821060401202210011000045913000000017100">Name</document>
XML;

        $this->assertEquals(
            (object) ['@index' => 182077241760011681341821060401202210011000045913000000017100, '#' => 'Name'],
            $this->encoder->decode($source, 'xml'),
        );
    }

    public function testDecodeNegativeIntAttribute()
    {
        $source = <<<XML
<?xml version="1.0"?>
<document index="-1234">Name</document>
XML;

        $this->assertEquals((object) ['@index' => -1234, '#' => 'Name'], $this->encoder->decode($source, 'xml'));
    }

    public function testDecodeFloatAttribute()
    {
        $source = <<<XML
<?xml version="1.0"?>
<document index="12.11">Name</document>
XML;

        $this->assertEquals((object) ['@index' => 12.11, '#' => 'Name'], $this->encoder->decode($source, 'xml'));
    }

    public function testDecodeNegativeFloatAttribute()
    {
        $source = <<<XML
<?xml version="1.0"?>
<document index="-12.11">Name</document>
XML;

        $this->assertEquals((object) ['@index' => -12.11, '#' => 'Name'], $this->encoder->decode($source, 'xml'));
    }

    public function testDecodeFloatAttributeWithZeroWholeNumber()
    {
        $source = <<<XML
<?xml version="1.0"?>
<document index="0.123">Name</document>
XML;

        $this->assertEquals((object) ['@index' => 0.123, '#' => 'Name'], $this->encoder->decode($source, 'xml'));
    }

    public function testNoTypeCastRootAttribute()
    {
        $source = <<<XML
<?xml version="1.0"?>
<document a="123"></document>
XML;
        $context = new ContextBag(
            new XmlEncoderContext(typeCastsAttributes: false),
        );

        $data = $this->encoder->decode($source, 'xml', $context);
        $expected = (object) [
            '@a' => '123',
            '#' => '',
        ];
        $this->assertEquals($expected, $data);
    }

    public function testNoTypeCastAttribute()
    {
        $source = <<<XML
<?xml version="1.0"?>
<document a="018" b="-12.11">
    <node a="018" b="-12.11"/>
</document>
XML;
        $context = new ContextBag(
            new XmlEncoderContext(typeCastsAttributes: false),
        );

        $expected = (object) [
            '@a' => '018',
            '@b' => '-12.11',
            '#' => (object) [
                'node' => (object) [
                    '@a' => '018',
                    '@b' => '-12.11',
                    '#' => '',
                ],
            ],
        ];
        $this->assertEquals($expected, $this->encoder->decode($source, 'xml', $context));
    }

    public function testDoesNotTypeCastStringsStartingWith0()
    {
        $source = <<<XML
<?xml version="1.0"?>
<document a="018"></document>
XML;

        $this->assertEquals((object) ['@a' => '018', '#' => ''], $this->encoder->decode($source, 'xml'));
    }

    public function testEncode()
    {
        $source = $this->getXmlSource();
        $obj = $this->getNormalizedData();

        $this->assertEquals($source, $this->encoder->encode($obj, 'xml'));
    }

    public function testEncodeWithNamespace()
    {
        $source = $this->getNamespacedXmlSource();
        $array = $this->getNamespacedArray();

        $this->assertEquals($source, $this->encoder->encode($array, 'xml'));
    }

    public function testEncodeSerializerXmlRootNodeNameOption()
    {
        $array = [
            'person' => ['@eye-color' => 'brown', '#' => 'Peter'],
        ];

        $context = new ContextBag(
            new XmlEncoderContext(rootNodeName: 'test'),
        );

        $expected = '<?xml version="1.0"?>' . "\n"
            . '<test><person eye-color="brown">Peter</person></test>' . "\n";

        $this->assertEquals($expected, $this->encoder->encode($array, 'xml', $context));
    }

    public function testDecode()
    {
        $source = $this->getXmlSource();
        $normalizedData = $this->getNormalizedData();

        $this->assertEquals($normalizedData, $this->encoder->decode($source, 'xml'));
    }

    public function testDecodeCdataWrapping()
    {
        $expected = (object) [
            'firstname' => 'Paul <or Me>',
        ];

        $xml = '<?xml version="1.0"?>' . "\n"
            . '<response><firstname><![CDATA[Paul <or Me>]]></firstname></response>' . "\n";

        $this->assertEquals($expected, $this->encoder->decode($xml, 'xml'));
    }

    public function testDecodeCdataWrappingAndWhitespace()
    {
        $expected = (object) [
            'firstname' => 'Paul <or Me>',
        ];

        $xml = '<?xml version="1.0"?>' . "\n"
            . '<response><firstname>' . "\n"
            . '<![CDATA[Paul <or Me>]]></firstname></response>' . "\n";

        $this->assertEquals($expected, $this->encoder->decode($xml, 'xml'));
    }

    public function testDecodeScalarWithAttribute()
    {
        $source = '<?xml version="1.0"?>' . "\n"
            . '<response><person eye-color="brown">Peter</person></response>' . "\n";

        $expected = (object) [
            'person' => (object) ['@eye-color' => 'brown', '#' => 'Peter'],
        ];

        $this->assertEquals($expected, $this->encoder->decode($source, 'xml'));
    }

    public function testDecodeScalarRootAttributes()
    {
        $source = '<?xml version="1.0"?>' . "\n"
            . '<person eye-color="brown">Peter</person>' . "\n";

        $expected = (object) [
            '#' => 'Peter',
            '@eye-color' => 'brown',
        ];

        $this->assertEquals($expected, $this->encoder->decode($source, 'xml'));
    }

    public function testDecodeRootAttributes()
    {
        $source = <<<XML
<?xml version="1.0"?>
<person eye-color="brown">
    <firstname>Peter</firstname>
    <lastname>Mac Calloway</lastname>
</person>
XML;

        $expected = (object) [
            '@eye-color' => 'brown',
            '#' => (object) [
                'firstname' => 'Peter',
                'lastname' => 'Mac Calloway',
            ],
        ];

        $this->assertEquals($expected, $this->encoder->decode($source, 'xml'));
    }

    public function testDecodeArray()
    {
        $source = <<<XML
<?xml version="1.0"?>
<response>
    <people>
        <person><firstname>Benjamin</firstname><lastname>Alexandre</lastname></person>
        <person><firstname>Damien</firstname><lastname>Clay</lastname></person>
    </people>
</response>
XML;

        $expected = (object) [
            'people' => (object) [
                'person' => [
                    (object) ['firstname' => 'Benjamin', 'lastname' => 'Alexandre'],
                    (object) ['firstname' => 'Damien', 'lastname' => 'Clay'],
                ],
            ],
        ];

        $this->assertEquals($expected, $this->encoder->decode($source, 'xml'));
    }

    public function testDecodeXMLWithProcessInstruction()
    {
        $source = <<<'XML'
<?xml version="1.0"?>
<?xml-stylesheet type="text/xsl" href="/xsl/xmlverbatimwrapper.xsl"?>
    <?display table-view?>
    <?sort alpha-ascending?>
    <response>
        <foo>foo</foo>
        <?textinfo whitespace is allowed ?>
        <bar>a</bar>
        <bar>b</bar>
        <baz>
            <key>val</key>
            <key2>val</key2>
            <item key="A B">bar</item>
            <item>
                <title>title1</title>
            </item>
            <?item ignore-title ?>
            <item>
                <title>title2</title>
            </item>
            <Barry>
                <FooBar id="1">
                    <Baz>Ed</Baz>
                </FooBar>
            </Barry>
        </baz>
        <qux>1</qux>
    </response>
    <?instruction <value> ?>
XML;

        $this->assertEquals($this->getNormalizedData(), $this->encoder->decode($source, 'xml'));
    }

    public function testDecodeIgnoreWhiteSpace()
    {
        $source = <<<'XML'
<?xml version="1.0"?>
<people>
    <person>
        <firstname>Benjamin</firstname>
        <lastname>Alexandre</lastname>
    </person>
    <person>
        <firstname>Damien</firstname>
        <lastname>Clay</lastname>
    </person>
</people>
XML;
        $expected = (object) [
            'person' => [
                (object) ['firstname' => 'Benjamin', 'lastname' => 'Alexandre'],
                (object) ['firstname' => 'Damien', 'lastname' => 'Clay'],
            ],
        ];

        $this->assertEquals($expected, $this->encoder->decode($source, 'xml'));
    }

    public function testDecodeIgnoreComments()
    {
        $source = <<<'XML'
<?xml version="1.0"?>
<!-- This comment should not become the root node. -->
<people>
    <person>
        <!-- Even if the first comment didn't become the root node, we don't
             want this comment either. -->
        <firstname>Benjamin</firstname>
        <lastname>Alexandre</lastname>
    </person>
    <person>
        <firstname>Damien</firstname>
        <lastname>Clay</lastname>
    </person>
</people>
XML;

        $expected = (object) [
            'person' => [
                (object) ['firstname' => 'Benjamin', 'lastname' => 'Alexandre'],
                (object) ['firstname' => 'Damien', 'lastname' => 'Clay'],
            ],
        ];

        $this->assertEquals($expected, $this->encoder->decode($source, 'xml'));
    }

    public function testDecodeIgnoreDocumentType()
    {
        $source = <<<'XML'
<?xml version="1.0"?>
<!DOCTYPE people>
<people>
    <person>
        <firstname>Benjamin</firstname>
        <lastname>Alexandre</lastname>
    </person>
    <person>
        <firstname>Damien</firstname>
        <lastname>Clay</lastname>
    </person>
</people>
XML;
        $expected = (object) [
            'person' => [
                (object) ['firstname' => 'Benjamin', 'lastname' => 'Alexandre'],
                (object) ['firstname' => 'Damien', 'lastname' => 'Clay'],
            ],
        ];

        $context = new ContextBag(
            new XmlEncoderContext(decoderIgnoredNodeTypes: [\XML_DOCUMENT_TYPE_NODE]),
        );

        $this->assertEquals($expected, $this->encoder->decode($source, 'xml', $context));
    }

    public function testDecodePreserveComments()
    {
        $source = <<<'XML'
<?xml version="1.0"?>
<people>
    <person>
        <!-- This comment should be decoded. -->
        <firstname>Benjamin</firstname>
        <lastname>Alexandre</lastname>
    </person>
    <person>
        <firstname>Damien</firstname>
        <lastname>Clay</lastname>
    </person>
</people>
XML;
        $expected = (object) [
            'person' => [
                (object) [
                    'firstname' => 'Benjamin',
                    'lastname' => 'Alexandre',
                    '#comment' => ' This comment should be decoded. ',
                ],
                (object) ['firstname' => 'Damien', 'lastname' => 'Clay'],
            ],
        ];

        $context = new ContextBag(
            new XmlEncoderContext(decoderIgnoredNodeTypes: [\XML_PI_NODE], rootNodeName: 'people'),
        );

        $this->assertEquals($expected, $this->encoder->decode($source, 'xml', $context));
    }

    public function testDecodeAlwaysAsCollection()
    {
        $source = <<<'XML'
<?xml version="1.0"?>
<order_rows nodeType="order_row" virtualEntity="true">
    <order_row>
        <id><![CDATA[16]]></id>
        <test><![CDATA[16]]></test>
    </order_row>
</order_rows>
XML;
        $expected = (object) [
            '@nodeType' => 'order_row',
            '@virtualEntity' => 'true',
            '#' => (object) [
                'order_row' => [
                    (object) ['id' => 16, 'test' => 16],
                ],
            ],

        ];
        $context = new ContextBag(
            new XmlEncoderContext(asCollectionPaths: ['/order_rows']),
        );

        $this->assertEquals($expected, $this->encoder->decode($source, 'xml', $context));
    }

    public function testDecodeWithoutItemHash()
    {
        $data = [
            'foo-bar' => [
                '@key' => 'value',
                'item' => ['@key' => 'key', 'key-val' => 'val'],
            ],
            'Foo' => [
                'Bar' => 'Test',
                '@Type' => 'test',
            ],
            'föo_bär' => 'a',
            'Bar' => [1, 2, 3],
            'a' => 'b',
        ];
        $expected = (object) [
            'foo-bar' => (object) [
                '@key' => 'value',
                '#' => (object) [
                    'item' => (object) ['@key' => 'key', '#' => (object) ['key-val' => 'val']],
                ],
            ],
            'Foo' => (object) [
                '@Type' => 'test',
                '#' => (object) [
                    'Bar' => 'Test',
                ],
            ],
            'föo_bär' => 'a',
            'Bar' => [1, 2, 3],
            'a' => 'b',
        ];
        $xml = $this->encoder->encode($data, 'xml');
        $this->assertEquals($expected, $this->encoder->decode($xml, 'xml'));
    }

    public function testDecodeInvalidXml()
    {
        $this->expectException(DecodeException::class);
        $this->encoder->decode('<?xml version="1.0"?><invalid><xml>', 'xml');
    }

    public function testPreventsComplexExternalEntities()
    {
        $this->expectException(DecodeException::class);
        $this->encoder->decode(
            '<?xml version="1.0"?><!DOCTYPE scan[<!ENTITY test SYSTEM "php://filter/read=convert.base64-encode/resource=XmlEncoderTest.php">]><scan>&test;</scan>',
            'xml',
        );
    }

    public function testDecodeEmptyXml()
    {
        $this->expectException(DecodeException::class);
        $this->expectExceptionMessage('Invalid XML data, it cannot be empty.');
        $this->encoder->decode(' ', 'xml');
    }

    protected function getXmlSource()
    {
        return '<?xml version="1.0"?>' . "\n"
            . '<response>'
            . '<foo>foo</foo>'
            . '<bar>a</bar><bar>b</bar>'
            . '<baz><key>val</key><key2>val</key2><item key="A B">bar</item>'
            . '<item><title>title1</title></item><item><title>title2</title></item>'
            . '<Barry><FooBar id="1"><Baz>Ed</Baz></FooBar></Barry></baz>'
            . '<qux>1</qux>'
            . '</response>' . "\n";
    }

    protected function getNamespacedXmlSource()
    {
        return '<?xml version="1.0"?>' . "\n"
            . '<response xmlns="http://www.w3.org/2005/Atom" xmlns:app="http://www.w3.org/2007/app" xmlns:media="http://search.yahoo.com/mrss/" xmlns:gd="http://schemas.google.com/g/2005" xmlns:yt="http://gdata.youtube.com/schemas/2007">'
            . '<qux>1</qux>'
            . '<app:foo>foo</app:foo>'
            . '<yt:bar>a</yt:bar><yt:bar>b</yt:bar>'
            . '<media:baz><media:key>val</media:key><media:key2>val</media:key2><item key="A B">bar</item>'
            . '<item><title>title1</title></item><item><title>title2</title></item>'
            . '<Barry size="large"><FooBar gd:id="1"><Baz>Ed</Baz></FooBar></Barry></media:baz>'
            . '</response>' . "\n";
    }

    protected function getNamespacedArray()
    {
        return [
            '@xmlns' => 'http://www.w3.org/2005/Atom',
            '@xmlns:app' => 'http://www.w3.org/2007/app',
            '@xmlns:media' => 'http://search.yahoo.com/mrss/',
            '@xmlns:gd' => 'http://schemas.google.com/g/2005',
            '@xmlns:yt' => 'http://gdata.youtube.com/schemas/2007',
            'qux' => ['#' => '1'],
            'app:foo' => ['#' => 'foo'],
            'yt:bar' => [['#' => 'a'], ['#' => 'b']],
            'media:baz' => [
                'media:key' => ['#' => 'val'],
                'media:key2' => ['#' => 'val'],
                'item' => [
                    ['@key' => 'A B', '#' => 'bar'],
                    ['title' => ['#' => 'title1']],
                    ['title' => ['#' => 'title2']],
                ],
                'Barry' => [
                    '@size' => 'large',
                    'FooBar' => [
                        'Baz' => ['#' => 'Ed'],
                        '@gd:id' => 1,
                    ],
                ],
            ],
        ];
    }

    protected function getNormalizedData(): object
    {
        return (object) [
            'foo' => 'foo',
            'bar' => ['a', 'b'],
            'baz' => (object) [
                'key' => 'val',
                'key2' => 'val',
                'item' => [
                    (object) [
                        '@key' => 'A B',
                        '#' => 'bar',
                    ],
                    (object) ['title' => 'title1'],
                    (object) ['title' => 'title2'],
                ],
                'Barry' => (object) [
                    'FooBar' => (object) [
                        '@id' => 1,
                        '#' => (object) ['Baz' => 'Ed'],
                    ],
                ],
            ],
            'qux' => '1',
        ];
    }

    public function testEncodeXmlWithBoolValue()
    {
        $expectedXml = <<<'XML'
<?xml version="1.0"?>
<response><foo>1</foo><bar>0</bar></response>

XML;

        $actualXml = $this->encoder->encode(['foo' => true, 'bar' => false], 'xml');

        $this->assertEquals($expectedXml, $actualXml);
    }

    public function testNotEncodableValueExceptionMessageForAResource()
    {
        $this->expectException(EncodeException::class);
        $this->expectExceptionMessage('An unexpected value could not be encoded: stream resource');

        (new XmlEncoder())->encode(tmpfile(), 'xml');
    }

    public function testEncodeComment()
    {
        $expected = <<<'XML'
<?xml version="1.0"?>
<response><!-- foo --></response>

XML;

        $data = ['#comment' => ' foo '];

        $this->assertEquals($expected, $this->encoder->encode($data, 'xml'));
    }

    public function testEncodeWithoutPi()
    {
        $expected = '<response/>';

        $context = new ContextBag(
            new XmlEncoderContext(encoderIgnoredNodeTypes: [\XML_PI_NODE], rootNodeName: 'response'),
        );

        $this->assertEquals($expected, $this->encoder->encode([], 'xml', $context));
    }

    public function testEncodeWithoutComment()
    {
        $context = new ContextBag(
            new XmlEncoderContext(encoderIgnoredNodeTypes: [\XML_COMMENT_NODE], rootNodeName: 'response'),
        );

        $expected = <<<'XML'
<?xml version="1.0"?>
<response/>

XML;

        $data = ['#comment' => ' foo '];

        $this->assertEquals($expected, $this->encoder->encode($data, 'xml', $context));
    }
}
